<?php
namespace U2Code\BuildABox\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Every option the plugin stores, by name. The uninstaller deletes exactly these names and nothing by pattern.
 */
final class Options {

	const DB_VERSION              = 'u2code_bab_db_version';
	const INSTALLED_VERSION       = 'u2code_bab_installed_version';
	const ACTIVATED_AT            = 'u2code_bab_activated_at';
	const SHOW_ACTIVATION_NOTICE  = 'u2code_bab_show_activation_notice';
	const GETTING_STARTED_DONE    = 'u2code_bab_getting_started_done';
	const GETTING_STARTED_SKIPPED = 'u2code_bab_getting_started_skipped';
	const DELETE_DATA             = 'u2code_bab_delete_data_on_uninstall';
	const CHILD_PRICE_LABEL       = 'u2code_bab_child_price_label';
	const COUNT_BOXES_AS_ONE      = 'u2code_bab_count_boxes_as_one';
	const INDEX_READY             = 'u2code_bab_index_ready';
	const TIERED_PRICING_ITEMS    = 'u2code_bab_tiered_pricing_items';
	const WELCOME_DISMISSED       = 'u2code_bab_welcome_dismissed';

	/**
	 * Slugs of every module the plugin has ever shipped, free or premium, so their switches can be deleted by name.
	 */
	const MODULE_SLUGS = array(
		'customizer',
		'edit-in-cart',
		'gift-note',
		'box-only-items',
		'shortcode',
		'composition-rules',
		'box-sizes',
	);

	/**
	 * Slugs of every integration the plugin has ever shipped, so their switches can be deleted by name.
	 */
	const INTEGRATION_SLUGS = array(
		'tiered-pricing',
		'product-addons',
		'paperwork',
		'multicurrency',
		'mix-and-match',
		'product-bundles',
		'subscriptions',
		'wpml',
	);

	public static function integrationOption( string $slug ): string {
		return 'u2code_bab_integration_' . str_replace( '-', '_', $slug );
	}

	public static function moduleOption( string $slug ): string {
		return 'u2code_bab_module_' . str_replace( '-', '_', $slug );
	}

	/**
	 * All option names.
	 *
	 * @return string[]
	 */
	public static function all(): array {
		$names = array(
			self::DB_VERSION,
			self::INSTALLED_VERSION,
			self::ACTIVATED_AT,
			self::SHOW_ACTIVATION_NOTICE,
			self::GETTING_STARTED_DONE,
			self::GETTING_STARTED_SKIPPED,
			self::DELETE_DATA,
			self::CHILD_PRICE_LABEL,
			self::COUNT_BOXES_AS_ONE,
			self::INDEX_READY,
			self::TIERED_PRICING_ITEMS,
			self::WELCOME_DISMISSED,
		);

		foreach ( self::MODULE_SLUGS as $slug ) {
			$names[] = self::moduleOption( $slug );
		}

		foreach ( self::INTEGRATION_SLUGS as $slug ) {
			$names[] = self::integrationOption( $slug );
		}

		return array_merge( $names, \U2Code\BuildABox\Frontend\LayoutSettings::optionNames() );
	}
}
