<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use WC_Product;

/**
 * Unit prices as shoppers see them (the store's tax display), without rounding each unit to the cent.
 *
 * WooCommerce rounds a displayed price to the cent, and the cart rounds each line (unit price times quantity) once.
 * A builder that added rounded units would drift from the cart by a cent: $1.25 plus 10% tax shows as $1.38, two of
 * them as $2.76, while the cart charges $2.75. Lines built from these units round the way the cart does.
 */
final class DisplayPrice {

	/**
	 * Units priced at once: the result is exact to a hundredth of a cent.
	 */
	const PRECISION = 10000;

	/**
	 * A unit price as shown.
	 *
	 * @param WC_Product $product Product (its tax class and the store's tax display apply).
	 * @param float|null $price   Price to show, or the product's own (as filters such as currency conversion give it).
	 */
	public static function unit( WC_Product $product, ?float $price = null ): float {
		$args = array( 'qty' => self::PRECISION );

		if ( null !== $price ) {
			$args['price'] = $price;
		}

		return round( (float) wc_get_price_to_display( $product, $args ) / self::PRECISION, 6 );
	}
}
