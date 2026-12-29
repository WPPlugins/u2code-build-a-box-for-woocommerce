<?php
namespace U2Code\BuildABox\Product;

defined( 'ABSPATH' ) || exit;

use WC_Product;

/**
 * Turns a box's settings into the pool of items a shopper may choose: simple products and fully defined variations,
 * each with its per-item limits.
 */
class ContentsResolver {

	/**
	 * Per-request cache: box ID => pool.
	 *
	 * @var array<int, array>
	 */
	private static $cache = array();

	/**
	 * Pool of a box: item ID => array{ product: WC_Product, min: int, max: int|null }.
	 *
	 * @param BoxProduct $box Box.
	 *
	 * @return array<int, array{product: WC_Product, min: int, max: int|null}>
	 */
	public function pool( BoxProduct $box ): array {
		$key = $box->get_id() . ':' . md5( wp_json_encode( array( $box->get_items( 'edit' ), $box->get_terms( 'edit' ), $box->get_left_out( 'edit' ), $box->get_source( 'edit' ), $box->get_term_item_max( 'edit' ), $box->get_sort( 'edit' ) ) ) );

		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}

		$pool = BoxProduct::SOURCE_TERMS === $box->get_source() ? $this->fromTerms( $box ) : $this->fromItems( $box );
		$pool = $this->sort( $pool, $box->get_sort() );

		/**
		 * The items a shopper may put in a box.
		 *
		 * @param array      $pool Item ID => array{ product, min, max }.
		 * @param BoxProduct $box  Box.
		 */
		$pool = (array) apply_filters( 'u2code_bab/box/pool', $pool, $box );

		self::$cache[ $key ] = $pool;

		return $pool;
	}

	public static function flush(): void {
		self::$cache = array();
	}

	private function fromItems( BoxProduct $box ): array {
		$pool    = array();
		$leftOut = $box->get_left_out();

		foreach ( $box->get_items() as $item ) {
			$product = wc_get_product( (int) $item['id'] );

			if ( ! $product ) {
				continue;
			}

			$min = (int) $item['min'];
			$max = '' === $item['max'] ? null : (int) $item['max'];

			foreach ( $this->expand( $product, ! empty( $item['all_variations'] ) ) as $child ) {
				if ( ! in_array( $child->get_id(), $leftOut, true ) ) {
					$pool[ $child->get_id() ] = array(
						'product' => $child,
						'min'     => $min,
						'max'     => $max,
					);
				}
			}
		}

		return $pool;
	}

	private function fromTerms( BoxProduct $box ): array {
		$slugs = array(
			'product_cat' => array(),
			'product_tag' => array(),
		);

		foreach ( $box->get_terms() as $term ) {
			$object = get_term( (int) $term['term_id'], $term['taxonomy'] );

			if ( $object && ! is_wp_error( $object ) ) {
				$slugs[ $term['taxonomy'] ][] = $object->slug;
			}
		}

		$ids = array();

		foreach ( array(
			'product_cat' => 'category',
			'product_tag' => 'tag',
		) as $taxonomy => $arg ) {
			if ( ! $slugs[ $taxonomy ] ) {
				continue;
			}

			$ids = array_merge(
				$ids,
				wc_get_products(
					array(
						'status' => 'publish',
						'limit'  => -1,
						'return' => 'ids',
						'type'   => array( 'simple', 'variable' ),
						$arg     => $slugs[ $taxonomy ],
					)
				)
			);
		}

		$max     = $box->get_term_item_max();
		$max     = '' === $max ? null : (int) $max;
		$leftOut = $box->get_left_out();
		$pool    = array();

		foreach ( array_unique( array_map( 'intval', $ids ) ) as $id ) {
			if ( in_array( $id, $leftOut, true ) ) {
				continue;
			}

			$product = wc_get_product( $id );

			if ( ! $product ) {
				continue;
			}

			foreach ( $this->expand( $product, true ) as $child ) {
				if ( ! in_array( $child->get_id(), $leftOut, true ) ) {
					$pool[ $child->get_id() ] = array(
						'product' => $child,
						'min'     => 0,
						'max'     => $max,
					);
				}
			}
		}

		return $pool;
	}

	/**
	 * Products that can sit in a box: simple products and variations whose attributes are all set.
	 *
	 * @param WC_Product $product       Picked product.
	 * @param bool       $allVariations Expand a variable product into its variations.
	 *
	 * @return WC_Product[]
	 */
	public function expand( WC_Product $product, bool $allVariations ): array {
		if ( $product->is_type( 'variable' ) ) {
			if ( ! $allVariations || 'publish' !== $product->get_status() ) {
				return array();
			}

			$children = array();

			foreach ( $product->get_children() as $childId ) {
				$variation = wc_get_product( $childId );

				if ( $variation && self::isEligible( $variation ) ) {
					$children[] = $variation;
				}
			}

			return $children;
		}

		return self::isEligible( $product ) ? array( $product ) : array();
	}

	public static function isEligible( WC_Product $product ): bool {
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );

			if ( ! $parent || 'publish' !== $parent->get_status() || 'publish' !== $product->get_status() ) {
				return false;
			}

			foreach ( $product->get_variation_attributes() as $value ) {
				if ( '' === $value ) {
					return false;
				}
			}

			return true;
		}

		return $product->is_type( 'simple' ) && 'publish' === $product->get_status();
	}

	private function sort( array $pool, string $sort ): array {
		if ( 'manual' === $sort ) {
			return $pool;
		}

		uasort(
			$pool,
			static function ( $a, $b ) use ( $sort ) {
				switch ( $sort ) {
					case 'price':
						return (float) $a['product']->get_price() <=> (float) $b['product']->get_price();
					case 'menu_order':
						return $a['product']->get_menu_order() <=> $b['product']->get_menu_order();
					default:
						return strnatcasecmp( $a['product']->get_name(), $b['product']->get_name() );
				}
			}
		);

		return $pool;
	}
}
