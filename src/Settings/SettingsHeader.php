<?php
namespace U2Code\BuildABox\Settings;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Admin\GettingStarted;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\ModuleCatalogue;

/**
 * Above the section links of the settings tab: the welcome card (until Getting started is done or the card is
 * dismissed) and the plugin bar (name, edition, setup, Upgrade and Contact us).
 */
class SettingsHeader {

	const DISMISS_ACTION = 'u2code_bab_dismiss_welcome';

	const CONTACT_URL = 'https://u2code.com/contact/';

	public function __construct() {
		// Before WooCommerce's section links (priority 10).
		add_action( 'woocommerce_sections_' . Settings::TAB, array( $this, 'render' ), 5 );
		add_action( 'admin_post_' . self::DISMISS_ACTION, array( $this, 'dismissWelcome' ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$files = ServiceContainer::instance()->get( FileManager::class );

		if ( self::showWelcome() ) {
			$files->includeTemplate(
				'admin/settings/welcome',
				array(
					'logo_url'            => $files->assetUrl( 'admin/images/build-a-box-logo.svg' ),
					'getting_started_url' => GettingStarted::url(),
					'new_box_url'         => admin_url( 'post-new.php?post_type=product&u2code_bab_type=1' ),
					'dismiss_url'         => wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DISMISS_ACTION ), self::DISMISS_ACTION ),
				)
			);
		}

		/**
		 * Which edition runs: free or premium.
		 *
		 * @param string $edition
		 */
		$edition = 'premium' === apply_filters( 'u2code_bab/edition', 'free' ) ? 'premium' : 'free';

		$files->includeTemplate(
			'admin/settings/header',
			array(
				'edition'     => $edition,
				'upgrade_url' => 'free' === $edition && current_user_can( 'manage_options' ) ? ModuleCatalogue::upgradeUrl() : '',
				'contact_url' => self::CONTACT_URL,
				'setup_url'   => 'yes' === get_option( Options::GETTING_STARTED_DONE ) ? '' : GettingStarted::url(),
			)
		);
	}

	public static function showWelcome(): bool {
		return 'yes' !== get_option( Options::GETTING_STARTED_DONE ) && 'yes' !== get_option( Options::WELCOME_DISMISSED );
	}

	/**
	 * Hide the welcome card for good.
	 */
	public function dismissWelcome(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'u2code-build-a-box-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::DISMISS_ACTION );

		update_option( Options::WELCOME_DISMISSED, 'yes', false );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : Settings::url() );
		exit;
	}
}
