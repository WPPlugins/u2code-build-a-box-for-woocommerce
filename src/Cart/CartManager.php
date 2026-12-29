<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\ConfigurationValidator;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Cart;

/**
 * Box lines and their child lines in the cart: adding, validating, keeping quantities in step, removing and
 * restoring together, and re-checking every box when the cart is used.
 *
 * Child lines are written straight into the cart (as Backcourt and Product Bundles do), so other plugins'
 * add-to-cart listeners and $_POST readers never treat them as separate purchases.
 */
class CartManager {

	/**
	 * Box keys whose children are being removed with them.
	 *
	 * @var array<string, bool>
	 */
	private $removingBox = array();

	/**
	 * True while the plugin itself removes lines, so removal handlers do not cascade twice.
	 *
	 * @var bool
	 */
	private $internal = false;

	public function __construct() {
		add_action( 'woocommerce_add_to_cart_handler_' . BoxProduct::TYPE, array( $this, 'handleFormAdd' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validateAdd' ), 10, 6 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'normaliseCartItemData' ), 10, 3 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'addChildren' ), 10, 6 );
		add_action( 'woocommerce_ordered_again', array( $this, 'addChildrenOrderedAgain' ), 10, 3 );

		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validateQuantityUpdate' ), 10, 4 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'syncQuantities' ), 10, 2 );

		add_action( 'woocommerce_remove_cart_item', array( $this, 'beforeRemove' ), 10, 2 );
		add_action( 'woocommerce_cart_item_removed', array( $this, 'afterRemove' ), 10, 2 );
		add_action( 'woocommerce_cart_item_restored', array( $this, 'afterRestore' ), 10, 2 );

		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'repairCart' ), 5 );
		// Before WooCommerce's own stock check (priority 1), so a box that no longer works is reported once, by name.
		add_action( 'woocommerce_check_cart_items', array( $this, 'checkCartItems' ), 0 );

		add_filter( 'woocommerce_coupon_is_valid_for_product', array( $this, 'couponValidity' ), 10, 4 );
	}

	// ------------------------------------------------------------------------------------------------------------
	// Adding.

	/**
	 * The add-to-cart form handler for boxes (WooCommerce calls it for the box product type).
	 *
	 * @param string $url Redirect URL (unused; WooCommerce passes it to custom handlers).
	 */
	public function handleFormAdd( $url = '' ): void {
		// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce add-to-cart forms carry no nonce (same as core product types).
		$productId = isset( $_REQUEST['add-to-cart'] ) ? absint( wp_unslash( $_REQUEST['add-to-cart'] ) ) : 0;
		$quantity  = empty( $_REQUEST['quantity'] ) ? 1 : max( 1, absint( wp_unslash( $_REQUEST['quantity'] ) ) );
		$posted    = isset( $_POST['u2code_bab_qty'] ) && is_array( $_POST['u2code_bab_qty'] ) ? array_map( 'absint', wp_unslash( $_POST['u2code_bab_qty'] ) ) : array();
		// phpcs:enable WordPress.Security.NonceVerification

		$config = array();

		foreach ( (array) $posted as $id => $qty ) {
			if ( absint( $id ) && absint( $qty ) ) {
				$config[ absint( $id ) ] = absint( $qty );
			}
		}

		$data = array( CartItems::BOX => array( 'config' => $config ) );

		/**
		 * Extra cart item data for a box added from its form (premium modules add the chosen size here).
		 *
		 * @param array $data
		 * @param int   $productId
		 */
		$data = (array) apply_filters( 'u2code_bab/cart/form_data', $data, $productId );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as its add-to-cart handlers do.
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $productId, $quantity, 0, array(), $data );

		if ( ! $passed || false === WC()->cart->add_to_cart( $productId, $quantity, 0, array(), $data ) ) {
			/**
			 * A box from the form was not added (refused by a check, or by WooCommerce).
			 *
			 * @param int $productId Box product ID.
			 */
			do_action( 'u2code_bab/cart/form_add_failed', $productId );

			return;
		}

		wc_add_to_cart_message( array( $productId => $quantity ), true );

		// WooCommerce skips its redirect for custom handlers; do what it does for its own product types.
		if ( 0 !== wc_notice_count( 'error' ) ) {
			return;
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, applied as its add-to-cart handlers do.
		$url = apply_filters( 'woocommerce_add_to_cart_redirect', $url, wc_get_product( $productId ) );

		if ( $url ) {
			wp_safe_redirect( $url );
			exit;
		}

		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}
	}

	/**
	 * Validate a box before it reaches the cart. Child lines from "order again" are skipped: the box re-adds them.
	 *
	 * @param bool  $passed      Passed so far.
	 * @param int   $productId   Product ID.
	 * @param int   $quantity    Number of boxes.
	 * @param int   $variationId Variation ID.
	 * @param array $variations  Attributes.
	 * @param array $data        Cart item data.
	 *
	 * @return bool
	 */
	public function validateAdd( $passed, $productId, $quantity, $variationId = 0, $variations = array(), $data = array() ) {
		if ( ! $passed ) {
			return $passed;
		}

		if ( ! empty( $data['u2code_bab_order_again_child'] ) ) {
			return false;
		}

		$product = wc_get_product( $productId );

		if ( ! $product instanceof BoxProduct ) {
			return $passed;
		}

		if ( ! isset( $data[ CartItems::BOX ]['config'] ) ) {
			wc_add_notice( __( 'Choose the items for your box first.', 'u2code-build-a-box-for-woocommerce' ), 'error' );

			return false;
		}

		/**
		 * A box line to leave out of the stock count, because the box being added replaces it (editing in the cart).
		 *
		 * @param string $key       Cart key, or empty.
		 * @param int    $productId Box product ID.
		 */
		$replaces = (string) apply_filters( 'u2code_bab/cart/add_replaces', '', $productId );
		$result   = ConfigurationValidator::validateBox( $product, (array) $data[ CartItems::BOX ]['config'], max( 1, (int) $quantity ), 'add-to-cart', $this->quantitiesInCart( $replaces ), (array) $data[ CartItems::BOX ] );

		foreach ( $result->messages() as $message ) {
			wc_add_notice( $message, 'error' );
		}

		return $result->isValid();
	}

	/**
	 * Store the normalised configuration on the box line.
	 *
	 * @param array $data        Cart item data.
	 * @param int   $productId   Product ID.
	 * @param int   $variationId Variation ID.
	 *
	 * @return array
	 */
	public function normaliseCartItemData( $data, $productId, $variationId = 0 ) {
		if ( isset( $data[ CartItems::BOX ] ) ) {
			$data[ CartItems::BOX ]['config'] = CartItems::config( $data );
			ksort( $data[ CartItems::BOX ]['config'] );
		}

		return $data;
	}

	/**
	 * After a box line is added (or its quantity raised by an identical box), insert or update its children.
	 *
	 * @param string $key         Box cart key.
	 * @param int    $productId   Product ID.
	 * @param int    $quantity    Quantity added.
	 * @param int    $variationId Variation ID.
	 * @param array  $variation   Attributes.
	 * @param array  $data        Cart item data.
	 */
	public function addChildren( $key, $productId, $quantity, $variationId, $variation, $data ): void {
		if ( ! isset( $data[ CartItems::BOX ] ) ) {
			return;
		}

		$cart = WC()->cart;
		$box  = isset( $cart->cart_contents[ $key ] ) ? $cart->cart_contents[ $key ] : null;

		if ( ! $box ) {
			return;
		}

		$children = array();

		foreach ( $this->buildChildren( $key, $box ) as $childKey => $child ) {
			$cart->cart_contents[ $childKey ] = $child;
			$children[]                       = $childKey;

			/**
			 * A child line was written into the cart.
			 *
			 * @param string $childKey
			 * @param string $key      Box cart key.
			 */
			do_action( 'u2code_bab/cart/child_added', $childKey, $key );
		}

		$cart->cart_contents[ $key ][ CartItems::CHILDREN ] = $children;

		/**
		 * A box and its children are in the cart.
		 *
		 * @param string $key Box cart key.
		 */
		do_action( 'u2code_bab/cart/box_added', $key );
	}

	/**
	 * Child cart lines for a box line, keyed by their cart keys.
	 *
	 * @param string $key Box cart key.
	 * @param array  $box Box cart item.
	 *
	 * @return array<string, array>
	 */
	public function buildChildren( string $key, array $box ): array {
		$cart     = WC()->cart;
		$boxes    = max( 1, (int) $box['quantity'] );
		$children = array();

		foreach ( CartItems::config( $box ) as $itemId => $perBox ) {
			$product = wc_get_product( $itemId );

			if ( ! $product ) {
				continue;
			}

			$childData = array(
				CartItems::PARENT  => $key,
				CartItems::ITEM    => $itemId,
				CartItems::PER_BOX => $perBox,
			);

			$parentId   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			$childVarId = $product->is_type( 'variation' ) ? $product->get_id() : 0;
			$attributes = $product->is_type( 'variation' ) ? $product->get_variation_attributes() : array();
			$childKey   = $cart->generate_cart_id( $parentId, $childVarId, $attributes, $childData );

			$children[ $childKey ] = array_merge(
				$childData,
				array(
					'key'          => $childKey,
					'product_id'   => $parentId,
					'variation_id' => $childVarId,
					'variation'    => $attributes,
					'quantity'     => $perBox * $boxes,
					'data'         => $product,
					'data_hash'    => wc_get_cart_item_data_hash( $product ),
				)
			);
		}

		return $children;
	}

	/**
	 * Order again writes the cart directly, without add_to_cart(): give each box its children there.
	 *
	 * @param int   $orderId    Order ID.
	 * @param array $orderItems Order items.
	 * @param array $cart       Cart being built (by reference).
	 */
	public function addChildrenOrderedAgain( $orderId, $orderItems, &$cart ): void {
		foreach ( $cart as $key => $item ) {
			if ( ! isset( $item[ CartItems::BOX ] ) ) {
				continue;
			}

			$children = $this->buildChildren( (string) $key, $item );

			foreach ( $children as $childKey => $child ) {
				$cart[ $childKey ] = $child;
			}

			$cart[ $key ][ CartItems::CHILDREN ] = array_keys( $children );
		}
	}

	// ------------------------------------------------------------------------------------------------------------
	// Quantities.

	/**
	 * More boxes of the same configuration must still be in stock; child quantities cannot be changed on their own.
	 *
	 * @param bool   $passed   Passed so far.
	 * @param string $key      Cart key.
	 * @param array  $values   Cart item.
	 * @param int    $quantity New quantity.
	 *
	 * @return bool
	 */
	public function validateQuantityUpdate( $passed, $key, $values, $quantity ) {
		if ( ! $passed ) {
			return $passed;
		}

		if ( CartItems::isChild( $values ) ) {
			return (int) $quantity === (int) $values['quantity'];
		}

		if ( ! CartItems::isBox( $values ) ) {
			return $passed;
		}

		$result = ConfigurationValidator::validateBox( $values['data'], CartItems::config( $values ), max( 1, (int) $quantity ), 'cart', $this->quantitiesInCart( $key ), (array) $values[ CartItems::BOX ] );

		foreach ( $result->messages() as $message ) {
			wc_add_notice( $message, 'error' );
		}

		return $result->isValid();
	}

	/**
	 * Child quantity = quantity per box x number of boxes.
	 *
	 * @param string $key      Cart key.
	 * @param int    $quantity New quantity.
	 */
	public function syncQuantities( $key, $quantity ): void {
		$cart = WC()->cart;

		if ( ! isset( $cart->cart_contents[ $key ] ) || ! CartItems::isBox( $cart->cart_contents[ $key ] ) ) {
			return;
		}

		foreach ( CartItems::childrenOf( $key, $cart->cart_contents ) as $childKey => $child ) {
			$cart->cart_contents[ $childKey ]['quantity'] = (int) $child[ CartItems::PER_BOX ] * (int) $quantity;
		}
	}

	// ------------------------------------------------------------------------------------------------------------
	// Removing and restoring.

	/**
	 * Removing a box removes its children.
	 *
	 * @param string  $key  Cart key being removed.
	 * @param WC_Cart $cart Cart.
	 */
	public function beforeRemove( $key, $cart ): void {
		if ( $this->internal || ! isset( $cart->cart_contents[ $key ] ) || ! CartItems::isBox( $cart->cart_contents[ $key ] ) ) {
			return;
		}

		$this->removingBox[ $key ] = true;
		$this->internal            = true;

		foreach ( array_keys( CartItems::childrenOf( $key, $cart->cart_contents ) ) as $childKey ) {
			$cart->remove_cart_item( $childKey );
		}

		$this->internal = false;
	}

	/**
	 * A child removed on its own (not with its box) takes the whole box with it: a box is never left incomplete.
	 *
	 * @param string  $key  Removed cart key.
	 * @param WC_Cart $cart Cart.
	 */
	public function afterRemove( $key, $cart ): void {
		if ( $this->internal ) {
			return;
		}

		$removed = isset( $cart->removed_cart_contents[ $key ] ) ? $cart->removed_cart_contents[ $key ] : null;

		if ( ! $removed || ! CartItems::isChild( $removed ) ) {
			unset( $this->removingBox[ $key ] );

			return;
		}

		$boxKey = $removed[ CartItems::PARENT ];

		if ( isset( $cart->cart_contents[ $boxKey ] ) && empty( $this->removingBox[ $boxKey ] ) ) {
			$cart->remove_cart_item( $boxKey );
			wc_add_notice( __( 'Items cannot be taken out of a box on their own, so the whole box was removed.', 'u2code-build-a-box-for-woocommerce' ), 'notice' );
		}
	}

	/**
	 * Whether this box's items are being removed together with it.
	 *
	 * @param string $boxKey Box cart key.
	 */
	public function isRemovingBox( string $boxKey ): bool {
		return ! empty( $this->removingBox[ $boxKey ] );
	}

	/**
	 * Undo a box removal: its children come back too.
	 *
	 * @param string  $key  Restored cart key.
	 * @param WC_Cart $cart Cart.
	 */
	public function afterRestore( $key, $cart ): void {
		if ( $this->internal || ! isset( $cart->cart_contents[ $key ] ) || ! CartItems::isBox( $cart->cart_contents[ $key ] ) ) {
			return;
		}

		$this->internal = true;

		foreach ( $cart->removed_cart_contents as $removedKey => $removed ) {
			if ( CartItems::isChild( $removed ) && $removed[ CartItems::PARENT ] === $key ) {
				$cart->restore_cart_item( $removedKey );
			}
		}

		$this->internal = false;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Integrity.

	/**
	 * After the cart loads from the session: drop orphan children and boxes whose children are missing.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function repairCart( $cart ): void {
		$contents = $cart->cart_contents;
		$changed  = false;

		foreach ( $contents as $key => $item ) {
			if ( CartItems::isChild( $item ) && ( ! isset( $contents[ $item[ CartItems::PARENT ] ] ) || ! CartItems::isBox( $contents[ $item[ CartItems::PARENT ] ] ) ) ) {
				unset( $contents[ $key ] );
				$changed = true;
			}
		}

		foreach ( $contents as $key => $item ) {
			if ( ! CartItems::isBox( $item ) ) {
				continue;
			}

			$expected = count( CartItems::config( $item ) );
			$found    = count( CartItems::childrenOf( $key, $contents ) );

			if ( $expected !== $found ) {
				foreach ( array_keys( CartItems::childrenOf( $key, $contents ) ) as $childKey ) {
					unset( $contents[ $childKey ] );
				}

				unset( $contents[ $key ] );
				$changed = true;

				if ( isset( $item['data'] ) && is_callable( array( $item['data'], 'get_name' ) ) && function_exists( 'wc_add_notice' ) ) {
					wc_add_notice(
						sprintf(
							/* translators: %s: box name */
							__( '%s was removed from your cart because one of its items is no longer available.', 'u2code-build-a-box-for-woocommerce' ),
							$item['data']->get_name()
						),
						'error'
					);
				}
			}
		}

		if ( $changed ) {
			$cart->cart_contents = $contents;
		}
	}

	/**
	 * Re-check every box against its rules and current stock; a box that no longer works is removed, with the reason.
	 */
	public function checkCartItems(): void {
		$cart = WC()->cart;

		foreach ( $cart->get_cart() as $key => $item ) {
			if ( isset( $item['data'] ) && $item['data'] instanceof BoxProduct && ! isset( $item[ CartItems::BOX ] ) ) {
				// A box that reached the cart without its items (another plugin or a crafted request).
				$cart->remove_cart_item( $key );
				wc_add_notice( __( 'A box without its items was removed from your cart. Choose the items and add it again.', 'u2code-build-a-box-for-woocommerce' ), 'error' );
				continue;
			}

			if ( ! CartItems::isBox( $item ) ) {
				continue;
			}

			$result = ConfigurationValidator::validateBox( $item['data'], CartItems::config( $item ), (int) $item['quantity'], 'cart', $this->quantitiesInCart( $key ), (array) $item[ CartItems::BOX ] );

			if ( $result->isValid() ) {
				continue;
			}

			$name = $item['data']->get_name();
			$cart->remove_cart_item( $key );

			wc_add_notice(
				sprintf(
					/* translators: 1: box name, 2: reasons */
					__( '%1$s was removed from your cart: %2$s', 'u2code-build-a-box-for-woocommerce' ),
					$name,
					implode( ' ', $result->messages() )
				),
				'error'
			);
		}
	}

	/**
	 * Quantities of every product in the cart, optionally leaving out one box and its children.
	 *
	 * @param string $exceptBoxKey Box cart key to leave out.
	 *
	 * @return array<int, int> Product or variation ID => quantity.
	 */
	public function quantitiesInCart( string $exceptBoxKey = '' ): array {
		$quantities = array();

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $quantities;
		}

		foreach ( WC()->cart->get_cart_contents() as $key => $item ) {
			if ( $key === $exceptBoxKey || ( CartItems::isChild( $item ) && $item[ CartItems::PARENT ] === $exceptBoxKey ) || CartItems::isBox( $item ) ) {
				continue;
			}

			$id                = ! empty( $item['variation_id'] ) ? (int) $item['variation_id'] : (int) $item['product_id'];
			$quantities[ $id ] = ( isset( $quantities[ $id ] ) ? $quantities[ $id ] : 0 ) + (int) $item['quantity'];
		}

		return $quantities;
	}

	// ------------------------------------------------------------------------------------------------------------
	// Coupons.

	/**
	 * Items inside a box take the coupon validity of the box.
	 *
	 * @param bool        $valid   Valid so far.
	 * @param \WC_Product $product Product.
	 * @param \WC_Coupon  $coupon  Coupon.
	 * @param array       $values  Cart item.
	 *
	 * @return bool
	 */
	public function couponValidity( $valid, $product, $coupon, $values ) {
		static $checking = false;

		if ( $checking || ! is_array( $values ) || ! CartItems::isChild( $values ) ) {
			return $valid;
		}

		$box = CartItems::parentOf( $values );

		if ( ! $box ) {
			return $valid;
		}

		$checking = true;
		$valid    = $coupon->is_valid_for_product( $box['data'], $box );
		$checking = false;

		return $valid;
	}
}
