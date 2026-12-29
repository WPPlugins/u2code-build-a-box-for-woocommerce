<?php
namespace U2Code\BuildABox\Integrations;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;

/**
 * Glue for another plugin. Runs only when that plugin is active.
 */
abstract class PluginIntegrationAbstract {

	abstract public function getSlug(): string;

	abstract public function getTitle(): string;

	abstract public function getDescription(): string;

	/**
	 * Folder names of the integrated plugin, in every edition it ships in.
	 *
	 * @return string[]
	 */
	abstract public function getPluginFolders(): array;

	/**
	 * Fallback detection by constant, class or function, used when the folder is renamed.
	 */
	abstract protected function isPluginLoaded(): bool;

	abstract public function run(): void;

	/**
	 * Settings group: suite (U2Code plugins), compatibility (other plugins that change prices, options or documents),
	 * coexistence (other bundle and box plugins), translation.
	 */
	public function getGroup(): string {
		return 'compatibility';
	}

	/**
	 * Icon file under assets/admin/integrations/, or empty for the generic icon.
	 */
	public function getIcon(): string {
		return '';
	}

	/**
	 * Where to read about the other plugin (its wordpress.org page or its site), or empty.
	 */
	public function getUrl(): string {
		return '';
	}

	/**
	 * Whether the store owner can switch the integration off. Coexistence notes have nothing to switch.
	 */
	public function isSwitchable(): bool {
		return true;
	}

	/**
	 * Extra yes/no settings shown on the integration's card while the other plugin is active.
	 *
	 * @return array<int, array{id: string, title: string, desc: string, default: string}>
	 */
	public function getSettings(): array {
		return array();
	}

	/**
	 * Name of the settings section that holds getSettings(), when there are any.
	 */
	public function getSectionName(): string {
		return $this->getTitle();
	}

	public function getOptionName(): string {
		return Options::integrationOption( $this->getSlug() );
	}

	/**
	 * On unless the store owner switched it off.
	 */
	public function isEnabled(): bool {
		return ! $this->isSwitchable() || 'no' !== get_option( $this->getOptionName(), 'yes' );
	}

	/**
	 * active (the other plugin runs), inactive (installed, not active) or not-installed.
	 */
	public function getStatus(): string {
		if ( $this->isActive() ) {
			return 'active';
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			return 'not-installed';
		}

		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( in_array( dirname( (string) $file ), $this->getPluginFolders(), true ) ) {
				return 'inactive';
			}
		}

		return 'not-installed';
	}

	/**
	 * Per-request cache of the active plugin folders.
	 *
	 * @var string[]|null
	 */
	private static $activeFolders = null;

	public function isActive(): bool {
		foreach ( $this->getPluginFolders() as $folder ) {
			if ( in_array( $folder, self::activeFolders(), true ) ) {
				return true;
			}
		}

		return $this->isPluginLoaded();
	}

	/**
	 * Folders of the active plugins, network-active ones included.
	 *
	 * @return string[]
	 */
	private static function activeFolders(): array {
		if ( null === self::$activeFolders ) {
			$plugins = (array) get_option( 'active_plugins', array() );

			if ( is_multisite() ) {
				$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
			}

			self::$activeFolders = array_map(
				static function ( $plugin ) {
					return dirname( (string) $plugin );
				},
				$plugins
			);
		}

		return self::$activeFolders;
	}
}
