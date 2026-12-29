<?php
namespace U2Code\BuildABox\Modules\GiftNote;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\AbstractModule;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Order_Item_Product;

/**
 * One optional note per box, for boxes that allow it (Box rules tab). The note travels with the box line to the
 * order, where packing slips and e-mails show it.
 */
class GiftNoteModule extends AbstractModule {

	const FIELD = 'u2code_bab_gift_note';

	const CART_KEY = 'u2code_bab_gift_note';

	const ORDER_META = 'u2code_bab_gift_note';

	const MAX_LENGTH = 300;

	/**
	 * Note of the box being edited, by box ID, for the field.
	 *
	 * @var array<int, string>
	 */
	private $editing = array();

	public function getSlug(): string {
		return 'gift-note';
	}

	public function getName(): string {
		return __( 'Gift note', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getDescription(): string {
		return __( 'Shoppers can add a note to a box. It shows in the cart, the order, e-mails and packing slips. Turn it on per box on its Box rules tab.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function run(): void {
		add_filter( 'u2code_bab/admin/gift_note_field', '__return_true' );
		add_action( 'u2code_bab/builder/before_add_button', array( $this, 'field' ), 10, 2 );
		add_filter( 'u2code_bab/builder/prefill', array( $this, 'prefill' ), 20, 2 );

		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 20, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'addCartItemData' ), 20, 2 );
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( $this, 'storeApiData' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'itemData' ), 20, 2 );

		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'orderMeta' ), 20, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'displayKey' ), 10, 2 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'orderAgain' ), 20, 2 );
	}

	/**
	 * The note field on the builder of a box that allows it.
	 *
	 * @param BoxProduct $box  Box.
	 * @param array      $args Template arguments.
	 */
	public function field( $box, $args ): void {
		if ( ! $box instanceof BoxProduct || ! $box->get_gift_note() ) {
			return;
		}

		ServiceContainer::instance()->get( FileManager::class )->includeTemplate(
			'frontend/box/gift-note',
			array(
				'name'       => self::FIELD,
				'value'      => isset( $this->editing[ $box->get_id() ] ) ? $this->editing[ $box->get_id() ] : '',
				'max_length' => self::MAX_LENGTH,
			)
		);
	}

	/**
	 * Editing a box keeps its note: the edit module passes the cart line, and the field starts with its note.
	 *
	 * @param array      $prefill Prefill.
	 * @param BoxProduct $box     Box.
	 *
	 * @return array
	 */
	public function prefill( $prefill, $box ) {
		if ( $box instanceof BoxProduct && isset( $prefill['line'][ self::CART_KEY ] ) ) {
			$this->editing[ $box->get_id() ] = (string) $prefill['line'][ self::CART_KEY ];
		}

		return $prefill;
	}

	/**
	 * Notes longer than the limit are refused rather than cut.
	 *
	 * @param bool $passed    Valid so far.
	 * @param int  $productId Product ID.
	 */
	public function validate( $passed, $productId ) {
		$note = $this->postedNote();

		if ( $passed && null !== $note && $this->length( $note ) > self::MAX_LENGTH ) {
			/* translators: %d: maximum number of characters */
			wc_add_notice( sprintf( __( 'The gift note can be at most %d characters long.', 'u2code-build-a-box-for-woocommerce' ), self::MAX_LENGTH ), 'error' );

			return false;
		}

		return $passed;
	}

	/**
	 * The note on the box line. Identical boxes with different notes stay separate lines.
	 *
	 * @param array $data      Cart item data.
	 * @param int   $productId Product ID.
	 *
	 * @return array
	 */
	public function addCartItemData( $data, $productId ) {
		$fromData = isset( $data[ self::CART_KEY ] ) ? (string) $data[ self::CART_KEY ] : null;

		unset( $data[ self::CART_KEY ] );

		if ( ! isset( $data[ CartItems::BOX ] ) ) {
			return $data;
		}

		$box  = wc_get_product( $productId );
		$note = $this->postedNote();

		if ( null === $note ) {
			$note = $fromData;
		}

		if ( $box instanceof BoxProduct && $box->get_gift_note() && null !== $note ) {
			$note = $this->clean( $note );

			if ( '' !== $note ) {
				$data[ self::CART_KEY ] = $note;
			}
		}

		return $data;
	}

	/**
	 * Store API: cart/add-item accepts u2code_bab_gift_note.
	 *
	 * @param array            $data    Add-to-cart data.
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return array
	 */
	public function storeApiData( $data, $request ) {
		$note = $request->get_param( self::FIELD );

		if ( is_string( $note ) && '' !== trim( $note ) ) {
			if ( $this->length( $note ) > self::MAX_LENGTH ) {
				/* translators: %d: maximum number of characters */
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'u2code_bab_gift_note_too_long', esc_html( sprintf( __( 'The gift note can be at most %d characters long.', 'u2code-build-a-box-for-woocommerce' ), self::MAX_LENGTH ) ), 400 );
			}

			$data['cart_item_data'][ self::CART_KEY ] = $this->clean( $note );
		}

		return $data;
	}

	/**
	 * "Gift note" under the box in the cart and checkout.
	 *
	 * @param array $itemData Item data.
	 * @param array $item     Cart item.
	 *
	 * @return array
	 */
	public function itemData( $itemData, $item ) {
		if ( CartItems::isBox( $item ) && ! empty( $item[ self::CART_KEY ] ) ) {
			$itemData[] = array(
				'key'   => __( 'Gift note', 'u2code-build-a-box-for-woocommerce' ),
				'value' => wp_strip_all_tags( (string) $item[ self::CART_KEY ] ),
			);
		}

		return $itemData;
	}

	/**
	 * Copy the note to the order line.
	 *
	 * @param WC_Order_Item_Product $orderItem Order item.
	 * @param string                $key       Cart key.
	 * @param array                 $values    Cart item.
	 */
	public function orderMeta( $orderItem, $key, $values ): void {
		if ( CartItems::isBox( $values ) && ! empty( $values[ self::CART_KEY ] ) ) {
			$orderItem->add_meta_data( self::ORDER_META, (string) $values[ self::CART_KEY ], true );
		}
	}

	/**
	 * Label the note in orders, e-mails and My Account.
	 *
	 * @param string $displayKey Display key.
	 * @param object $meta       Meta.
	 *
	 * @return string
	 */
	public function displayKey( $displayKey, $meta ) {
		return isset( $meta->key ) && self::ORDER_META === $meta->key ? __( 'Gift note', 'u2code-build-a-box-for-woocommerce' ) : $displayKey;
	}

	/**
	 * Order again keeps the note.
	 *
	 * @param array                 $data Cart item data.
	 * @param WC_Order_Item_Product $item Order item.
	 *
	 * @return array
	 */
	public function orderAgain( $data, $item ) {
		$note = $item instanceof WC_Order_Item_Product ? (string) $item->get_meta( self::ORDER_META ) : '';

		if ( '' !== $note && isset( $data[ CartItems::BOX ] ) ) {
			$data[ self::CART_KEY ] = $note;
		}

		return $data;
	}

	/**
	 * The note posted with the box form, or null when there was none.
	 */
	private function postedNote(): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart forms carry no nonce (as in core); the value is only stored on the shopper's own cart line.
		if ( ! isset( $_POST[ self::FIELD ] ) || ! is_string( $_POST[ self::FIELD ] ) ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see above.
		return sanitize_textarea_field( wp_unslash( $_POST[ self::FIELD ] ) );
	}

	private function clean( string $note ): string {
		$note = trim( sanitize_textarea_field( $note ) );

		return function_exists( 'mb_substr' ) ? mb_substr( $note, 0, self::MAX_LENGTH ) : substr( $note, 0, self::MAX_LENGTH );
	}

	private function length( string $note ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( trim( $note ) ) : strlen( trim( $note ) );
	}
}
