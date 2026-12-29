<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;

/**
 * WPML: box settings are copied to translations (wpml-config.xml), and every text goes through translation files.
 */
class Wpml extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'wpml';
	}

	public function getTitle(): string {
		return 'WPML';
	}

	public function getDescription(): string {
		return __( 'Translated boxes keep their items, sizes and prices; texts come from the translation files.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'sitepress-multilingual-cms' );
	}

	protected function isPluginLoaded(): bool {
		return defined( 'ICL_SITEPRESS_VERSION' );
	}

	public function getGroup(): string {
		return 'translation';
	}

	public function getIcon(): string {
		return 'wpml-multicurrency-icon.png';
	}

	public function isSwitchable(): bool {
		return false;
	}

	public function run(): void {
	}
}
