<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use U2Code\BuildABox\Box\ConfigurationValidator;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Product\BoxProduct;
use WP_REST_Request;

/**
 * Boxes in the Store API (Cart, Checkout and Mini-Cart blocks):
 *
 * - add-item: the box's items come in the request parameter "u2code_bab_config" (item ID => quantity per box) and
 *   go through the same validator as the product form; a box without items is refused.
 * - every cart read re-validates each box; items cannot change quantity or be removed on their own.
 * - cart items carry the parent key (WooCommerce 11.3+) and an "u2code_bab" extension block.
 */
class StoreApi {

	const NAMESPACE_KEY = 'u2code_bab';
	const REQUEST_PARAM = 'u2code_bab_config';

	public function __construct() {
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( $this, 'addToCartData' ), 10, 2 );
		add_action( 'woocommerce_store_api_validate_add_to_cart', array( $this, 'validateAdd' ), 10, 2 );
		add_action( 'woocommerce_store_api_validate_cart_item', array( $this, 'validateCartItem' ), 10, 2 );
		add_action( 'woocommerce_remove_cart_item', array( $this, 'refuseChildRemoval' ), 5, 2 );

		add_filter( 'woocommerce_store_api_product_quantity_editable', array( $this, 'editable' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'minimum' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'maximum' ), 10, 3 );
		add_filter( 'woocommerce_store_api_cart_item_parent_item_key', array( $this, 'parentKey' ), 10, 2 );

		// The plugin boots on plugins_loaded 20; WooCommerce Blocks may already be loaded by then.
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->registerSchema();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'registerSchema' ) );
		}
	}

	/**
	 * Read the box configuration from an add-item request.
	 *
	 * @param array           $data    Add-to-cart data.
	 * @param WP_REST_Request $request Request.
	 *
	 * @return array
	 */
	public function addToCartData( $data, $request ) {
		$config = $request instanceof WP_REST_Request ? $request->get_param( self::REQUEST_PARAM ) : null;

		if ( ! is_array( $config ) ) {
			return $data;
		}

		$clean = array();

		foreach ( $config as $id => $qty ) {
			if ( absint( $id ) && absint( $qty ) ) {
				$clean[ absint( $id ) ] = absint( $qty );
			}
		}

		/**
		 * The box's cart data for a Store API add (modules add their own request fields here, such as a size).
		 * Validated by the same rules as a box added from its form.
		 *
		 * @param array            $boxData array{ config: array<int, int> }.
		 * @param \WP_REST_Request $request Request.
		 */
		$boxData           = (array) apply_filters( 'u2code_bab/store_api/box_data', array( 'config' => $clean ), $request );
		$boxData['config'] = $clean;

		$data['cart_item_data'][ CartItems::BOX ] = $boxData;

		return $data;
	}

	/**
	 * Validate a box added through the Store API.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $request Add-to-cart data.
	 *
	 * @throws RouteException When the box or its items are not valid.
	 */
	public function validateAdd( $product, $request ): void {
		if ( ! $product instanceof BoxProduct ) {
			return;
		}

		if ( ! isset( $request['cart_item_data'][ CartItems::BOX ]['config'] ) ) {
			throw new RouteException( 'u2code_bab_box_without_items', esc_html__( 'Choose the items for your box on its product page.', 'u2code-build-a-box-for-woocommerce' ), 400 );
		}

		$result = ConfigurationValidator::validateBox(
			$product,
			(array) $request['cart_item_data'][ CartItems::BOX ]['config'],
			max( 1, (int) $request['quantity'] ),
			'store-api',
			ServiceContainer::instance()->get( CartManager::class )->quantitiesInCart(),
			(array) $request['cart_item_data'][ CartItems::BOX ]
		);

		if ( ! $result->isValid() ) {
			throw new RouteException( 'u2code_bab_invalid_box', esc_html( implode( ' ', $result->messages() ) ), 400 );
		}
	}

	/**
	 * Re-validate each box whenever the Store API validates the cart (cart reads and checkout).
	 *
	 * @param \WC_Product $product  Product.
	 * @param array       $cartItem Cart item.
	 *
	 * @throws RouteException When a box is no longer valid.
	 */
	public function validateCartItem( $product, $cartItem ): void {
		if ( ! $product instanceof BoxProduct ) {
			return;
		}

		if ( ! isset( $cartItem[ CartItems::BOX ] ) ) {
			throw new RouteException( 'u2code_bab_box_without_items', esc_html__( 'A box in your cart has no items. Remove it and add it again from its product page.', 'u2code-build-a-box-for-woocommerce' ), 409 );
		}

		$result = ConfigurationValidator::validateBox(
			$product,
			CartItems::config( $cartItem ),
			(int) $cartItem['quantity'],
			'store-api',
			ServiceContainer::instance()->get( CartManager::class )->quantitiesInCart( (string) $cartItem['key'] ),
			(array) $cartItem[ CartItems::BOX ]
		);

		if ( ! $result->isValid() ) {
			throw new RouteException(
				'u2code_bab_invalid_box',
				esc_html(
					sprintf(
						/* translators: 1: box name, 2: reasons */
						__( '%1$s: %2$s Remove the box, then build it again.', 'u2code-build-a-box-for-woocommerce' ),
						$product->get_name(),
						implode( ' ', $result->messages() )
					)
				),
				409
			);
		}
	}

	/**
	 * Store API requests may not remove an item from its box; the shopper removes the box instead.
	 *
	 * @param string   $key  Cart key.
	 * @param \WC_Cart $cart Cart.
	 *
	 * @throws RouteException When a Store API request removes an item on its own.
	 */
	public function refuseChildRemoval( $key, $cart ): void {
		if ( ! $this->isStoreApiRequest() || ! isset( $cart->cart_contents[ $key ] ) || ! CartItems::isChild( $cart->cart_contents[ $key ] ) ) {
			return;
		}

		$item = $cart->cart_contents[ $key ];
		$box  = isset( $cart->cart_contents[ $item[ CartItems::PARENT ] ] ) ? $cart->cart_contents[ $item[ CartItems::PARENT ] ] : null;

		// Removing the box removes its items: only a removal aimed at the item itself is refused.
		if ( ! $box || ServiceContainer::instance()->get( CartManager::class )->isRemovingBox( $item[ CartItems::PARENT ] ) ) {
			return;
		}

		throw new RouteException(
			'u2code_bab_item_in_box',
			esc_html(
				sprintf(
					/* translators: 1: item name, 2: box name */
					__( '%1$s is part of %2$s and cannot be removed on its own. Remove the box instead.', 'u2code-build-a-box-for-woocommerce' ),
					$item['data']->get_name(),
					$box['data']->get_name()
				)
			),
			400
		);
	}

	/**
	 * Items in a box: quantity not editable.
	 *
	 * @param bool        $value    Editable.
	 * @param \WC_Product $product  Product.
	 * @param array|null  $cartItem Cart item.
	 *
	 * @return bool
	 */
	public function editable( $value, $product, $cartItem = null ) {
		return is_array( $cartItem ) && CartItems::isChild( $cartItem ) ? false : $value;
	}

	/**
	 * Items in a box: the only allowed quantity is the current one.
	 *
	 * @param int|float   $value    Minimum.
	 * @param \WC_Product $product  Product.
	 * @param array|null  $cartItem Cart item.
	 *
	 * @return int|float
	 */
	public function minimum( $value, $product, $cartItem = null ) {
		return is_array( $cartItem ) && CartItems::isChild( $cartItem ) ? (int) $cartItem['quantity'] : $value;
	}

	/**
	 * Items in a box: the only allowed quantity is the current one. Boxes: no more than stock allows.
	 *
	 * @param int|float   $value    Maximum.
	 * @param \WC_Product $product  Product.
	 * @param array|null  $cartItem Cart item.
	 *
	 * @return int|float
	 */
	public function maximum( $value, $product, $cartItem = null ) {
		if ( ! is_array( $cartItem ) ) {
			return $value;
		}

		if ( CartItems::isChild( $cartItem ) ) {
			return (int) $cartItem['quantity'];
		}

		if ( ! CartItems::isBox( $cartItem ) ) {
			return $value;
		}

		$inCart = ServiceContainer::instance()->get( CartManager::class )->quantitiesInCart( (string) $cartItem['key'] );

		foreach ( CartItems::config( $cartItem ) as $id => $perBox ) {
			$item      = wc_get_product( $id );
			$available = $item ? ConfigurationValidator::available( $item ) : 0;

			if ( null !== $available ) {
				$left  = max( 0, $available - ( isset( $inCart[ $id ] ) ? $inCart[ $id ] : 0 ) );
				$value = min( $value, (int) floor( $left / max( 1, $perBox ) ) );
			}
		}

		return max( (int) $cartItem['quantity'] > 0 ? 1 : 0, $value );
	}

	/**
	 * WooCommerce 11.3+: child lines name their box.
	 *
	 * @param string|null $parentKey Parent key.
	 * @param array       $cartItem  Cart item.
	 *
	 * @return string|null
	 */
	public function parentKey( $parentKey, $cartItem ) {
		return is_array( $cartItem ) && CartItems::isChild( $cartItem ) ? (string) $cartItem[ CartItems::PARENT ] : $parentKey;
	}

	public function registerSchema(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! class_exists( CartItemSchema::class ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartItemSchema::IDENTIFIER,
				'namespace'       => self::NAMESPACE_KEY,
				'data_callback'   => array( $this, 'cartItemData' ),
				'schema_callback' => array( $this, 'cartItemSchema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Extension data for one cart item.
	 *
	 * @param array $cartItem Cart item.
	 *
	 * @return array
	 */
	public function cartItemData( $cartItem ): array {
		if ( CartItems::isBox( $cartItem ) ) {
			return array(
				'role'         => 'box',
				'box_key'      => (string) $cartItem['key'],
				'parent_key'   => null,
				'per_box'      => null,
				'price_hidden' => false,
				'per_item'     => $cartItem['data']->isPricedPerItem(),
			);
		}

		if ( CartItems::isChild( $cartItem ) ) {
			$box = CartItems::parentOf( $cartItem );

			return array(
				'role'         => 'item',
				'box_key'      => null,
				'parent_key'   => (string) $cartItem[ CartItems::PARENT ],
				'per_box'      => (int) $cartItem[ CartItems::PER_BOX ],
				'price_hidden' => $box && $box['data'] instanceof BoxProduct && ! $box['data']->isPricedPerItem() && (float) $cartItem['data']->get_price() <= 0,
				'per_item'     => $box && $box['data'] instanceof BoxProduct && $box['data']->isPricedPerItem(),
			);
		}

		return array();
	}

	public function cartItemSchema(): array {
		$nullableString = array(
			'type'     => array( 'string', 'null' ),
			'context'  => array( 'view', 'edit' ),
			'readonly' => true,
		);

		return array(
			'role'         => array(
				'description' => __( 'box for a box line, item for an item inside a box.', 'u2code-build-a-box-for-woocommerce' ),
				'type'        => array( 'string', 'null' ),
				'enum'        => array( 'box', 'item', null ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'box_key'      => $nullableString,
			'parent_key'   => $nullableString,
			'per_box'      => array(
				'type'     => array( 'integer', 'null' ),
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
			'price_hidden' => array(
				'type'     => 'boolean',
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
			'per_item'     => array(
				'type'     => 'boolean',
				'context'  => array( 'view', 'edit' ),
				'readonly' => true,
			),
		);
	}

	private function isStoreApiRequest(): bool {
		return function_exists( 'WC' ) && is_callable( array( WC(), 'is_store_api_request' ) ) && WC()->is_store_api_request();
	}
}
