<?php
namespace U2Code\BuildABox\Admin;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Frontend\LayoutSettings;
use U2Code\BuildABox\Order\OrderItems;
use U2Code\BuildABox\Product\BoxProduct;
use U2Code\BuildABox\Settings\Settings;
use U2Code\BuildABox\Settings\SettingsHeader;
use U2Code\BuildABox\Settings\SuitePlugins;

/**
 * Getting started: the steps to a working box, each ticked off from the store's own data, a few pointers and the
 * other U2Code plugins. Registered under the options.php parent: routable, in no menu, nothing hidden with CSS.
 */
class GettingStarted {

	const SLUG        = 'u2code-bab-getting-started';
	const HOOK_SUFFIX = 'admin_page_u2code-bab-getting-started';
	const DONE_ACTION = 'u2code_bab_getting_started_done';
	const SKIP_ACTION = 'u2code_bab_getting_started_skip';
	const REVIEW_URL  = 'https://wordpress.org/support/plugin/u2code-build-a-box-for-woocommerce/reviews/#new-post';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'registerPage' ) );
		add_action( 'admin_post_' . self::DONE_ACTION, array( $this, 'markDone' ) );
		add_action( 'admin_post_' . self::SKIP_ACTION, array( $this, 'skip' ) );

		// A guided screen: other plugins' notices would land in its header.
		add_action(
			'in_admin_header',
			static function () {
				if ( self::isCurrentPage() ) {
					remove_all_actions( 'admin_notices' );
					remove_all_actions( 'all_admin_notices' );
				}
			},
			1
		);
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function isCurrentPage(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which screen this is; nothing is changed.
		return is_admin() && isset( $_GET['page'] ) && self::SLUG === sanitize_key( wp_unslash( $_GET['page'] ) );
	}

	public function registerPage(): void {
		add_submenu_page(
			'options.php',
			__( 'Build a Box: Getting started', 'u2code-build-a-box-for-woocommerce' ),
			__( 'Getting started', 'u2code-build-a-box-for-woocommerce' ),
			'manage_woocommerce',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		update_option( Options::SHOW_ACTIVATION_NOTICE, 'no', false );

		$data = self::data();

		// Every step done: the setup links elsewhere go away.
		if ( ! array_filter(
			$data['steps'],
			static function ( $step ) {
				return ! $step['done'];
			}
		) ) {
			update_option( Options::GETTING_STARTED_DONE, 'yes', false );
			$data['marked'] = true;
		}

		ServiceContainer::instance()->get( FileManager::class )->includeTemplate( 'admin/getting-started', $data );
	}

	/**
	 * Everything the page shows.
	 */
	public static function data(): array {
		$latest    = self::latestBox( array( 'publish', 'private', 'draft', 'pending', 'future' ) );
		$published = self::latestBox( array( 'publish' ) );
		$layout    = (bool) array_filter(
			LayoutSettings::optionNames(),
			static function ( $name ) {
				return false !== get_option( $name, false );
			}
		);

		$steps = array(
			array(
				'id'     => 'box',
				'title'  => __( 'Create a box', 'u2code-build-a-box-for-woocommerce' ),
				'text'   => __( 'Add a product of the Box type, pick the items shoppers choose from, and set how many go in the box and how it is priced.', 'u2code-build-a-box-for-woocommerce' ),
				'button' => $latest ? __( 'Edit your box', 'u2code-build-a-box-for-woocommerce' ) : __( 'Create a box', 'u2code-build-a-box-for-woocommerce' ),
				'url'    => $latest ? (string) get_edit_post_link( $latest->get_id(), 'raw' ) : admin_url( 'post-new.php?post_type=product&u2code_bab_type=1' ),
				'done'   => null !== $latest,
			),
			array(
				'id'     => 'layout',
				'title'  => __( 'Choose how the builder looks', 'u2code-build-a-box-for-woocommerce' ),
				'text'   => __( 'Grid or list, columns, the item controls, colours and texts, in a live preview of a product page. It applies to every box.', 'u2code-build-a-box-for-woocommerce' ),
				'button' => __( 'Open the layout', 'u2code-build-a-box-for-woocommerce' ),
				'url'    => Settings::url(),
				'done'   => $layout,
			),
			array(
				'id'       => 'store',
				'title'    => __( 'See it in your store', 'u2code-build-a-box-for-woocommerce' ),
				'text'     => __( 'The builder shows on the box\'s product page: shoppers fill the box, follow the count and the total, and add it to the cart in one go.', 'u2code-build-a-box-for-woocommerce' ),
				'button'   => __( 'View your box', 'u2code-build-a-box-for-woocommerce' ),
				'url'      => $published ? (string) get_permalink( $published->get_id() ) : '',
				'done'     => null !== $published,
				'disabled' => $published ? '' : __( 'Available once a box is published.', 'u2code-build-a-box-for-woocommerce' ),
			),
			array(
				'id'       => 'order',
				'title'    => __( 'Place a test order', 'u2code-build-a-box-for-woocommerce' ),
				'text'     => __( 'Fill a box and check out, to see the box and its items in the order, the e-mails and the stock.', 'u2code-build-a-box-for-woocommerce' ),
				'button'   => __( 'Visit the shop', 'u2code-build-a-box-for-woocommerce' ),
				'url'      => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
				'done'     => self::hasBoxOrder(),
				'optional' => true,
			),
		);

		/**
		 * The Getting started steps: each id, title, text, button, url, done, and optionally optional and disabled.
		 *
		 * @param array[] $steps Steps.
		 */
		$steps = self::withSkips( (array) apply_filters( 'u2code_bab/getting_started/steps', $steps ) );

		return array(
			'steps'   => $steps,
			'marked'  => 'yes' === get_option( Options::GETTING_STARTED_DONE ),
			'setup'   => array(
				'done_url' => wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DONE_ACTION ), self::DONE_ACTION ),
				'undo_url' => wp_nonce_url( admin_url( 'admin-post.php?action=' . self::DONE_ACTION . '&undo=1' ), self::DONE_ACTION ),
			),
			'tips'    => self::tips(),
			'plugins' => self::plugins(),
			'links'   => array(
				'settings'     => Settings::url(),
				'integrations' => Settings::url( 'integrations' ),
				'contact'      => SettingsHeader::CONTACT_URL,
				'review'       => 'premium' === apply_filters( 'u2code_bab/edition', 'free' ) ? '' : self::REVIEW_URL,
			),
		);
	}

	/**
	 * Mark the setup as done (the setup links go away), or bring the steps back (undo=1).
	 */
	public function markDone(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'u2code-build-a-box-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::DONE_ACTION );

		$undo = ! empty( $_GET['undo'] );

		update_option( Options::GETTING_STARTED_DONE, $undo ? 'no' : 'yes', false );
		update_option( Options::SHOW_ACTIVATION_NOTICE, 'no', false );

		wp_safe_redirect( $undo ? self::url() : Settings::url() );
		exit;
	}

	/**
	 * Skip an optional step, or take the skip back (undo=1).
	 */
	public function skip(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'u2code-build-a-box-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';

		check_admin_referer( self::SKIP_ACTION . '_' . $step );

		$skipped = self::skipped();

		if ( ! empty( $_GET['undo'] ) ) {
			$skipped = array_values( array_diff( $skipped, array( $step ) ) );
		} elseif ( '' !== $step && ! in_array( $step, $skipped, true ) ) {
			$skipped[] = $step;
		}

		if ( $skipped ) {
			update_option( Options::GETTING_STARTED_SKIPPED, $skipped, false );
		} else {
			delete_option( Options::GETTING_STARTED_SKIPPED );
		}

		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Ids of the optional steps the store skipped.
	 *
	 * @return string[]
	 */
	private static function skipped(): array {
		return array_values( array_filter( array_map( 'sanitize_key', (array) get_option( Options::GETTING_STARTED_SKIPPED, array() ) ) ) );
	}

	/**
	 * A skipped optional step counts as done; optional steps carry their skip and undo links.
	 *
	 * @param array[] $steps Steps.
	 */
	private static function withSkips( array $steps ): array {
		$skipped = self::skipped();

		foreach ( $steps as &$step ) {
			$step = array_merge(
				array(
					'id'       => '',
					'button'   => '',
					'url'      => '',
					'done'     => false,
					'optional' => false,
					'disabled' => '',
					'skipped'  => false,
				),
				(array) $step
			);

			if ( ! $step['optional'] || '' === $step['id'] ) {
				continue;
			}

			$base             = admin_url( 'admin-post.php?action=' . self::SKIP_ACTION . '&step=' . rawurlencode( $step['id'] ) );
			$step['skipped']  = in_array( $step['id'], $skipped, true ) && ! $step['done'];
			$step['done']     = $step['done'] || $step['skipped'];
			$step['skip_url'] = wp_nonce_url( $base, self::SKIP_ACTION . '_' . $step['id'] );
			$step['undo_url'] = wp_nonce_url( $base . '&undo=1', self::SKIP_ACTION . '_' . $step['id'] );
		}

		return $steps;
	}

	/**
	 * The most recently changed box with one of the given statuses.
	 *
	 * @param string[] $statuses Post statuses.
	 */
	private static function latestBox( array $statuses ): ?BoxProduct {
		$ids = wc_get_products(
			array(
				'type'    => BoxProduct::TYPE,
				'status'  => $statuses,
				'limit'   => 1,
				'orderby' => 'modified',
				'order'   => 'DESC',
				'return'  => 'ids',
			)
		);

		$box = $ids ? wc_get_product( (int) $ids[0] ) : null;

		return $box instanceof BoxProduct ? $box : null;
	}

	/**
	 * Whether any order holds a box: one indexed lookup in the order item meta.
	 */
	private static function hasBoxOrder(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one indexed lookup, only when this page opens.
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = %s LIMIT 1", OrderItems::BOX_KEY ) );
	}

	/**
	 * Pointers for the side card: title, text (HTML: code only), url (on this site).
	 *
	 * @return array[]
	 */
	private static function tips(): array {
		return array(
			array(
				'title' => __( 'Put a box on any page', 'u2code-build-a-box-for-woocommerce' ),
				/* translators: %s: shortcode */
				'text'  => sprintf( esc_html__( 'The shortcode %s shows a box builder in a post or a page.', 'u2code-build-a-box-for-woocommerce' ), '<code>[u2code_bab_box id="123"]</code>' ),
				'url'   => Settings::url( 'advanced' ),
			),
			array(
				'title' => __( 'Change a box from the cart', 'u2code-build-a-box-for-woocommerce' ),
				'text'  => __( 'Shoppers open a box from the cart, change its items and put it back in place of the old one.', 'u2code-build-a-box-for-woocommerce' ),
				'url'   => Settings::url( 'advanced' ),
			),
			array(
				'title' => __( 'Gift notes', 'u2code-build-a-box-for-woocommerce' ),
				'text'  => __( 'Turn on Gift note on a box\'s Box rules tab: the note goes with the order, to the e-mails and to the packing slip.', 'u2code-build-a-box-for-woocommerce' ),
				'url'   => admin_url( 'edit.php?post_type=product&product_type=' . BoxProduct::TYPE ),
			),
			array(
				'title' => __( 'Boxes in the cart and orders', 'u2code-build-a-box-for-woocommerce' ),
				'text'  => __( 'How items show under their box, what a priced-in item says, and how boxes count in the cart.', 'u2code-build-a-box-for-woocommerce' ),
				'url'   => Settings::url(),
			),
		);
	}

	/**
	 * The other U2Code plugins, with where each stands on this site.
	 *
	 * @return array[]
	 */
	private static function plugins(): array {
		$files   = ServiceContainer::instance()->get( FileManager::class );
		$plugins = array();

		foreach ( SuitePlugins::all() as $slug => $plugin ) {
			$state     = SuitePlugins::state( $plugin );
			$plugins[] = array(
				'slug'         => (string) $slug,
				'name'         => $plugin['name'],
				'text'         => $plugin['text'],
				'icon'         => $files->assetUrl( 'admin/integrations/' . sanitize_file_name( $plugin['icon'] ) ),
				'status'       => $state['status'],
				'file'         => $state['file'],
				'page_url'     => SuitePlugins::pageUrl( (string) $slug ),
				'details_url'  => SuitePlugins::detailsUrl( (string) $slug ),
				'activate_url' => $state['file'] ? SuitePlugins::activateUrl( $state['file'] ) : '',
				'settings_url' => 'active' === $state['status'] && $plugin['settings'] ? admin_url( $plugin['settings'] ) : '',
			);
		}

		// Active plugins last: the ones still to try come first.
		usort(
			$plugins,
			static function ( $a, $b ) {
				return ( 'active' === $a['status'] ) <=> ( 'active' === $b['status'] );
			}
		);

		return $plugins;
	}
}
