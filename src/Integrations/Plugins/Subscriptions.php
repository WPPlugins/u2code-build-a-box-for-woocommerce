<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * WooCommerce Subscriptions: boxes are not offered subscription plans, so no half-working plan options appear on
 * them. Renewal orders of other products are not affected.
 */
class Subscriptions extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'subscriptions';
	}

	public function getTitle(): string {
		return 'WooCommerce Subscriptions';
	}

	public function getDescription(): string {
		return __( 'Boxes are kept out of subscription plans, so shoppers buy them once. Other products keep their plans.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'woocommerce-subscriptions' );
	}

	protected function isPluginLoaded(): bool {
		return class_exists( 'WC_Subscriptions' );
	}

	public function getGroup(): string {
		return 'compatibility';
	}

	public function getIcon(): string {
		return 'woocommerce-develop.jpeg';
	}

	public function isSwitchable(): bool {
		return false;
	}

	public function run(): void {
		add_filter( 'wcsatt_supported_product_types', array( $this, 'withoutBoxes' ), 20 );
	}

	/**
	 * Product types that can carry subscription plans, without boxes.
	 *
	 * @param string[] $types Types.
	 *
	 * @return string[]
	 */
	public function withoutBoxes( $types ) {
		return array_values( array_diff( (array) $types, array( BoxProduct::TYPE ) ) );
	}
}
