<?php
namespace U2Code\BuildABox\Settings;

defined( 'ABSPATH' ) || exit;

use WC_Settings_Page;

/**
 * WooCommerce settings page for the tab. Loaded only from the woocommerce_get_settings_pages filter, when
 * WC_Settings_Page exists.
 */
class SettingsPage extends WC_Settings_Page {

	/**
	 * Owner.
	 *
	 * @var Settings
	 */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
		$this->id       = Settings::TAB;
		$this->label    = __( 'Build a Box', 'u2code-build-a-box-for-woocommerce' );

		parent::__construct();
	}

	protected function get_own_sections() {
		$sections = array();

		foreach ( $this->settings->sections() as $slug => $section ) {
			$sections[ $slug ] = $section->getName();
		}

		return $sections;
	}

	protected function get_settings_for_section_core( $section_id ) {
		$sections = $this->settings->sections();

		return isset( $sections[ $section_id ] ) ? $sections[ $section_id ]->getSettings() : array();
	}
}
