<?php
/**
 * Helpers for other plugins and themes that work with boxes in the cart.
 *
 * @package U2Code\BuildABox
 */

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;

/**
 * Whether a cart item is an item inside a box.
 *
 * @param array $item Cart item.
 */
function u2code_bab_is_box_child( $item ): bool {
	return is_array( $item ) && CartItems::isChild( $item );
}

/**
 * The box line of a cart item: the item itself when it is a box, its box when it is inside one, null otherwise.
 *
 * @param array $item Cart item.
 */
function u2code_bab_get_box_cart_item( $item ): ?array {
	if ( ! is_array( $item ) ) {
		return null;
	}

	if ( CartItems::isBox( $item ) ) {
		return $item;
	}

	if ( ! CartItems::isChild( $item ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return null;
	}

	$box = WC()->cart->get_cart_item( (string) $item[ CartItems::PARENT ] );

	return $box ? $box : null;
}
