<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * What a box asks of a shopper before it is filled, and what each answer means for its size and prices.
 *
 * A plain box has one option. A module can offer several (one per box size, for example): each option is box data,
 * as it would sit in the cart, and the size rule and pricing filters read it. The cart, the builder, the validator
 * and the price range all go through here, so they agree.
 */
final class BoxOptions {

	/**
	 * The options a box offers, as box data (a plain box: one empty option).
	 *
	 * @return array[]
	 */
	public static function all( BoxProduct $box ): array {
		/**
		 * The choices a box offers before it is filled, as box data: one entry per choice. The box's price range
		 * and stock status cover all of them.
		 *
		 * @param array[]    $options Box data per option; one empty entry for a plain box.
		 * @param BoxProduct $box     Box.
		 */
		$options = array_values( array_filter( (array) apply_filters( 'u2code_bab/box/options', array( array() ), $box ), 'is_array' ) );

		return $options ? $options : array( array() );
	}

	/**
	 * The size rule for a box with the given box data: array{ size_min: int, size_max: int|null }.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $config  Item ID => quantity per box, when known.
	 * @param array      $boxData The box's cart data (config plus what modules added, such as a chosen size).
	 */
	public static function sizeRule( BoxProduct $box, array $config = array(), array $boxData = array() ): array {
		/**
		 * Size rule of a box: array{ size_min: int, size_max: int|null }.
		 *
		 * @param array      $rules
		 * @param BoxProduct $box
		 * @param array      $config
		 * @param array      $boxData
		 */
		$rules = (array) apply_filters(
			'u2code_bab/box/size_rule',
			array(
				'size_min' => $box->get_size_min(),
				'size_max' => $box->getSizeMaxInt(),
			),
			$box,
			$config,
			$boxData
		);

		return array(
			'size_min' => isset( $rules['size_min'] ) ? max( 0, (int) $rules['size_min'] ) : $box->get_size_min(),
			'size_max' => isset( $rules['size_max'] ) && '' !== $rules['size_max'] ? (int) $rules['size_max'] : null,
		);
	}

	/**
	 * Box-level prices for a box line, in the store currency.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $boxLine The box line, or array( CartItems::BOX => box data ) for a box not in the cart yet.
	 *
	 * @return array{price: float|null, discount_type: string, discount_value: float, base_fee: float}
	 */
	public static function pricing( BoxProduct $box, array $boxLine = array() ): array {
		/**
		 * Box-level prices for one box line (modules set them by a chosen size, for example). Amounts are in the
		 * store currency: price and base_fee become the line's raw price, converted once on read.
		 *
		 * @param array      $pricing array{ price: float|null, discount_type: string, discount_value: float, base_fee: float }.
		 * @param BoxProduct $box     The box product.
		 * @param array      $boxLine The box line.
		 */
		$pricing = (array) apply_filters(
			'u2code_bab/box/pricing',
			array(
				'price'          => null,
				'discount_type'  => $box->get_discount_type(),
				'discount_value' => $box->get_discount_value(),
				'base_fee'       => $box->get_base_fee(),
			),
			$box,
			$boxLine
		);

		return array(
			'price'          => isset( $pricing['price'] ) && is_numeric( $pricing['price'] ) ? (float) $pricing['price'] : null,
			'discount_type'  => isset( $pricing['discount_type'] ) ? (string) $pricing['discount_type'] : BoxProduct::DISCOUNT_NONE,
			'discount_value' => isset( $pricing['discount_value'] ) ? max( 0.0, (float) $pricing['discount_value'] ) : 0.0,
			'base_fee'       => isset( $pricing['base_fee'] ) ? max( 0.0, (float) $pricing['base_fee'] ) : 0.0,
		);
	}

	/**
	 * A box line for box data that is not in the cart yet.
	 *
	 * @param array $boxData Box data.
	 */
	public static function line( array $boxData ): array {
		return array( CartItems::BOX => $boxData );
	}
}
