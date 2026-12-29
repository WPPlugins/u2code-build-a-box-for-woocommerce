<?php
namespace U2Code\BuildABox\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Module registry. Other code (including separately shipped modules) adds modules through
 * the u2code_bab/modules/list filter.
 */
class Modules {

	/**
	 * Registered modules, by slug.
	 *
	 * @var array<string, AbstractModule>
	 */
	private $modules = array();

	public function boot(): void {
		/**
		 * Registered modules.
		 *
		 * @param AbstractModule[] $modules
		 */
		$modules = apply_filters( 'u2code_bab/modules/list', $this->coreModules() );

		foreach ( (array) $modules as $module ) {
			if ( $module instanceof AbstractModule ) {
				$this->modules[ $module->getSlug() ] = $module;
			}
		}

		foreach ( $this->modules as $module ) {
			if ( $module->isEnabled() ) {
				$module->run();
			}
		}
	}

	/**
	 * Modules that ship in every build.
	 *
	 * @return AbstractModule[]
	 */
	protected function coreModules(): array {
		return array(
			new Customizer\CustomizerModule(),
			new EditInCart\EditInCartModule(),
			new GiftNote\GiftNoteModule(),
			new BoxOnlyItems\BoxOnlyItemsModule(),
			new Shortcode\ShortcodeModule(),
		);
	}

	/**
	 * Registered modules, by slug.
	 *
	 * @return array<string, AbstractModule>
	 */
	public function all(): array {
		return $this->modules;
	}

	public function has( string $slug ): bool {
		return isset( $this->modules[ $slug ] );
	}
}
