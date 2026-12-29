<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;
use U2Code\BuildABox\Product\ContentsResolver;

/**
 * The one place that decides whether a box configuration may be bought. Every entry point calls it: classic
 * add-to-cart, cart updates, the cart check, the Store API, the shortcode form and premium modules.
 */
final class ConfigurationValidator {

	/**
	 * Validate a box product's configuration.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $config  Item ID => quantity per box, as posted.
	 * @param int        $boxes   Number of boxes.
	 * @param string     $context add-to-cart, cart, store-api, admin.
	 * @param array      $inCart  Item ID => quantity already in the cart outside this box line.
	 * @param array      $boxData The box's cart data (config plus anything modules added, such as a chosen size).
	 */
	public static function validateBox( BoxProduct $box, array $config, int $boxes = 1, string $context = 'add-to-cart', array $inCart = array(), array $boxData = array() ): ValidationResult {
		$rules = BoxOptions::sizeRule( $box, $config, $boxData );

		$result = self::check( $rules, ( new ContentsResolver() )->pool( $box ), $config, $boxes, $inCart );

		/**
		 * Extra validation (premium modules add composition rules here).
		 *
		 * @param ValidationResult $result
		 * @param BoxProduct       $box
		 * @param int              $boxes
		 * @param string           $context
		 * @param array            $config  Item ID => quantity per box.
		 * @param array            $boxData The box's cart data.
		 */
		return apply_filters( 'u2code_bab/box/validate', $result, $box, $boxes, $context, $config, $boxData );
	}

	/**
	 * Pure check of a configuration against size rules and a pool.
	 *
	 * @param array $rules  array{ size_min: int, size_max: int|null }.
	 * @param array $pool   Item ID => array{ product: object, min: int, max: int|null }.
	 * @param array $config Item ID => quantity per box.
	 * @param int   $boxes  Number of boxes.
	 * @param array $inCart Item ID => quantity already in the cart.
	 */
	public static function check( array $rules, array $pool, array $config, int $boxes = 1, array $inCart = array() ): ValidationResult {
		$boxes = max( 1, $boxes );
		$clean = array();

		foreach ( $config as $id => $qty ) {
			$id  = absint( $id );
			$qty = absint( $qty );

			if ( $id && $qty ) {
				$clean[ $id ] = ( isset( $clean[ $id ] ) ? $clean[ $id ] : 0 ) + $qty;
			}
		}

		$result = new ValidationResult( $clean );
		$min    = max( 1, (int) ( isset( $rules['size_min'] ) ? $rules['size_min'] : 1 ) );
		$max    = isset( $rules['size_max'] ) && null !== $rules['size_max'] ? (int) $rules['size_max'] : null;
		$count  = $result->count();

		if ( ! $clean ) {
			$result->add( 'empty', __( 'Your box is empty. Choose some items first.', 'u2code-build-a-box-for-woocommerce' ) );
		}

		foreach ( $clean as $id => $qty ) {
			if ( ! isset( $pool[ $id ] ) ) {
				$result->add( 'not_allowed', __( 'An item you chose cannot go in this box.', 'u2code-build-a-box-for-woocommerce' ) );
				continue;
			}

			$entry = $pool[ $id ];
			$name  = $entry['product']->get_name();

			if ( null !== $entry['max'] && $qty > $entry['max'] ) {
				/* translators: 1: maximum quantity, 2: item name */
				$result->add( 'item_max', sprintf( __( 'You can put at most %1$d of %2$s in this box.', 'u2code-build-a-box-for-woocommerce' ), $entry['max'], $name ) );
			}

			$available = self::available( $entry['product'] );
			$wanted    = $qty * $boxes + ( isset( $inCart[ $id ] ) ? (int) $inCart[ $id ] : 0 );

			if ( 0 === $available ) {
				/* translators: %s: item name */
				$result->add( 'unavailable', sprintf( __( '%s is out of stock.', 'u2code-build-a-box-for-woocommerce' ), $name ) );
			} elseif ( null !== $available && $wanted > $available ) {
				/* translators: 1: quantity in stock, 2: item name */
				$result->add( 'stock', sprintf( __( 'Only %1$d of %2$s left in stock.', 'u2code-build-a-box-for-woocommerce' ), $available, $name ) );
			}
		}

		foreach ( $pool as $id => $entry ) {
			$has = isset( $clean[ $id ] ) ? $clean[ $id ] : 0;

			if ( $entry['min'] > 0 && $has < $entry['min'] ) {
				/* translators: 1: minimum quantity, 2: item name */
				$result->add( 'item_min', sprintf( __( 'This box needs at least %1$d of %2$s.', 'u2code-build-a-box-for-woocommerce' ), $entry['min'], $entry['product']->get_name() ) );
			}
		}

		if ( $clean && $count < $min ) {
			$missing = $min - $count;
			/* translators: %d: number of items still missing */
			$result->add( 'too_few', sprintf( _n( 'Add %d more item to fill the box.', 'Add %d more items to fill the box.', $missing, 'u2code-build-a-box-for-woocommerce' ), $missing ) );
		}

		if ( null !== $max && $count > $max ) {
			$extra = $count - $max;
			/* translators: %d: number of items over the limit */
			$result->add( 'too_many', sprintf( _n( 'Remove %d item: the box is too full.', 'Remove %d items: the box is too full.', $extra, 'u2code-build-a-box-for-woocommerce' ), $extra ) );
		}

		return $result;
	}

	/**
	 * Units of an item that can be bought: 0 when it cannot be bought, null when stock does not limit it.
	 *
	 * @param object $product WC_Product (or a test double with the same methods).
	 */
	public static function available( $product ): ?int {
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return 0;
		}

		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			return max( 0, (int) $product->get_stock_quantity() );
		}

		return null;
	}
}
