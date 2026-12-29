<?php
namespace U2Code\BuildABox\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Meta key of the "Sell only inside a box" flag on simple products and variations (box-only-items module).
 */
final class BoxOnlyMeta {

	const KEY = '_u2code_bab_box_only';

	/**
	 * Whether a product (or the parent of a variation) may be bought only inside a box.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function isBoxOnly( $product ): bool {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}

		if ( 'yes' === $product->get_meta( self::KEY ) ) {
			return true;
		}

		if ( $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );

			return $parent && 'yes' === $parent->get_meta( self::KEY );
		}

		return false;
	}
}
