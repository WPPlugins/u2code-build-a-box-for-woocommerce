<?php
namespace U2Code\BuildABox\Product;

defined( 'ABSPATH' ) || exit;

use WC_Product;

/**
 * The box product: the shopper fills one box from a pool of items.
 */
class BoxProduct extends WC_Product {

	const TYPE = 'u2code_bab_box';

	const PRICING_FIXED    = 'fixed';
	const PRICING_PER_ITEM = 'per_item';

	const SOURCE_ITEMS = 'items';
	const SOURCE_TERMS = 'terms';

	const PACKING_TOGETHER = 'together';
	const PACKING_SEPARATE = 'separate';
	const PACKING_VIRTUAL  = 'virtual';

	const DISCOUNT_NONE    = 'none';
	const DISCOUNT_PERCENT = 'percent';
	const DISCOUNT_FIXED   = 'fixed';

	/**
	 * Box props, stored as _u2code_bab_<prop> post meta by BoxDataStore.
	 *
	 * @var array
	 */
	protected $extra_data = array(
		'size_min'       => 1,
		'size_max'       => '',
		'source'         => self::SOURCE_ITEMS,
		'items'          => array(),
		'terms'          => array(),
		'left_out'       => array(),
		'term_item_max'  => '',
		'pricing_mode'   => self::PRICING_FIXED,
		'discount_type'  => self::DISCOUNT_NONE,
		'discount_value' => 0,
		'base_fee'       => 0,
		'packing_mode'   => self::PACKING_TOGETHER,
		'weight_mode'    => 'box_only',
		'layout'         => 'inherit',
		'columns'        => 0,
		'sort'           => 'manual',
		'gift_note'      => false,
		'price_max'      => '',
		'fillable'       => true,
	);

	const CHOICES = array(
		'source'        => array( self::SOURCE_ITEMS, self::SOURCE_TERMS ),
		'pricing_mode'  => array( self::PRICING_FIXED, self::PRICING_PER_ITEM ),
		'discount_type' => array( self::DISCOUNT_NONE, self::DISCOUNT_PERCENT, self::DISCOUNT_FIXED ),
		'packing_mode'  => array( self::PACKING_TOGETHER, self::PACKING_SEPARATE, self::PACKING_VIRTUAL ),
		'weight_mode'   => array( 'box_only', 'box_plus_items' ),
		'layout'        => array( 'inherit', 'grid', 'list' ),
		'sort'          => array( 'manual', 'name', 'price', 'menu_order' ),
	);

	/**
	 * Names of the box props.
	 *
	 * @return string[]
	 */
	public static function boxProps(): array {
		return array_keys( ( new \ReflectionClass( self::class ) )->getDefaultProperties()['extra_data'] );
	}

	public function get_type() {
		return self::TYPE;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Getters.

	public function get_size_min( $context = 'view' ) {
		return (int) $this->get_prop( 'size_min', $context );
	}

	/**
	 * Maximum items, or '' for no maximum.
	 *
	 * @param string $context View or edit.
	 *
	 * @return int|string
	 */
	public function get_size_max( $context = 'view' ) {
		return $this->get_prop( 'size_max', $context );
	}

	public function get_source( $context = 'view' ) {
		return $this->get_prop( 'source', $context );
	}

	/**
	 * Hand-picked items.
	 *
	 * @param string $context View or edit.
	 *
	 * @return array<int, array{id: int, min: int, max: int|string, all_variations: bool}>
	 */
	public function get_items( $context = 'view' ) {
		return (array) $this->get_prop( 'items', $context );
	}

	/**
	 * Categories and tags.
	 *
	 * @param string $context View or edit.
	 *
	 * @return array<int, array{taxonomy: string, term_id: int}>
	 */
	public function get_terms( $context = 'view' ) {
		return (array) $this->get_prop( 'terms', $context );
	}

	/**
	 * Excluded product and variation IDs.
	 *
	 * @param string $context View or edit.
	 *
	 * @return int[]
	 */
	public function get_left_out( $context = 'view' ) {
		return (array) $this->get_prop( 'left_out', $context );
	}

	public function get_term_item_max( $context = 'view' ) {
		return $this->get_prop( 'term_item_max', $context );
	}

	public function get_pricing_mode( $context = 'view' ) {
		return $this->get_prop( 'pricing_mode', $context );
	}

	public function get_discount_type( $context = 'view' ) {
		return $this->get_prop( 'discount_type', $context );
	}

	public function get_discount_value( $context = 'view' ) {
		return (float) $this->get_prop( 'discount_value', $context );
	}

	public function get_base_fee( $context = 'view' ) {
		return (float) $this->get_prop( 'base_fee', $context );
	}

	public function get_packing_mode( $context = 'view' ) {
		return $this->get_prop( 'packing_mode', $context );
	}

	public function get_weight_mode( $context = 'view' ) {
		return $this->get_prop( 'weight_mode', $context );
	}

	public function get_layout( $context = 'view' ) {
		return $this->get_prop( 'layout', $context );
	}

	public function get_columns( $context = 'view' ) {
		return (int) $this->get_prop( 'columns', $context );
	}

	public function get_sort( $context = 'view' ) {
		return $this->get_prop( 'sort', $context );
	}

	public function get_gift_note( $context = 'view' ) {
		return (bool) $this->get_prop( 'gift_note', $context );
	}

	public function get_price_max( $context = 'view' ) {
		return $this->get_prop( 'price_max', $context );
	}

	/**
	 * Whether the box can be filled from what is in stock (cached by BoxSync).
	 *
	 * @param string $context View or edit.
	 */
	public function get_fillable( $context = 'view' ) {
		return (bool) $this->get_prop( 'fillable', $context );
	}

	public function isPricedPerItem(): bool {
		return self::PRICING_PER_ITEM === $this->get_pricing_mode();
	}

	/**
	 * Maximum items as an int, or null for no maximum.
	 */
	public function getSizeMaxInt(): ?int {
		$max = $this->get_size_max();

		return '' === $max || null === $max ? null : (int) $max;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Setters (normalising, so a bad value can never be stored).

	public function set_size_min( $value ) {
		$this->set_prop( 'size_min', max( 1, absint( $value ) ) );
	}

	public function set_size_max( $value ) {
		$this->set_prop( 'size_max', '' === $value || null === $value ? '' : max( 1, absint( $value ) ) );
	}

	public function set_source( $value ) {
		$this->set_prop( 'source', $this->choice( 'source', $value ) );
	}

	public function set_items( $items ) {
		$clean = array();

		foreach ( (array) $items as $item ) {
			$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;

			if ( ! $id || isset( $clean[ $id ] ) ) {
				continue;
			}

			$max = isset( $item['max'] ) && '' !== $item['max'] && null !== $item['max'] ? absint( $item['max'] ) : '';
			$min = isset( $item['min'] ) ? absint( $item['min'] ) : 0;

			$clean[ $id ] = array(
				'id'             => $id,
				'min'            => '' !== $max ? min( $min, $max ) : $min,
				'max'            => $max,
				'all_variations' => ! empty( $item['all_variations'] ),
			);
		}

		$this->set_prop( 'items', array_values( $clean ) );
	}

	public function set_terms( $terms ) {
		$clean = array();

		foreach ( (array) $terms as $term ) {
			$taxonomy = isset( $term['taxonomy'] ) && in_array( $term['taxonomy'], array( 'product_cat', 'product_tag' ), true ) ? $term['taxonomy'] : '';
			$termId   = isset( $term['term_id'] ) ? absint( $term['term_id'] ) : 0;

			if ( $taxonomy && $termId ) {
				$clean[ $taxonomy . ':' . $termId ] = array(
					'taxonomy' => $taxonomy,
					'term_id'  => $termId,
				);
			}
		}

		$this->set_prop( 'terms', array_values( $clean ) );
	}

	public function set_left_out( $ids ) {
		$this->set_prop( 'left_out', array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) ) );
	}

	public function set_term_item_max( $value ) {
		$this->set_prop( 'term_item_max', '' === $value || null === $value ? '' : max( 1, absint( $value ) ) );
	}

	public function set_pricing_mode( $value ) {
		$this->set_prop( 'pricing_mode', $this->choice( 'pricing_mode', $value ) );
	}

	public function set_discount_type( $value ) {
		$this->set_prop( 'discount_type', $this->choice( 'discount_type', $value ) );
	}

	public function set_discount_value( $value ) {
		$this->set_prop( 'discount_value', max( 0, (float) wc_format_decimal( $value ) ) );
	}

	public function set_base_fee( $value ) {
		$this->set_prop( 'base_fee', max( 0, (float) wc_format_decimal( $value ) ) );
	}

	public function set_packing_mode( $value ) {
		$this->set_prop( 'packing_mode', $this->choice( 'packing_mode', $value ) );
	}

	public function set_weight_mode( $value ) {
		$this->set_prop( 'weight_mode', $this->choice( 'weight_mode', $value ) );
	}

	public function set_layout( $value ) {
		$this->set_prop( 'layout', $this->choice( 'layout', $value ) );
	}

	public function set_columns( $value ) {
		$value = absint( $value );
		$this->set_prop( 'columns', $value >= 1 && $value <= 6 ? $value : 0 );
	}

	public function set_sort( $value ) {
		$this->set_prop( 'sort', $this->choice( 'sort', $value ) );
	}

	public function set_gift_note( $value ) {
		$this->set_prop( 'gift_note', wc_string_to_bool( $value ) );
	}

	public function set_price_max( $value ) {
		$this->set_prop( 'price_max', '' === $value || null === $value ? '' : wc_format_decimal( $value ) );
	}

	public function set_fillable( $value ) {
		$this->set_prop( 'fillable', wc_string_to_bool( $value ) );
	}

	private function choice( string $prop, $value ): string {
		return in_array( $value, self::CHOICES[ $prop ], true ) ? $value : self::CHOICES[ $prop ][0];
	}

	// ------------------------------------------------------------------------------------------------------------
	// WooCommerce behaviour.

	/**
	 * A per-item box is priced from its contents (a cached "from" price); a fixed box needs its own price.
	 */
	public function is_purchasable() {
		$purchasable = $this->exists() && ( 'publish' === $this->get_status() || current_user_can( 'edit_post', $this->get_id() ) ) && '' !== $this->get_price();

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_is_purchasable', $purchasable, $this );
	}

	/**
	 * In stock only while the box's own stock allows it and its contents can fill it.
	 */
	public function is_in_stock() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_product_is_in_stock', 'outofstock' !== $this->get_stock_status() && $this->get_fillable(), $this );
	}

	/**
	 * What ships: the whole box (together), each item (separately) or nothing (virtual).
	 */
	public function is_virtual() {
		if ( self::PACKING_VIRTUAL === $this->get_packing_mode() ) {
			return true;
		}

		if ( self::PACKING_SEPARATE === $this->get_packing_mode() ) {
			return ! (float) $this->get_weight();
		}

		return parent::is_virtual();
	}

	public function add_to_cart_url() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_product_add_to_cart_url', $this->get_permalink(), $this );
	}

	public function add_to_cart_text() {
		$text = $this->is_purchasable() && $this->is_in_stock() ? __( 'Choose items', 'u2code-build-a-box-for-woocommerce' ) : __( 'Read more', 'u2code-build-a-box-for-woocommerce' );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_product_add_to_cart_text', $text, $this );
	}

	public function single_add_to_cart_text() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_product_single_add_to_cart_text', __( 'Add box to cart', 'u2code-build-a-box-for-woocommerce' ), $this );
	}

	/**
	 * Per-item boxes show "From X" when the price depends on what goes in.
	 */
	public function get_price_html( $deprecated = '' ) {
		if ( ! $this->isPricedPerItem() || '' === $this->get_price() ) {
			return parent::get_price_html();
		}

		$min = wc_get_price_to_display( $this );
		$max = $this->get_price_max();

		if ( '' !== $max && (float) $max > (float) $this->get_price() ) {
			$html = sprintf(
				/* translators: %s: lowest box price */
				__( 'From %s', 'u2code-build-a-box-for-woocommerce' ),
				wc_price( $min )
			) . $this->get_price_suffix();
		} else {
			$html = wc_price( $min ) . $this->get_price_suffix();
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as WC_Product does.
		return apply_filters( 'woocommerce_get_price_html', $html, $this );
	}
}
