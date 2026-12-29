<?php
namespace U2Code\BuildABox\Settings;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Integrations\Integrations;
use U2Code\BuildABox\Settings\Sections\IntegrationSettingsSection;
use U2Code\BuildABox\Settings\CustomOptions\CollapsibleCardOption;
use U2Code\BuildABox\Settings\CustomOptions\IntegrationOption;
use U2Code\BuildABox\Settings\CustomOptions\ModuleOption;
use U2Code\BuildABox\Settings\CustomOptions\SwitchOption;
use U2Code\BuildABox\Settings\CustomOptions\SwitchRowOption;
use U2Code\BuildABox\Settings\CustomOptions\TeaserOption;
use U2Code\BuildABox\Settings\CustomOptions\TextRowOption;
use U2Code\BuildABox\Settings\CustomOptions\IncludedLabelOption;
use U2Code\BuildABox\Settings\CustomOptions\UtilitiesOption;
use U2Code\BuildABox\Settings\Sections\AdvancedSection;
use U2Code\BuildABox\Settings\Sections\GeneralSection;
use U2Code\BuildABox\Settings\Sections\IntegrationsSection;
use U2Code\BuildABox\Settings\Sections\SectionAbstract;

/**
 * The WooCommerce → Settings → Build a Box tab.
 */
class Settings {

	const TAB = 'u2code_bab';

	/**
	 * Sections that were merged into others: old slug => new slug ('' is General).
	 */
	const MOVED_SECTIONS = array(
		'layout'  => '',
		'modules' => 'advanced',
	);

	public function __construct() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'addSettingsPage' ) );

		new SwitchOption();
		new SwitchRowOption();
		new TextRowOption();
		new IncludedLabelOption();
		new CollapsibleCardOption();
		new ModuleOption();
		new TeaserOption();
		new IntegrationOption();
		new UtilitiesOption();

		if ( is_admin() ) {
			new SettingsHeader();

			add_action( 'admin_init', array( $this, 'redirectMovedSections' ) );
			add_filter( 'admin_body_class', array( $this, 'bodyClass' ) );
		}
	}

	/**
	 * Register the tab.
	 *
	 * @param array $pages WooCommerce settings pages.
	 *
	 * @return array
	 */
	public function addSettingsPage( $pages ) {
		$pages[] = new SettingsPage( $this );

		return $pages;
	}

	/**
	 * Sections of the tab, keyed by slug ('' is the first section).
	 *
	 * @return array<string, SectionAbstract>
	 */
	public function sections(): array {
		$sections = array(
			new GeneralSection(),
			new IntegrationsSection(),
		);

		// An active integration with options of its own gets its own section, such as "Tiered Pricing".
		foreach ( ServiceContainer::instance()->get( Integrations::class )->all() as $integration ) {
			if ( IntegrationSettingsSection::wanted( $integration ) ) {
				$sections[] = new IntegrationSettingsSection( $integration );
			}
		}

		$sections[] = new AdvancedSection();

		/**
		 * Sections of the settings tab.
		 *
		 * @param SectionAbstract[] $sections
		 */
		$sections = apply_filters( 'u2code_bab/settings/sections', $sections );

		$bySlug = array();

		foreach ( (array) $sections as $section ) {
			if ( $section instanceof SectionAbstract ) {
				$bySlug[ $section->getSlug() ] = $section;
			}
		}

		return $bySlug;
	}

	/**
	 * Old links to the Layout and Modules sections open the sections that hold them now.
	 */
	public function redirectMovedSections(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only: which settings screen a link opens.
		if ( ! self::isSettingsScreen() || ! isset( $_GET['page'], $_GET['section'] ) || 'wc-settings' !== $_GET['page'] ) {
			return;
		}

		$section = sanitize_key( wp_unslash( $_GET['section'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';

		if ( 'get' !== $method || ! array_key_exists( $section, self::MOVED_SECTIONS ) ) {
			return;
		}

		wp_safe_redirect( self::url( self::MOVED_SECTIONS[ $section ] ) );
		exit;
	}

	/**
	 * Body classes for the tab and its section, so the stylesheet can follow each section's spacing.
	 *
	 * @param string $classes Classes.
	 *
	 * @return string
	 */
	public function bodyClass( $classes ) {
		if ( ! self::isSettingsScreen() ) {
			return $classes;
		}

		$section = self::currentSection();

		return trim( (string) $classes ) . ' u2code-bab-settings u2code-bab-settings--' . sanitize_html_class( '' === $section ? 'general' : $section ) . ' ';
	}

	public static function isSettingsScreen(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: which settings tab is open.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return is_admin() && self::TAB === $tab;
	}

	/**
	 * Slug of the open section ('' for General).
	 */
	public static function currentSection(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: which settings section is open.
		return isset( $_GET['section'] ) ? sanitize_title( wp_unslash( $_GET['section'] ) ) : '';
	}

	public static function url( string $section = '' ): string {
		return admin_url( 'admin.php?page=wc-settings&tab=' . self::TAB . ( $section ? '&section=' . $section : '' ) );
	}
}
