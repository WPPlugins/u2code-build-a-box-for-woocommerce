<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;

/**
 * "Packed together": the items do not ship on their own (CartPricing marks them), and their value and, when chosen,
 * their weight are folded into a copy of the box line inside each shipping package.
 */
class Shipping {

	public function __construct() {
		add_filter( 'woocommerce_cart_shipping_packages', array( $this, 'foldPackages' ), 20 );
	}

	/**
	 * Fold packed children into their box line.
	 *
	 * @param array $packages Shipping packages.
	 *
	 * @return array
	 */
	public function foldPackages( $packages ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $packages;
		}

		$contents = WC()->cart->get_cart_contents();

		foreach ( $packages as $p => $package ) {
			if ( empty( $package['contents'] ) || ! is_array( $package['contents'] ) ) {
				continue;
			}

			foreach ( $package['contents'] as $key => $line ) {
				if ( ! CartItems::isBox( $line ) || BoxProduct::PACKING_TOGETHER !== $line['data']->get_packing_mode() ) {
					continue;
				}

				$weight = (float) $line['data']->get_weight();
				$value  = 0.0;
				$tax    = 0.0;

				foreach ( CartItems::childrenOf( $key, $contents ) as $child ) {
					// Line totals may not exist yet: WooCommerce builds packages during the tax lookup too.
					$value += isset( $child['line_total'] ) ? (float) $child['line_total'] : 0.0;
					$tax   += isset( $child['line_tax'] ) ? (float) $child['line_tax'] : 0.0;

					if ( 'box_plus_items' === $line['data']->get_weight_mode() ) {
						$weight += (float) $child['data']->get_weight() * (int) $child[ CartItems::PER_BOX ];
					}
				}

				$boxCopy = clone $line['data'];
				$boxCopy->set_weight( (string) $weight );

				$packages[ $p ]['contents'][ $key ]['data'] = $boxCopy;

				if ( isset( $line['line_total'] ) ) {
					$packages[ $p ]['contents'][ $key ]['line_total'] = (float) $line['line_total'] + $value;
				}

				if ( isset( $line['line_tax'] ) ) {
					$packages[ $p ]['contents'][ $key ]['line_tax'] = (float) $line['line_tax'] + $tax;
				}

				if ( isset( $packages[ $p ]['contents_cost'] ) ) {
					$packages[ $p ]['contents_cost'] = (float) $packages[ $p ]['contents_cost'] + $value;
				}
			}
		}

		return $packages;
	}
}
