<?php
namespace U2Code\BuildABox\Admin;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Settings\Settings;

/**
 * Admin assets (only on the plugin's own screens), plugin row links and the one activation notice.
 */
class Admin {

	const STYLE_HANDLE = 'u2code-bab-admin';

	const SETTINGS_HANDLE = 'u2code-bab-settings';
	const SLIDER_HANDLE   = 'u2code-bab-slider';

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueAssets' ) );
		add_action( 'admin_notices', array( $this, 'renderActivationNotice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( U2CODE_BAB_FILE ), array( $this, 'actionLinks' ) );

		if ( function_exists( 'u2code_bab_fs' ) && u2code_bab_fs() ) {
			u2code_bab_fs()->add_filter( 'show_admin_notice', array( self::class, 'limitFreemiusNotice' ), 10, 2 );
		}
	}

	/**
	 * Freemius notices (the opt-in reminder, the trial offer) show only on the Plugins screen and on this plugin's own
	 * screens, never across the rest of the dashboard.
	 *
	 * @param bool  $show    Whether Freemius would show the notice.
	 * @param array $message The notice.
	 */
	public static function limitFreemiusNotice( $show, $message ): bool {
		unset( $message );

		if ( true !== $show || ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		if ( in_array( $screen->id, array( 'plugins', GettingStarted::HOOK_SUFFIX ), true ) ) {
			return true;
		}

		return 'woocommerce_page_wc-settings' === $screen->id && Settings::isSettingsScreen();
	}

	/**
	 * Whether the current admin screen belongs to the plugin.
	 *
	 * @param string $hookSuffix Admin page hook suffix.
	 */
	public static function isPluginScreen( string $hookSuffix = '' ): bool {
		if ( GettingStarted::HOOK_SUFFIX === $hookSuffix ) {
			return true;
		}

		if ( 'woocommerce_page_wc-settings' === $hookSuffix ) {
			return Settings::isSettingsScreen();
		}

		if ( in_array( $hookSuffix, array( 'post.php', 'post-new.php' ), true ) && function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();

			return $screen && 'product' === $screen->post_type;
		}

		return false;
	}

	/**
	 * Enqueue admin styles on the plugin's screens only.
	 *
	 * @param string $hookSuffix Admin page hook suffix.
	 */
	public function enqueueAssets( $hookSuffix ): void {
		if ( ! self::isPluginScreen( (string) $hookSuffix ) ) {
			return;
		}

		$files = ServiceContainer::instance()->get( FileManager::class );

		wp_enqueue_style( self::STYLE_HANDLE, $files->assetUrl( 'admin/admin.css' ), array(), U2CODE_BAB_VERSION );

		if ( Settings::isSettingsScreen() ) {
			$this->enqueueSettingsAssets( $files );
		}

		// Getting started: its own layout, and WordPress's plugin details window for the Install buttons.
		if ( GettingStarted::HOOK_SUFFIX === $hookSuffix ) {
			wp_enqueue_style( 'u2code-bab-getting-started', $files->assetUrl( 'admin/getting-started.css' ), array( self::STYLE_HANDLE ), U2CODE_BAB_VERSION );
			wp_enqueue_script( self::SLIDER_HANDLE, $files->assetUrl( 'admin/slider.js' ), array(), U2CODE_BAB_VERSION, true );
			add_thickbox();
		}
	}

	/**
	 * The settings tab: cards, switches, module counts, utility tabs, the U2Code plugins slider, and WordPress's
	 * plugin details window for the Install buttons.
	 *
	 * @param FileManager $files Files.
	 */
	private function enqueueSettingsAssets( FileManager $files ): void {
		wp_enqueue_style( self::SETTINGS_HANDLE, $files->assetUrl( 'admin/settings.css' ), array( self::STYLE_HANDLE ), U2CODE_BAB_VERSION );
		wp_enqueue_script( self::SETTINGS_HANDLE, $files->assetUrl( 'admin/settings.js' ), array( 'jquery' ), U2CODE_BAB_VERSION, true );
		wp_enqueue_script( self::SLIDER_HANDLE, $files->assetUrl( 'admin/slider.js' ), array(), U2CODE_BAB_VERSION, true );
		wp_localize_script(
			self::SETTINGS_HANDLE,
			'u2codeBabSettings',
			array(
				/* translators: 1: modules that are on, 2: all modules */
				'modulesCount' => __( '%1$d of %2$d on', 'u2code-build-a-box-for-woocommerce' ),
			)
		);

		add_thickbox();
	}

	/**
	 * Settings and Getting started links on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 *
	 * @return string[]
	 */
	public function actionLinks( $links ) {
		$own = array(
			sprintf( '<a href="%s">%s</a>', esc_url( Settings::url() ), esc_html__( 'Settings', 'u2code-build-a-box-for-woocommerce' ) ),
			sprintf( '<a href="%s">%s</a>', esc_url( GettingStarted::url() ), esc_html__( 'Getting started', 'u2code-build-a-box-for-woocommerce' ) ),
		);

		return array_merge( $own, (array) $links );
	}

	/**
	 * After activation, one notice on the Plugins screen pointing to Getting started.
	 */
	public function renderActivationNotice(): void {
		if ( 'yes' !== get_option( Options::SHOW_ACTIVATION_NOTICE ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}

		// Shown once, on the Plugins screen, and closable: activating from WP-CLI or in bulk skips the Getting started redirect.
		update_option( Options::SHOW_ACTIVATION_NOTICE, 'no', false );

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'U2Code Build a Box is active.', 'u2code-build-a-box-for-woocommerce' ),
			esc_url( GettingStarted::url() ),
			esc_html__( 'Create your first box', 'u2code-build-a-box-for-woocommerce' )
		);
	}
}
