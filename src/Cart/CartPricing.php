<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\BoxOptions;
use SplObjectStorage;
use U2Code\BuildABox\Box\PriceComposer;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Product;

/**
 * Prices of box lines and their children, applied as read filters on the cart's own product objects. Prices are
 * never written onto the lines, so every other plugin's price (role prices, currency conversion, fixed prices per
 * currency) is read first and the box rules apply on top, once:
 *
 * - fixed box: the box line keeps its own price; children read as 0.
 * - per-item box: children read as their normal price less the box discount; the box line reads as its fee,
 *   filtered before currency conversion (priority 5) so a currency plugin converts it once.
 */
class CartPricing {

	const CHILD_PRIORITY = 1000;
	const BOX_PRIORITY   = 5;

	/**
	 * Flags on cart product objects.
	 *
	 * @var SplObjectStorage
	 */
	private $flags;

	public function __construct() {
		$this->flags = new SplObjectStorage();

		add_action( 'woocommerce_cart_loaded_from_session', array( $this, 'refresh' ), 20 );
		add_action( 'u2code_bab/cart/box_added', array( $this, 'refresh' ) );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'refresh' ) );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'refresh' ), 1 );

		foreach ( array( 'woocommerce_product_get_price', 'woocommerce_product_variation_get_price' ) as $hook ) {
			add_filter( $hook, array( $this, 'childPrice' ), self::CHILD_PRIORITY, 2 );
		}

		// A per-item box line costs its fee (its raw price, see refresh()): its regular price says the same, or carts
		// show a "sale".
		add_filter( 'woocommerce_product_get_regular_price', array( $this, 'boxRegularPrice' ), self::BOX_PRIORITY, 2 );
		add_filter( 'woocommerce_product_get_sale_price', array( $this, 'boxSalePrice' ), self::BOX_PRIORITY, 2 );

		add_filter( 'woocommerce_product_needs_shipping', array( $this, 'needsShipping' ), 10, 2 );
	}

	/**
	 * The flag of a product object, or null.
	 *
	 * @param WC_Product $product Product.
	 *
	 * @return array|null
	 */
	public function flagOf( $product ): ?array {
		return is_object( $product ) && $this->flags->contains( $product ) ? $this->flags[ $product ] : null;
	}

	/**
	 * Recompute flags for every box line in the cart.
	 */
	public function refresh(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$this->flags = new SplObjectStorage();
		$contents    = WC()->cart->get_cart_contents();

		foreach ( $contents as $key => $item ) {
			if ( ! CartItems::isBox( $item ) ) {
				continue;
			}

			/**
			 * The box.
			 *
			 * @var BoxProduct $box
			 */
			$box      = $item['data'];
			$children = CartItems::childrenOf( $key, $contents );
			$packing  = $box->get_packing_mode();
			$ships    = BoxProduct::PACKING_SEPARATE === $packing;

			$pricing = BoxOptions::pricing( $box, $item );

			if ( ! $box->isPricedPerItem() ) {
				if ( isset( $pricing['price'] ) && is_numeric( $pricing['price'] ) ) {
					$box->set_price( (float) $pricing['price'] );
					$box->set_regular_price( (float) $pricing['price'] );
				}

				foreach ( $children as $child ) {
					/**
					 * Price of an item inside a fixed-price box, 0 unless a module charges extra for it. Read after
					 * currency conversion: return an amount in the shopper's currency.
					 *
					 * @param float      $price 0.
					 * @param array      $child The item line.
					 * @param BoxProduct $box   The cart's box product.
					 * @param array      $item  The box line.
					 */
					$extra = (float) apply_filters( 'u2code_bab/box/child_price', 0.0, $child, $box, $item );

					$this->flags[ $child['data'] ] = array(
						'zero'           => $extra <= 0,
						'extra'          => max( 0.0, $extra ),
						'needs_shipping' => $ships,
						'box_key'        => $key,
					);
				}

				continue;
			}

			$type    = (string) $pricing['discount_type'];
			$value   = (float) $pricing['discount_value'];
			$unitOff = array();

			if ( BoxProduct::DISCOUNT_FIXED === $type && $value > 0 ) {
				$lines = array();

				foreach ( $children as $childKey => $child ) {
					// Not flagged yet: this reads the price every other plugin produced.
					$lines[ $childKey ] = array(
						'price' => (float) $child['data']->get_price(),
						'qty'   => (int) $child[ CartItems::PER_BOX ],
					);
				}

				/**
				 * Convert an amount set in the store currency into the shopper's currency (currency plugins hook here).
				 *
				 * @param float $amount
				 */
				$discount = (float) apply_filters( 'u2code_bab/convert_amount', $value );
				$unitOff  = PriceComposer::spreadFixed( $lines, $discount, wc_get_price_decimals() );
			}

			foreach ( $children as $childKey => $child ) {
				$this->flags[ $child['data'] ] = array(
					'zero'           => false,
					'percent'        => BoxProduct::DISCOUNT_PERCENT === $type ? $value : 0.0,
					'unit_off'       => isset( $unitOff[ $childKey ] ) ? (float) $unitOff[ $childKey ] : 0.0,
					'needs_shipping' => $ships,
					'box_key'        => $key,
				);
			}

			$this->flags[ $box ] = array(
				'box_fee' => (float) $pricing['base_fee'],
				'box_key' => $key,
			);

			// The line's own raw price is the fee, in the store currency: a currency plugin converts it once on read,
			// and a plugin that composes line prices (Product Addons) adds its options to the fee, not to the
			// catalogue "From" price. Runs again before every totals pass, before those plugins.
			$box->set_price( (float) $pricing['base_fee'] );
		}
	}

	/**
	 * Child price: 0 in fixed boxes, discounted in per-item boxes.
	 *
	 * @param string|float $price   Price as read so far.
	 * @param WC_Product   $product Product.
	 *
	 * @return string|float
	 */
	public function childPrice( $price, $product ) {
		$flag = $this->flagOf( $product );

		if ( ! $flag || isset( $flag['box_fee'] ) ) {
			return $price;
		}

		if ( $flag['zero'] ) {
			return 0;
		}

		if ( isset( $flag['extra'] ) ) {
			return $flag['extra'];
		}

		if ( '' === $price || null === $price ) {
			return $price;
		}

		$unit = PriceComposer::unitPrice( (float) $price, $flag['percent'] > 0 ? BoxProduct::DISCOUNT_PERCENT : BoxProduct::DISCOUNT_NONE, (float) $flag['percent'] );

		return max( 0.0, $unit - (float) $flag['unit_off'] );
	}

	/**
	 * A per-item box line costs its fee; the items carry the rest.
	 *
	 * @param string|float $price   Price as read so far.
	 * @param WC_Product   $product Product.
	 *
	 * @return string|float
	 */
	public function boxPrice( $price, $product ) {
		$flag = $this->flagOf( $product );

		return $flag && isset( $flag['box_fee'] ) ? (float) $flag['box_fee'] : $price;
	}

	/**
	 * The price of a per-item box line is its raw price (the fee, set in refresh(), plus whatever a plugin that
	 * composes line prices added), so it is not forced here; only its regular price is.
	 *
	 * @param string|float $price   Price as read so far.
	 * @param WC_Product   $product Product.
	 *
	 * @return string|float
	 */
	public function boxRegularPrice( $price, $product ) {
		return $this->boxPrice( $price, $product );
	}

	/**
	 * A per-item box line has no sale price.
	 *
	 * @param string|float $price   Sale price as read so far.
	 * @param WC_Product   $product Product.
	 *
	 * @return string|float
	 */
	public function boxSalePrice( $price, $product ) {
		$flag = $this->flagOf( $product );

		return $flag && isset( $flag['box_fee'] ) ? '' : $price;
	}

	/**
	 * Items packed together, or in a box that ships nothing, do not ship on their own.
	 *
	 * @param bool       $needs   Needs shipping.
	 * @param WC_Product $product Product.
	 *
	 * @return bool
	 */
	public function needsShipping( $needs, $product ) {
		$flag = $this->flagOf( $product );

		return $flag && array_key_exists( 'needs_shipping', $flag ) && ! $flag['needs_shipping'] ? false : $needs;
	}
}
