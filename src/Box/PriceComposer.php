<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;

/**
 * Price arithmetic for boxes. Pure functions: no WordPress calls, so every rule is unit-tested.
 */
final class PriceComposer {

	/**
	 * Unit price of an item inside a per-item box after a percentage box discount.
	 */
	public static function unitPrice( float $price, string $discountType, float $discountValue ): float {
		if ( BoxProduct::DISCOUNT_PERCENT === $discountType && $discountValue > 0 ) {
			return max( 0.0, $price * ( 1 - min( 100.0, $discountValue ) / 100 ) );
		}

		return $price;
	}

	/**
	 * Spread a fixed box discount over the lines in proportion to their totals.
	 *
	 * Works on line totals: each discounted line total is rounded to the price decimals and the rounding remainder is
	 * handed out a cent at a time to the lines that lost most to rounding (largest remainder), so the rounded line
	 * totals add up to exactly "box total minus discount". The per-unit discount returned for each line is derived
	 * from its rounded line total, so WooCommerce's own line rounding lands on the same figure.
	 *
	 * @param array<string, array{price: float, qty: int}> $lines    Line key => unit price and quantity.
	 * @param float                                         $discount Discount on these lines.
	 * @param int                                           $decimals Price decimals.
	 *
	 * @return array<string, float> Line key => discount per unit.
	 */
	public static function spreadFixed( array $lines, float $discount, int $decimals = 2 ): array {
		$result = array_fill_keys( array_keys( $lines ), 0.0 );
		$unit   = pow( 10, $decimals );
		$total  = 0;

		foreach ( $lines as $line ) {
			$total += (int) round( $line['price'] * $line['qty'] * $unit );
		}

		if ( $total <= 0 || $discount <= 0 ) {
			return $result;
		}

		$target    = $total - min( $total, (int) round( $discount * $unit ) );
		$rounded   = array();
		$remainder = array();

		foreach ( $lines as $key => $line ) {
			$exact             = round( $line['price'] * $line['qty'] * $unit ) * $target / $total;
			$rounded[ $key ]   = (int) floor( $exact );
			$remainder[ $key ] = $exact - $rounded[ $key ];
		}

		$missing = $target - array_sum( $rounded );
		arsort( $remainder );

		foreach ( array_keys( $remainder ) as $key ) {
			if ( $missing <= 0 ) {
				break;
			}

			if ( $lines[ $key ]['qty'] > 0 ) {
				++$rounded[ $key ];
				--$missing;
			}
		}

		foreach ( $lines as $key => $line ) {
			if ( $line['qty'] <= 0 ) {
				continue;
			}

			$after          = $rounded[ $key ] / $unit / $line['qty'];
			$result[ $key ] = max( 0.0, min( (float) $line['price'], round( (float) $line['price'] - $after, 6 ) ) );
		}

		return $result;
	}

	/**
	 * Cheapest valid fill: required minimums first, then the cheapest items up to the box minimum.
	 *
	 * @param array $entries Item ID => array{ price: float, min: int, max: int|null, available: int|null }.
	 * @param int   $sizeMin Items needed.
	 *
	 * @return array{total: float, units: array<int, int>}|null Null when the box cannot be filled.
	 */
	public static function cheapestFill( array $entries, int $sizeMin ): ?array {
		return self::fill( $entries, $sizeMin, true );
	}

	/**
	 * Priciest valid fill up to the box maximum; null when there is no maximum or it cannot be filled.
	 *
	 * @param array    $entries Item ID => array{ price: float, min: int, max: int|null, available: int|null }.
	 * @param int|null $sizeMax Box maximum.
	 * @param int      $sizeMin Box minimum.
	 *
	 * @return array{total: float, units: array<int, int>}|null
	 */
	public static function priciestFill( array $entries, ?int $sizeMax, int $sizeMin ): ?array {
		if ( null === $sizeMax ) {
			return null;
		}

		$fill = self::fill( $entries, $sizeMax, false );

		if ( null === $fill || array_sum( $fill['units'] ) < $sizeMin ) {
			return null;
		}

		return $fill;
	}

	public static function isFillable( array $entries, int $sizeMin ): bool {
		return null !== self::cheapestFill( $entries, $sizeMin );
	}

	/**
	 * Box price for a fill: discounted units, plus base fee, minus a fixed discount, never below zero.
	 *
	 * @param array<int, int> $units         Item ID => units.
	 * @param array           $entries       Item ID => array{ price: float }.
	 * @param string          $discountType  none, percent or fixed.
	 * @param float           $discountValue Percentage or amount.
	 * @param float           $baseFee       Box fee.
	 */
	public static function boxTotal( array $units, array $entries, string $discountType, float $discountValue, float $baseFee ): float {
		$total = 0.0;

		foreach ( $units as $id => $qty ) {
			$total += self::unitPrice( (float) $entries[ $id ]['price'], $discountType, $discountValue ) * $qty;
		}

		if ( BoxProduct::DISCOUNT_FIXED === $discountType ) {
			$total = max( 0.0, $total - $discountValue );
		}

		return $total + max( 0.0, $baseFee );
	}

	private static function fill( array $entries, int $target, bool $cheapest ): ?array {
		$units = array();
		$count = 0;
		$total = 0.0;

		foreach ( $entries as $id => $entry ) {
			$min = (int) $entry['min'];

			if ( $min <= 0 ) {
				continue;
			}

			if ( null !== $entry['available'] && $entry['available'] < $min ) {
				return null;
			}

			$units[ $id ] = $min;
			$count       += $min;
			$total       += $min * (float) $entry['price'];
		}

		$remaining = $target - $count;

		uasort(
			$entries,
			static function ( $a, $b ) use ( $cheapest ) {
				return $cheapest ? (float) $a['price'] <=> (float) $b['price'] : (float) $b['price'] <=> (float) $a['price'];
			}
		);

		foreach ( $entries as $id => $entry ) {
			if ( $remaining <= 0 ) {
				break;
			}

			$has = isset( $units[ $id ] ) ? $units[ $id ] : 0;
			$cap = PHP_INT_MAX;

			if ( null !== $entry['max'] ) {
				$cap = min( $cap, (int) $entry['max'] );
			}

			if ( null !== $entry['available'] ) {
				$cap = min( $cap, (int) $entry['available'] );
			}

			$take = min( $remaining, max( 0, $cap - $has ) );

			if ( $take > 0 ) {
				$units[ $id ] = $has + $take;
				$count       += $take;
				$total       += $take * (float) $entry['price'];
				$remaining   -= $take;
			}
		}

		if ( $cheapest && $remaining > 0 ) {
			return null;
		}

		return array(
			'total' => $total,
			'units' => $units,
		);
	}
}
