<?php
namespace U2Code\BuildABox\Product;

defined( 'ABSPATH' ) || exit;

use WC_Product_Data_Store_CPT;

/**
 * Stores box props as _u2code_bab_<prop> post meta.
 */
class BoxDataStore extends WC_Product_Data_Store_CPT {

	const META_PREFIX = '_u2code_bab_';

	public function __construct() {
		foreach ( BoxProduct::boxProps() as $prop ) {
			$this->internal_meta_keys[] = self::META_PREFIX . $prop;
		}
	}

	/**
	 * Read box props after the standard product data.
	 *
	 * @param BoxProduct $product Product.
	 */
	protected function read_product_data( &$product ) {
		parent::read_product_data( $product );

		$id    = $product->get_id();
		$props = array();

		foreach ( BoxProduct::boxProps() as $prop ) {
			if ( metadata_exists( 'post', $id, self::META_PREFIX . $prop ) ) {
				$props[ $prop ] = get_post_meta( $id, self::META_PREFIX . $prop, true );
			}
		}

		$product->set_props( $props );
	}

	/**
	 * Write changed box props after the standard product meta.
	 *
	 * @param BoxProduct $product Product.
	 * @param bool       $force   Write every prop.
	 */
	protected function update_post_meta( &$product, $force = false ) {
		parent::update_post_meta( $product, $force );

		$changes = $product->get_changes();

		foreach ( BoxProduct::boxProps() as $prop ) {
			if ( ! $force && ! array_key_exists( $prop, $changes ) ) {
				continue;
			}

			$value = $product->{"get_$prop"}( 'edit' );

			if ( is_bool( $value ) ) {
				$value = wc_bool_to_string( $value );
			}

			update_post_meta( $product->get_id(), self::META_PREFIX . $prop, $value );
		}
	}
}
