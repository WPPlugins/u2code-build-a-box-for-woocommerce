<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;

/**
 * The container contract in the cart, documented in docs/HOOKS.md:
 *
 *   box line:   u2code_bab_box      => array{ config: array<int,int> }  (item ID => quantity per box)
 *               u2code_bab_children => string[]                         (child cart keys)
 *   child line: u2code_bab_parent   => string                           (box cart key)
 *               u2code_bab_item     => int                              (product or variation ID)
 *               u2code_bab_per_box  => int                              (quantity per box)
 */
final class CartItems {

	const BOX      = 'u2code_bab_box';
	const CHILDREN = 'u2code_bab_children';
	const PARENT   = 'u2code_bab_parent';
	const ITEM     = 'u2code_bab_item';
	const PER_BOX  = 'u2code_bab_per_box';

	/**
	 * Whether a cart item is a box line.
	 *
	 * @param array $item Cart item.
	 */
	public static function isBox( $item ): bool {
		return is_array( $item ) && isset( $item[ self::BOX ] ) && isset( $item['data'] ) && $item['data'] instanceof BoxProduct;
	}

	/**
	 * Whether a cart item sits inside a box.
	 *
	 * @param array $item Cart item.
	 */
	public static function isChild( $item ): bool {
		return is_array( $item ) && ! empty( $item[ self::PARENT ] );
	}

	/**
	 * Config of a box line: item ID => quantity per box.
	 *
	 * @param array $item Box cart item.
	 *
	 * @return array<int, int>
	 */
	public static function config( array $item ): array {
		$config = isset( $item[ self::BOX ]['config'] ) ? (array) $item[ self::BOX ]['config'] : array();
		$clean  = array();

		foreach ( $config as $id => $qty ) {
			if ( absint( $id ) && absint( $qty ) ) {
				$clean[ absint( $id ) ] = absint( $qty );
			}
		}

		return $clean;
	}

	/**
	 * The box line of a child, or null.
	 *
	 * @param array $item Child cart item.
	 *
	 * @return array|null
	 */
	public static function parentOf( array $item ): ?array {
		if ( ! self::isChild( $item ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		$contents = WC()->cart->get_cart_contents();

		return isset( $contents[ $item[ self::PARENT ] ] ) ? $contents[ $item[ self::PARENT ] ] : null;
	}

	/**
	 * Child lines of a box line, keyed by cart key.
	 *
	 * @param string $boxKey   Box cart key.
	 * @param array  $contents Cart contents.
	 *
	 * @return array<string, array>
	 */
	public static function childrenOf( string $boxKey, array $contents ): array {
		$children = array();

		foreach ( $contents as $key => $item ) {
			if ( self::isChild( $item ) && $item[ self::PARENT ] === $boxKey ) {
				$children[ $key ] = $item;
			}
		}

		return $children;
	}
}
