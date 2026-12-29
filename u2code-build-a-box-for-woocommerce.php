<?php
/**
 * Plugin Name:          U2Code Build a Box for WooCommerce
 * Description:          Let shoppers build their own box from a set of products: any 6 beers, 12 cookies or a gift set, sold as one product.
 * Version:              1.0.0
 * Requires at least:    6.6
 * Requires PHP:         7.4
 * Author:               U2Code
 * Author URI:           https://u2code.com/
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          u2code-build-a-box-for-woocommerce
 * Domain Path:          /languages
 * Requires Plugins:     woocommerce
 * WC requires at least: 9.0
 * WC tested up to:      11.4
 *
 * @package U2Code\BuildABox
 */

defined( 'ABSPATH' ) || exit;

define( 'U2CODE_BAB_VERSION', '1.0.0' );
define( 'U2CODE_BAB_FILE', __FILE__ );

if ( ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	return;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/functions.php';

if ( ! function_exists( 'u2code_bab_fs' ) ) {
	/**
	 * Freemius SDK accessor. Returns null only when the SDK files are missing.
	 *
	 * @return Freemius|null
	 */
	function u2code_bab_fs() {
		global $u2code_bab_fs;

		if ( ! isset( $u2code_bab_fs ) ) {
			if ( ! is_readable( __DIR__ . '/vendor/freemius/wordpress-sdk/start.php' ) ) {
				return null;
			}

			require_once __DIR__ . '/vendor/freemius/wordpress-sdk/start.php';

			$u2code_bab_fs = fs_dynamic_init(
				array(
					'id'                  => '49656',
					'slug'                => 'u2code-build-a-box-for-woocommerce',
					'type'                => 'plugin',
					'public_key'          => 'pk_3fb0cabd37345315b7b748ea8cb6f',
					'is_premium'          => false,
					'premium_suffix'      => 'Premium',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'trial'               => array(
						'days'               => 7,
						'is_require_payment' => true,
					),
					'is_org_compliant'    => true,
					'menu'                => array(
						'slug'        => 'u2code-bab-getting-started',
						'parent'      => array( 'slug' => 'options.php' ),
						'first-path'  => 'admin.php?page=u2code-bab-getting-started',
						'account'     => false,
						'pricing'     => false,
						'contact'     => false,
						'support'     => false,
						'affiliation' => false,
						'addons'      => false,
					),
				)
			);
		}

		return $u2code_bab_fs;
	}

	u2code_bab_fs();
	do_action( 'u2code_bab_fs_loaded' );
}

if ( u2code_bab_fs() ) {
	u2code_bab_fs()->add_action( 'after_uninstall', array( \U2Code\BuildABox\Core\Uninstaller::class, 'run' ) );

	// The logo on the opt-in, licence and pricing screens; without it Freemius shows a generic plug.
	u2code_bab_fs()->add_filter(
		'plugin_icon',
		static function () {
			return __DIR__ . '/assets/admin/images/build-a-box-logo.svg';
		}
	);
}


register_activation_hook( __FILE__, array( \U2Code\BuildABox\Core\Install::class, 'activate' ) );

\U2Code\BuildABox\Plugin::instance( __FILE__ )->run();
