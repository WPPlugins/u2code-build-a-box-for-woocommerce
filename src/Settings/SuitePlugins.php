<?php
namespace U2Code\BuildABox\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The other U2Code plugins, shown on the Integrations screen. Install and activation go through WordPress's own
 * screens (the plugin details window and the Plugins screen); nothing here downloads or installs anything.
 */
final class SuitePlugins {

	/**
	 * Plugins, keyed by wordpress.org slug.
	 *
	 * @return array<string, array{name: string, text: string, icon: string, folders: string[], names: string[], settings: string}>
	 */
	public static function all(): array {
		$plugins = array(
			'tier-pricing-table'                           => array(
				'name'     => 'Tiered Pricing Table',
				'text'     => __( 'Quantity discounts and tier prices. Tiers on a fixed-price box count boxes; items inside keep the box price.', 'u2code-build-a-box-for-woocommerce' ),
				'icon'     => 'tiered-pricing-icon.png',
				'folders'  => array( 'tier-pricing-table', 'tiered-pricing-table', 'tier-pricing-table-premium' ),
				'names'    => array( 'Tiered Pricing Table for WooCommerce', 'Tiered Pricing Table for WooCommerce (Premium)' ),
				'settings' => 'admin.php?page=wc-settings&tab=tiered_pricing_table_settings',
			),
			'u2code-product-addons-for-woocommerce'        => array(
				'name'     => 'U2Code Product Addons',
				'text'     => __( 'Paid options such as gift wrap or a printed card, priced on the box with live totals.', 'u2code-build-a-box-for-woocommerce' ),
				'icon'     => 'u2code-product-addons-icon.svg',
				'folders'  => array( 'u2code-product-addons-for-woocommerce', 'u2code-product-addons-for-woocommerce-premium', 'simple-product-addons', 'bespoke-product-options' ),
				'names'    => array( 'U2Code Product Addons for WooCommerce', 'U2Code Product Addons', 'Bespoke Product Options' ),
				'settings' => '',
			),
			'u2code-product-multicurrency-for-woocommerce' => array(
				'name'     => 'U2Code Multicurrency',
				'text'     => __( 'Sell in several currencies. Box and item prices follow the exchange rate, and the order is placed in the shopper\'s currency.', 'u2code-build-a-box-for-woocommerce' ),
				'icon'     => 'u2code-multicurrency-icon.png',
				'folders'  => array( 'u2code-product-multicurrency-for-woocommerce', 'u2code-multicurrency-for-woocommerce', 'u2code-product-multicurrency-for-woocommerce-premium' ),
				'names'    => array( 'U2Code Product Multicurrency for WooCommerce', 'U2Code Multicurrency for WooCommerce', 'U2Code Multicurrency' ),
				'settings' => 'admin.php?page=wc-settings&tab=u2code-multicurrency',
			),
			'paperwork-for-woocommerce'                    => array(
				'name'     => 'Paperwork',
				'text'     => __( 'Invoices, credit notes and packing slips with gap-free numbering and a visual template designer.', 'u2code-build-a-box-for-woocommerce' ),
				'icon'     => 'paperwork-icon.svg',
				'folders'  => array( 'paperwork-for-woocommerce', 'paperwork-for-woocommerce-premium', 'paperwork-invoices-documents' ),
				'names'    => array( 'Paperwork', 'Paperwork for WooCommerce' ),
				'settings' => 'admin.php?page=wc-settings&tab=paperwork',
			),
			'bulk-price-editor-for-woocommerce'            => array(
				'name'     => 'Bulk Price Editor',
				'text'     => __( 'Change many prices at once by percentage, amount or formula, and preview before applying.', 'u2code-build-a-box-for-woocommerce' ),
				'icon'     => 'bulk-price-editor-icon.svg',
				'folders'  => array( 'bulk-price-editor-for-woocommerce', 'bulk-price-editor-for-woocommerce-premium' ),
				'names'    => array( 'Bulk Price Editor for WooCommerce', 'Bulk Price Editor' ),
				'settings' => 'admin.php?page=bulk-price-editor',
			),
		);

		// This plugin is never listed.
		unset( $plugins['u2code-build-a-box-for-woocommerce'] );

		return $plugins;
	}

	/**
	 * Where a plugin stands on this site.
	 *
	 * @param array $plugin Entry from all().
	 *
	 * @return array{status: string, file: string} status: active, inactive or not-installed; file: the installed plugin file
	 */
	public static function state( array $plugin ): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$found = '';

		foreach ( get_plugins() as $file => $data ) {
			$folder = strtok( (string) $file, '/' );

			if ( in_array( $folder, $plugin['folders'], true ) || in_array( isset( $data['Name'] ) ? (string) $data['Name'] : '', $plugin['names'], true ) ) {
				$found = (string) $file;

				if ( is_plugin_active( $found ) ) {
					return array(
						'status' => 'active',
						'file'   => $found,
					);
				}
			}
		}

		return array(
			'status' => $found ? 'inactive' : 'not-installed',
			'file'   => $found,
		);
	}

	/**
	 * WordPress's plugin details window for a wordpress.org plugin, where it can be installed.
	 */
	public static function detailsUrl( string $slug ): string {
		return self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=600&height=550' );
	}

	/**
	 * WordPress's own activation link for an installed plugin.
	 */
	public static function activateUrl( string $file ): string {
		return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
	}

	public static function pageUrl( string $slug ): string {
		return 'https://wordpress.org/plugins/' . rawurlencode( $slug ) . '/';
	}
}
