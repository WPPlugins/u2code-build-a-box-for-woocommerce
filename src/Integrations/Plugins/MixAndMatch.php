<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;

/**
 * WooCommerce Mix and Match Products: both plugins can run on one store. Nothing to switch: their product type,
 * names and cart data are separate from ours.
 */
class MixAndMatch extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'mix-and-match';
	}

	public function getTitle(): string {
		return 'WooCommerce Mix and Match Products';
	}

	public function getDescription(): string {
		return __( 'Can run alongside: its containers and these boxes are separate product types with their own cart data, so existing products keep working.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'woocommerce-mix-and-match-products' );
	}

	protected function isPluginLoaded(): bool {
		return function_exists( 'wc_mnm_is_product_container_type' );
	}

	public function getGroup(): string {
		return 'coexistence';
	}

	public function getIcon(): string {
		return 'mix-match-icon.png';
	}

	public function isSwitchable(): bool {
		return false;
	}

	public function run(): void {
	}
}
