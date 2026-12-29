<?php
namespace U2Code\BuildABox\Modules\Customizer;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\BoxSync;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Product_Simple;

/**
 * A sample box for the customizer preview: built in memory, never saved, with six sample items (one running low and
 * one sold out, so those states can be previewed too).
 */
class PreviewBox {

	const BOX_ID = 2000000000;

	const ITEM_BASE = 2000000001;

	public static function make( bool $perItem ): BoxProduct {
		add_filter( 'u2code_bab/box/pool', array( self::class, 'pool' ), 10, 2 );

		$box = new BoxProduct();
		$box->set_id( self::BOX_ID );
		$box->set_props(
			array(
				'name'           => __( 'Sample box', 'u2code-build-a-box-for-woocommerce' ),
				'status'         => 'publish',
				'regular_price'  => '24.00',
				'source'         => BoxProduct::SOURCE_ITEMS,
				'size_min'       => 6,
				'size_max'       => 6,
				'pricing_mode'   => $perItem ? BoxProduct::PRICING_PER_ITEM : BoxProduct::PRICING_FIXED,
				'discount_type'  => $perItem ? BoxProduct::DISCOUNT_PERCENT : BoxProduct::DISCOUNT_NONE,
				'discount_value' => $perItem ? 10 : 0,
			)
		);

		// The price the product page shows: the box price, or "From" the cheapest fill of the sample items.
		if ( $perItem ) {
			BoxSync::compute( $box );
		} else {
			$box->set_price( '24.00' );
		}

		return $box;
	}

	/**
	 * The sample items, for the sample box only.
	 *
	 * @param array      $pool Pool.
	 * @param BoxProduct $box  Box.
	 *
	 * @return array
	 */
	public static function pool( $pool, $box ) {
		if ( ! $box instanceof BoxProduct || self::BOX_ID !== $box->get_id() ) {
			return $pool;
		}

		$samples = array(
			array( __( 'Dark chocolate', 'u2code-build-a-box-for-woocommerce' ), '2.50', null ),
			array( __( 'Sea salt caramel', 'u2code-build-a-box-for-woocommerce' ), '2.80', null ),
			array( __( 'Hazelnut praline', 'u2code-build-a-box-for-woocommerce' ), '3.00', 2 ),
			array( __( 'Raspberry truffle', 'u2code-build-a-box-for-woocommerce' ), '3.20', null ),
			array( __( 'Espresso bean', 'u2code-build-a-box-for-woocommerce' ), '2.60', null ),
			array( __( 'Orange peel', 'u2code-build-a-box-for-woocommerce' ), '2.40', 0 ),
		);
		$pool    = array();

		foreach ( $samples as $index => $sample ) {
			list( $name, $price, $stock ) = $sample;

			$item = new WC_Product_Simple();
			$item->set_id( self::ITEM_BASE + $index );
			$item->set_props(
				array(
					'name'              => $name,
					'status'            => 'publish',
					'regular_price'     => $price,
					'price'             => $price,
					'short_description' => __( 'A short description of the item, as the product shows it.', 'u2code-build-a-box-for-woocommerce' ),
					'manage_stock'      => null !== $stock,
					'stock_quantity'    => $stock,
					'stock_status'      => 0 === $stock ? 'outofstock' : 'instock',
				)
			);

			$pool[ $item->get_id() ] = array(
				'product' => $item,
				'min'     => 0,
				'max'     => null,
			);
		}

		return $pool;
	}
}
