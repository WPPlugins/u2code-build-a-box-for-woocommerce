<?php
namespace U2Code\BuildABox;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use U2Code\BuildABox\Admin\Admin;
use U2Code\BuildABox\Admin\GettingStarted;
use U2Code\BuildABox\Admin\ProductPanels;
use U2Code\BuildABox\Box\BoxSync;
use U2Code\BuildABox\Cart\BlocksAssets;
use U2Code\BuildABox\Cart\CartDisplay;
use U2Code\BuildABox\Cart\CartManager;
use U2Code\BuildABox\Cart\CartPricing;
use U2Code\BuildABox\Cart\Shipping;
use U2Code\BuildABox\Cart\StoreApi;
use U2Code\BuildABox\Frontend\AddToCartRenderer;
use U2Code\BuildABox\Frontend\Assets;
use U2Code\BuildABox\Frontend\BuilderPlacement;
use U2Code\BuildABox\Frontend\ItemsEndpoint;
use U2Code\BuildABox\Order\OrderItems;
use U2Code\BuildABox\Product\ProductType;
use U2Code\BuildABox\Core\BundledTranslations;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\Install;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Integrations\Integrations;
use U2Code\BuildABox\Modules\Modules;
use U2Code\BuildABox\Services\SystemStatus\SystemStatusReport;
use U2Code\BuildABox\Settings\Settings;

/**
 * Boots the plugin once WooCommerce is loaded.
 */
final class Plugin {

	const MIN_WC_VERSION = '9.0';

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Main plugin file.
	 *
	 * @var string
	 */
	private $file;

	private function __construct( string $file ) {
		$this->file = $file;
	}

	public static function instance( string $file = '' ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $file ? $file : U2CODE_BAB_FILE );
		}

		return self::$instance;
	}

	public function getFile(): string {
		return $this->file;
	}

	public function run(): void {
		new BundledTranslations( dirname( $this->file ) . '/languages' );

		add_action( 'init', array( $this, 'loadTextDomain' ), -999 );
		add_action( 'before_woocommerce_init', array( $this, 'declareCompatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
	}

	/**
	 * Load the translations, as load_plugin_textdomain() does: tell WordPress where the bundled files are, so it
	 * loads them when a string is first needed (since WordPress 6.7), or load them now (before 6.7). A language pack
	 * from WordPress.org comes first either way; see BundledTranslations.
	 */
	public function loadTextDomain(): void {
		global $wp_textdomain_registry, $l10n, $wp_version;

		$domain = 'u2code-build-a-box-for-woocommerce';
		$path   = dirname( $this->file ) . '/languages';

		if ( $wp_textdomain_registry instanceof \WP_Textdomain_Registry ) {
			$wp_textdomain_registry->set_custom_path( $domain, $path );
		}

		if ( version_compare( (string) $wp_version, '6.7', '<' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, as load_plugin_textdomain() applies it.
			$locale = apply_filters( 'plugin_locale', determine_locale(), $domain );
			$mofile = $domain . '-' . $locale . '.mo';

			if ( ! load_textdomain( $domain, WP_LANG_DIR . '/plugins/' . $mofile, $locale ) ) {
				load_textdomain( $domain, $path . '/' . $mofile, $locale );
			}

			return;
		}

		// A string asked for before this point left an empty entry: let WordPress try again.
		if ( isset( $l10n[ $domain ] ) && $l10n[ $domain ] instanceof \NOOP_Translations ) {
			unset( $l10n[ $domain ] );
		}
	}

	/**
	 * HPOS and the Cart and Checkout blocks. The product block editor was removed in WooCommerce 11.0,
	 * so there is nothing to declare for it.
	 */
	public function declareCompatibility(): void {
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', $this->file, true );
			FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $this->file, true );
		}
	}

	public function init(): void {
		if ( ! $this->isWooCommerceReady() ) {
			add_action( 'admin_notices', array( $this, 'renderWooCommerceNotice' ) );

			return;
		}

		$container = ServiceContainer::instance();
		$container->add( FileManager::class, new FileManager( $this->file ) );

		Install::maybeUpgrade();

		$container->add( ProductType::class, new ProductType() );
		$container->add( BoxSync::class, new BoxSync() );
		$container->add( CartManager::class, new CartManager() );
		$container->add( CartPricing::class, new CartPricing() );
		$container->add( CartDisplay::class, new CartDisplay() );
		$container->add( Shipping::class, new Shipping() );
		$container->add( StoreApi::class, new StoreApi() );
		$container->add( BlocksAssets::class, new BlocksAssets() );
		$container->add( OrderItems::class, new OrderItems() );
		$container->add( Assets::class, new Assets() );
		$container->add( AddToCartRenderer::class, new AddToCartRenderer() );
		$container->add( BuilderPlacement::class, new BuilderPlacement() );
		$container->add( ItemsEndpoint::class, new ItemsEndpoint() );
		$container->add( Settings::class, new Settings() );
		$container->add( Modules::class, new Modules() );
		$container->add( Integrations::class, new Integrations() );
		$container->add( SystemStatusReport::class, new SystemStatusReport() );

		if ( is_admin() ) {
			$container->add( Admin::class, new Admin() );
			$container->add( GettingStarted::class, new GettingStarted() );
			$container->add( ProductPanels::class, new ProductPanels() );
		}

		$container->get( Modules::class )->boot();
		$container->get( Integrations::class )->boot();

		/**
		 * Fires after the plugin has booted its services.
		 */
		do_action( 'u2code_bab/loaded' );
	}

	private function isWooCommerceReady(): bool {
		return defined( 'WC_VERSION' ) && version_compare( WC_VERSION, self::MIN_WC_VERSION, '>=' );
	}

	public function renderWooCommerceNotice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: minimum WooCommerce version */
					__( 'U2Code Build a Box needs WooCommerce %s or newer.', 'u2code-build-a-box-for-woocommerce' ),
					self::MIN_WC_VERSION
				)
			)
		);
	}
}
