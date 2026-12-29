<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * How boxes look in the classic cart and mini cart: children indented, fixed quantities, no remove link,
 * "Included" instead of a price in fixed-price boxes, box totals on per-item boxes, and the box's contents
 * listed under its name.
 */
class CartDisplay {

	public function __construct() {
		add_filter( 'woocommerce_cart_item_class', array( $this, 'rowClass' ), 10, 3 );
		add_filter( 'woocommerce_mini_cart_item_class', array( $this, 'rowClass' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'quantity' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'removeLink' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_price', array( $this, 'price' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'subtotal' ), 10, 3 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'itemData' ), 10, 2 );
		add_filter( 'woocommerce_cart_contents_count', array( $this, 'count' ) );
	}

	/**
	 * Row classes for box and child lines.
	 *
	 * @param string $class Classes.
	 * @param array  $item  Cart item.
	 * @param string $key   Cart key.
	 *
	 * @return string
	 */
	public function rowClass( $class, $item, $key ) {
		if ( CartItems::isBox( $item ) ) {
			return $class . ' u2code-bab-cart-box';
		}

		if ( CartItems::isChild( $item ) ) {
			return $class . ' u2code-bab-cart-item';
		}

		return $class;
	}

	/**
	 * Children show their quantity as text: they change only with their box.
	 *
	 * @param string $html Quantity HTML.
	 * @param string $key  Cart key.
	 * @param array  $item Cart item.
	 *
	 * @return string
	 */
	public function quantity( $html, $key, $item = array() ) {
		if ( ! $item && function_exists( 'WC' ) && WC()->cart ) {
			$contents = WC()->cart->get_cart_contents();
			$item     = isset( $contents[ $key ] ) ? $contents[ $key ] : array();
		}

		if ( CartItems::isChild( $item ) ) {
			return '<span class="u2code-bab-cart-item__qty">' . esc_html( (string) $item['quantity'] ) . '</span>';
		}

		return $html;
	}

	/**
	 * No remove link on children.
	 *
	 * @param string $link Link HTML.
	 * @param string $key  Cart key.
	 *
	 * @return string
	 */
	public function removeLink( $link, $key ) {
		$contents = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents() : array();

		return isset( $contents[ $key ] ) && CartItems::isChild( $contents[ $key ] ) ? '' : $link;
	}

	/**
	 * Price column.
	 *
	 * @param string $html Price HTML.
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 *
	 * @return string
	 */
	public function price( $html, $item, $key ) {
		if ( CartItems::isChild( $item ) && $this->inFixedBox( $item ) ) {
			return $this->includedLabel();
		}

		return $html;
	}

	/**
	 * Subtotal column: items in fixed-price boxes show "Included"; everything else shows its own line, so the column
	 * adds up to the cart subtotal. A per-item box says what the whole box costs under its name.
	 *
	 * @param string $html Subtotal HTML.
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 *
	 * @return string
	 */
	public function subtotal( $html, $item, $key ) {
		if ( CartItems::isChild( $item ) && $this->inFixedBox( $item ) ) {
			return $this->includedLabel();
		}

		return $html;
	}

	/**
	 * "Part of" under a child; nothing extra under a box (its items are listed right below it).
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 *
	 * @return array
	 */
	public function itemData( $data, $item ) {
		// A per-item box line costs its fee; its items carry the rest. Say what the whole box costs.
		if ( CartItems::isBox( $item ) && $item['data']->isPricedPerItem() && isset( $item['key'] ) ) {
			$data[] = array(
				'key'   => __( 'Box total', 'u2code-build-a-box-for-woocommerce' ),
				'value' => wp_strip_all_tags( wc_price( $this->boxTotal( (string) $item['key'], $item ) ) ),
			);
		}

		if ( CartItems::isChild( $item ) && (int) $item[ CartItems::PER_BOX ] > 0 ) {
			$box = CartItems::parentOf( $item );

			if ( $box && (int) $box['quantity'] > 1 ) {
				$data[] = array(
					'key'   => __( 'Per box', 'u2code-build-a-box-for-woocommerce' ),
					'value' => (string) (int) $item[ CartItems::PER_BOX ],
				);
			}
		}

		return $data;
	}

	/**
	 * Count boxes, not the items inside them (setting, on by default).
	 *
	 * @param int $count Item count.
	 *
	 * @return int
	 */
	public function count( $count ) {
		if ( 'no' === get_option( Options::COUNT_BOXES_AS_ONE, 'yes' ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $count;
		}

		foreach ( WC()->cart->get_cart_contents() as $item ) {
			if ( CartItems::isChild( $item ) ) {
				$count -= (int) $item['quantity'];
			}
		}

		return max( 0, $count );
	}

	/**
	 * An item included in a fixed-price box at no extra cost (an item that costs extra shows its price).
	 *
	 * @param array $item Cart item.
	 */
	private function inFixedBox( array $item ): bool {
		$box = CartItems::parentOf( $item );

		return $box && $box['data'] instanceof BoxProduct && ! $box['data']->isPricedPerItem() && (float) $item['data']->get_price() <= 0;
	}

	private function includedLabel(): string {
		$label = (string) get_option( Options::CHILD_PRICE_LABEL, __( 'Included', 'u2code-build-a-box-for-woocommerce' ) );

		return '<span class="u2code-bab-included">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Line total of a per-item box: its fee plus its items, from WooCommerce's own line subtotals (so it matches the
	 * cart totals to the cent), in the cart's tax display mode.
	 *
	 * @param string $key  Box cart key.
	 * @param array  $item Box cart item.
	 */
	private function boxTotal( string $key, array $item ): float {
		$lines = array( $item );

		foreach ( CartItems::childrenOf( $key, WC()->cart->get_cart_contents() ) as $child ) {
			$lines[] = $child;
		}

		$inclusive = WC()->cart->display_prices_including_tax();
		$total     = 0.0;

		foreach ( $lines as $line ) {
			if ( isset( $line['line_subtotal'] ) ) {
				$total += (float) $line['line_subtotal'] + ( $inclusive && isset( $line['line_subtotal_tax'] ) ? (float) $line['line_subtotal_tax'] : 0.0 );
			} else {
				$total += (float) wc_get_price_to_display( $line['data'], array( 'qty' => (int) $line['quantity'] ) );
			}
		}

		return $total;
	}
}
