<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;

/**
 * U2Code Multicurrency: items and fixed box prices are converted on read, as every product is. Box-level amounts
 * the plugin adds itself (a fixed box discount, shown fees and totals) go through Multicurrency's converter.
 */
class Multicurrency extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'multicurrency';
	}

	public function getTitle(): string {
		return 'U2Code Multicurrency';
	}

	public function getDescription(): string {
		return __( 'Boxes sell in every currency: item prices, box prices, fees and fixed box discounts follow the shopper\'s currency.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'u2code-product-multicurrency-for-woocommerce', 'u2code-multicurrency-for-woocommerce', 'u2code-product-multicurrency-for-woocommerce-premium' );
	}

	protected function isPluginLoaded(): bool {
		return has_filter( 'u2code_mc/convert_price' );
	}

	public function getGroup(): string {
		return 'suite';
	}

	public function getIcon(): string {
		return 'u2code-multicurrency-icon.png';
	}

	public function run(): void {
		add_filter( 'u2code_bab/convert_amount', array( $this, 'convert' ) );
	}

	/**
	 * An amount in the store currency, in the shopper's currency.
	 *
	 * @param float $amount Amount.
	 */
	public function convert( $amount ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- U2Code Multicurrency's own filter.
		return apply_filters( 'u2code_mc/convert_price', $amount );
	}
}
