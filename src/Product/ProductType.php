<?php
namespace U2Code\BuildABox\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the box product type with WooCommerce.
 */
class ProductType {

	public function __construct() {
		add_filter( 'product_type_selector', array( $this, 'addToSelector' ) );
		add_filter( 'woocommerce_product_class', array( $this, 'productClass' ), 10, 2 );
		add_filter( 'woocommerce_data_stores', array( $this, 'dataStore' ) );
	}

	/**
	 * Add Box to the product type select.
	 *
	 * @param array $types Product types.
	 *
	 * @return array
	 */
	public function addToSelector( $types ) {
		$types[ BoxProduct::TYPE ] = __( 'Box (build your own)', 'u2code-build-a-box-for-woocommerce' );

		return $types;
	}

	/**
	 * Class for the box type.
	 *
	 * @param string $className   Class WooCommerce would use.
	 * @param string $productType Product type.
	 *
	 * @return string
	 */
	public function productClass( $className, $productType ) {
		return BoxProduct::TYPE === $productType ? BoxProduct::class : $className;
	}

	/**
	 * Data store for the box type.
	 *
	 * @param array $stores Data stores.
	 *
	 * @return array
	 */
	public function dataStore( $stores ) {
		$stores[ 'product-' . BoxProduct::TYPE ] = BoxDataStore::class;

		return $stores;
	}
}
