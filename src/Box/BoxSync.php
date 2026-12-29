<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;
use U2Code\BuildABox\Product\ContentsResolver;
use WC_Product;

/**
 * Keeps each box's cached "from" price, price range and fillability current. Computed when a box is saved, and in
 * the background (Action Scheduler) when an item inside it changes price, stock or category. Never on page views.
 */
class BoxSync {

	const ACTION = 'u2code_bab/sync_box';
	const GROUP  = 'u2code_bab';

	/**
	 * Boxes already queued in this request.
	 *
	 * @var array<int, bool>
	 */
	private $queued = array();

	public function __construct() {
		add_action( 'woocommerce_before_product_object_save', array( $this, 'beforeSave' ) );
		add_action( 'woocommerce_after_product_object_save', array( $this, 'afterSave' ) );
		add_action( 'before_delete_post', array( $this, 'beforeDelete' ) );
		add_action( 'wp_trash_post', array( $this, 'onTrash' ) );
		add_action( self::ACTION, array( $this, 'runScheduled' ) );

		add_action( 'woocommerce_update_product', array( $this, 'itemChanged' ) );
		add_action( 'woocommerce_update_product_variation', array( $this, 'itemChanged' ) );
		add_action( 'woocommerce_product_set_stock', array( $this, 'itemObjectChanged' ) );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'itemObjectChanged' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'itemChanged' ) );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'itemChanged' ) );
		add_action( 'set_object_terms', array( $this, 'termsChanged' ), 10, 6 );
	}

	/**
	 * Compute cached values on the box right before it is saved.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public function beforeSave( $product ): void {
		if ( $product instanceof BoxProduct ) {
			self::compute( $product );
		}
	}

	/**
	 * Refresh the index after the box has an ID.
	 *
	 * @param WC_Product $product Saved product.
	 */
	public function afterSave( $product ): void {
		if ( $product instanceof BoxProduct ) {
			IndexTable::replaceForBox( $product );
		}
	}

	/**
	 * Set price, price range and fillability on a box from its current contents.
	 */
	/**
	 * The cheapest valid fill of a box for one size rule: array{ units: item ID => quantity, total: float }, or null
	 * when it cannot be filled.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $entries Item ID => array{ price, min, max, available }.
	 * @param int        $sizeMin Fewest items.
	 * @param int|null   $sizeMax Most items, null for no limit.
	 * @param array      $boxData Box data of the option being priced (such as a chosen size).
	 */
	public static function cheapestFill( BoxProduct $box, array $entries, int $sizeMin, ?int $sizeMax = null, array $boxData = array() ): ?array {
		$fill = PriceComposer::cheapestFill( $entries, $sizeMin );

		// Required items alone can overfill the box.
		if ( null !== $fill && null !== $sizeMax && array_sum( $fill['units'] ) > $sizeMax ) {
			$fill = null;
		}

		/**
		 * The cheapest fill of a box, for its "From" price and whether it can be filled at all.
		 *
		 * @param array|null $fill    What the plain size rule gives.
		 * @param BoxProduct $box     Box.
		 * @param array      $entries Item ID => array{ price, min, max, available }.
		 * @param int        $sizeMin Fewest items of the option being priced.
		 * @param int|null   $sizeMax Most items of the option being priced.
		 * @param array      $boxData Box data of the option being priced.
		 */
		$fill = apply_filters( 'u2code_bab/box/cheapest_fill', $fill, $box, $entries, $sizeMin, $sizeMax, $boxData );

		return is_array( $fill ) ? $fill : null;
	}

	/**
	 * The priciest valid fill of a box for one size rule, for the top of its price range.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $entries Item ID => array{ price, min, max, available }.
	 * @param int        $sizeMin Fewest items.
	 * @param int|null   $sizeMax Most items, null for no limit.
	 * @param array      $boxData Box data of the option being priced.
	 */
	public static function priciestFill( BoxProduct $box, array $entries, int $sizeMin, ?int $sizeMax = null, array $boxData = array() ): ?array {
		/**
		 * The priciest valid fill, for the top of the price range: array{ units, total }, or null.
		 *
		 * @param array|null $fill    What the plain size rule gives.
		 * @param BoxProduct $box     Box.
		 * @param array      $entries Item ID => array{ price, min, max, available }.
		 * @param int        $sizeMin Fewest items of the option being priced.
		 * @param int|null   $sizeMax Most items of the option being priced.
		 * @param array      $boxData Box data of the option being priced.
		 */
		$fill = apply_filters( 'u2code_bab/box/priciest_fill', PriceComposer::priciestFill( $entries, $sizeMax, $sizeMin ), $box, $entries, $sizeMin, $sizeMax, $boxData );

		return is_array( $fill ) ? $fill : null;
	}

	public static function compute( BoxProduct $box ): void {
		ContentsResolver::flush();

		$entries = array();

		foreach ( ( new ContentsResolver() )->pool( $box ) as $id => $entry ) {
			$entries[ $id ] = array(
				'price'     => (float) $entry['product']->get_price( 'edit' ),
				'min'       => (int) $entry['min'],
				'max'       => $entry['max'],
				'available' => ConfigurationValidator::available( $entry['product'] ),
			);
		}

		// Ignoring stock: a box nobody can fill still shows a price; it cannot be bought while it is not fillable.
		$anyStock = array_map(
			static function ( $entry ) {
				$entry['available'] = null;

				return $entry;
			},
			$entries
		);

		$perItem  = $box->isPricedPerItem();
		$fillable = false;
		$min      = null;
		$fallback = null;
		$max      = null;

		// Every option the box offers (one for a plain box; one per size when a module adds sizes).
		foreach ( BoxOptions::all( $box ) as $boxData ) {
			$rule     = BoxOptions::sizeRule( $box, array(), $boxData );
			$cheapest = self::cheapestFill( $box, $entries, $rule['size_min'], $rule['size_max'], $boxData );
			$fillable = $fillable || null !== $cheapest;

			if ( ! $perItem ) {
				continue;
			}

			$pricing = BoxOptions::pricing( $box, BoxOptions::line( $boxData ) );
			$total   = static function ( array $fill ) use ( $entries, $pricing ): float {
				return PriceComposer::boxTotal( $fill['units'], $entries, $pricing['discount_type'], $pricing['discount_value'], $pricing['base_fee'] );
			};

			if ( null !== $cheapest ) {
				$min = null === $min ? $total( $cheapest ) : min( $min, $total( $cheapest ) );
			} else {
				$any = self::cheapestFill( $box, $anyStock, $rule['size_min'], $rule['size_max'], $boxData );

				if ( null !== $any ) {
					$fallback = null === $fallback ? $total( $any ) : min( $fallback, $total( $any ) );
				}
			}

			$priciest = self::priciestFill( $box, $entries, $rule['size_min'], $rule['size_max'], $boxData );

			if ( null !== $priciest ) {
				$max = null === $max ? $total( $priciest ) : max( $max, $total( $priciest ) );
			}
		}

		$box->set_fillable( $fillable );

		// Persist availability so catalogue filters and "hide out of stock" see it. A box that manages its own stock
		// keeps WooCommerce's status from its quantity; is_in_stock() still refuses it when it cannot be filled.
		if ( ! $box->get_manage_stock( 'edit' ) ) {
			$box->set_stock_status( $fillable ? 'instock' : 'outofstock' );
		}

		if ( ! $perItem ) {
			$box->set_price_max( '' );

			return;
		}

		$from = $fillable ? $min : $fallback;
		$from = null === $from ? '' : wc_format_decimal( $from, wc_get_price_decimals() );

		$box->set_regular_price( $from );
		$box->set_sale_price( '' );
		$box->set_price( $from );
		$box->set_price_max( null === $max ? '' : wc_format_decimal( $max, wc_get_price_decimals() ) );
	}

	/**
	 * An item changed: queue every box that contains it, its parent or one of its terms.
	 *
	 * @param int $productId Product or variation ID.
	 */
	public function itemChanged( $productId ): void {
		$product = wc_get_product( $productId );

		if ( ! $product || $product instanceof BoxProduct ) {
			return;
		}

		$ids   = array( $product->get_id() );
		$terms = array();

		if ( $product->get_parent_id() ) {
			$ids[] = $product->get_parent_id();
		}

		$source = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

		foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
			$termIds = wp_get_post_terms( $source, $taxonomy, array( 'fields' => 'ids' ) );
			$terms   = array_merge( $terms, is_wp_error( $termIds ) ? array() : $termIds );
		}

		$this->queue( IndexTable::boxesContaining( $ids, $terms ) );
	}

	/**
	 * Stock changed (object hook).
	 *
	 * @param WC_Product $product Product.
	 */
	public function itemObjectChanged( $product ): void {
		if ( $product instanceof WC_Product ) {
			$this->itemChanged( $product->get_id() );
		}
	}

	/**
	 * Categories or tags of a product changed.
	 *
	 * @param int    $objectId  Object ID.
	 * @param array  $terms     New terms.
	 * @param array  $ttIds     New term taxonomy IDs.
	 * @param string $taxonomy  Taxonomy.
	 * @param bool   $append    Append.
	 * @param array  $oldTtIds  Previous term taxonomy IDs.
	 */
	public function termsChanged( $objectId, $terms, $ttIds, $taxonomy, $append = false, $oldTtIds = array() ): void {
		if ( ! in_array( $taxonomy, array( 'product_cat', 'product_tag' ), true ) || 'product' !== get_post_type( $objectId ) ) {
			return;
		}

		$termIds = array();

		foreach ( array_unique( array_merge( (array) $ttIds, (array) $oldTtIds ) ) as $ttId ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $ttId, $taxonomy );

			if ( $term ) {
				$termIds[] = (int) $term->term_id;
			}
		}

		$this->queue( IndexTable::boxesContaining( array( (int) $objectId ), $termIds ) );
	}

	/**
	 * Before a product is deleted: drop a box's index rows, or queue the boxes an item belonged to.
	 *
	 * @param int $postId Post ID.
	 */
	public function beforeDelete( $postId ): void {
		$type = get_post_type( $postId );

		if ( 'product' !== $type && 'product_variation' !== $type ) {
			return;
		}

		$product = wc_get_product( $postId );

		if ( $product instanceof BoxProduct ) {
			IndexTable::deleteBox( (int) $postId );

			return;
		}

		$this->queue( IndexTable::boxesContaining( array( (int) $postId ) ) );
	}

	/**
	 * Trashing an item changes what boxes can hold.
	 *
	 * @param int $postId Post ID.
	 */
	public function onTrash( $postId ): void {
		if ( in_array( get_post_type( $postId ), array( 'product', 'product_variation' ), true ) ) {
			$this->queue( IndexTable::boxesContaining( array( (int) $postId ) ) );
		}
	}

	/**
	 * Queue boxes for a background refresh, once each.
	 *
	 * @param int[] $boxIds Boxes.
	 */
	public function queue( array $boxIds ): void {
		foreach ( $boxIds as $boxId ) {
			$args = array( 'box_id' => (int) $boxId );

			if ( isset( $this->queued[ $boxId ] ) || ! function_exists( 'as_enqueue_async_action' ) ) {
				continue;
			}

			$this->queued[ $boxId ] = true;

			if ( ! as_has_scheduled_action( self::ACTION, $args, self::GROUP ) ) {
				as_enqueue_async_action( self::ACTION, $args, self::GROUP );
			}
		}
	}

	/**
	 * Background job: re-save the box, which recomputes its cached values.
	 *
	 * @param int $boxId Box ID.
	 */
	public function runScheduled( $boxId ): void {
		$box = wc_get_product( (int) $boxId );

		if ( $box instanceof BoxProduct ) {
			$box->save();
		}
	}
}
