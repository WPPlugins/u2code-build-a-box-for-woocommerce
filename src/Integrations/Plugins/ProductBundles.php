<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;

/**
 * WooCommerce Product Bundles: both plugins can run on one store. Nothing to switch.
 */
class ProductBundles extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'product-bundles';
	}

	public function getTitle(): string {
		return 'WooCommerce Product Bundles';
	}

	public function getDescription(): string {
		return __( 'Can run alongside: bundles and boxes are separate product types with their own cart data.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'woocommerce-product-bundles' );
	}

	protected function isPluginLoaded(): bool {
		return class_exists( 'WC_Bundles' );
	}

	public function getGroup(): string {
		return 'coexistence';
	}

	public function getIcon(): string {
		return 'woocommerce-develop.jpeg';
	}

	public function isSwitchable(): bool {
		return false;
	}

	public function run(): void {
	}
}
