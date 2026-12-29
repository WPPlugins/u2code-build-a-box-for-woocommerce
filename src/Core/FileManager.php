<?php
namespace U2Code\BuildABox\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Paths, URLs and templates.
 *
 * Templates are resolved only by key from an allow-list. A key never becomes a path on its own, so a value that
 * comes from a setting, product meta, a shortcode attribute or a request can only select a known template.
 */
class FileManager {

	/**
	 * Theme folder for template overrides: yourtheme/u2code-build-a-box/<relative path>.
	 */
	const THEME_FOLDER = 'u2code-build-a-box';

	/**
	 * Template key => path relative to views/. Keys under "frontend/" may be overridden by the theme.
	 */
	const TEMPLATES = array(
		'admin/getting-started'    => 'admin/getting-started.php',
		'admin/product/contents'   => 'admin/product/contents.php',
		'admin/product/rules'      => 'admin/product/rules.php',
		'admin/settings/header'    => 'admin/settings/header.php',
		'admin/settings/welcome'   => 'admin/settings/welcome.php',
		'frontend/add-to-cart/box' => 'frontend/add-to-cart/box.php',
		'frontend/box/status'      => 'frontend/box/status.php',
		'frontend/box/layout-grid' => 'frontend/box/layout-grid.php',
		'frontend/box/layout-list' => 'frontend/box/layout-list.php',
		'frontend/box/item-card'   => 'frontend/box/item-card.php',
		'frontend/box/item-row'    => 'frontend/box/item-row.php',
		'frontend/box/quantity'    => 'frontend/box/quantity.php',
		'frontend/box/summary'     => 'frontend/box/summary.php',
		'frontend/box/gift-note'   => 'frontend/box/gift-note.php',
		'frontend/cart/edit-link'  => 'frontend/cart/edit-link.php',
	);

	/**
	 * Built script entries (assets/build/<entry>.js) whose wp-scripts manifests may be read.
	 */
	const SCRIPTS = array( 'blocks/cart-filters', 'frontend/builder', 'admin/customizer' );

	/**
	 * Main plugin file.
	 *
	 * @var string
	 */
	private $mainFile;

	/**
	 * Plugin directory with a trailing slash.
	 *
	 * @var string
	 */
	private $dir;

	public function __construct( string $mainFile ) {
		$this->mainFile = $mainFile;
		$this->dir      = trailingslashit( dirname( $mainFile ) );
	}

	public function getMainFile(): string {
		return $this->mainFile;
	}

	public function getPluginDirectory(): string {
		return $this->dir;
	}

	public function getPluginUrl(): string {
		return plugin_dir_url( $this->mainFile );
	}

	public function assetUrl( string $relative ): string {
		return $this->getPluginUrl() . 'assets/' . ltrim( $relative, '/' );
	}

	/**
	 * The allow-list, extendable by modules. A filtered entry must be a .php file inside the plugin directory.
	 *
	 * @return array<string, string>
	 */
	public function templates(): array {
		/**
		 * Template allow-list: key => path relative to views/, or an absolute path inside the plugin folder.
		 *
		 * @param array<string, string> $templates
		 */
		$templates = apply_filters( 'u2code_bab/templates', self::TEMPLATES );

		return is_array( $templates ) ? $templates : self::TEMPLATES;
	}

	/**
	 * Absolute path of an allowed template, or '' when the key is unknown or the file is outside the plugin.
	 */
	public function locateTemplate( string $key ): string {
		$templates = $this->templates();

		if ( ! isset( $templates[ $key ] ) || ! is_string( $templates[ $key ] ) ) {
			return '';
		}

		$path = $templates[ $key ];

		// A module registers its templates with absolute paths; those are never looked up in the theme.
		$absolute = path_is_absolute( $path );

		if ( 0 === strpos( $key, 'frontend/' ) && ! $absolute ) {
			$override = locate_template( self::THEME_FOLDER . '/' . $path );

			if ( $override ) {
				return $override;
			}
		}

		$file = $absolute ? $path : $this->dir . 'views/' . $path;

		return $this->isInsidePlugin( $file ) ? $file : '';
	}

	/**
	 * Whether a file is a readable .php file inside the plugin directory (no traversal, no other folders).
	 */
	public function isInsidePlugin( string $file ): bool {
		if ( '.php' !== substr( $file, -4 ) || false !== strpos( $file, "\0" ) ) {
			return false;
		}

		$real = realpath( $file );
		$root = realpath( $this->dir );

		return false !== $real && false !== $root && 0 === strpos( $real, trailingslashit( $root ) ) && is_readable( $real );
	}

	/**
	 * Print an allowed template. Variables reach it only through $args; nothing is extracted into scope.
	 *
	 * @param string               $key  Template key.
	 * @param array<string, mixed> $args Values for the template.
	 */
	public function includeTemplate( string $key, array $args = array() ): void {
		$file = $this->locateTemplate( $key );

		if ( '' === $file ) {
			return;
		}

		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- the included template reads $args.
		( static function ( string $u2code_bab_template, array $args ) {
			include $u2code_bab_template;
		} )( $file, $args );
	}

	/**
	 * Dependencies and version of a built script, from its wp-scripts manifest. Entries come from an allow-list.
	 *
	 * @param string $entry Entry from SCRIPTS.
	 *
	 * @return array{dependencies: string[], version: string}
	 */
	public function scriptMeta( string $entry ): array {
		$meta = array(
			'dependencies' => array(),
			'version'      => U2CODE_BAB_VERSION,
		);

		if ( ! in_array( $entry, self::SCRIPTS, true ) ) {
			return $meta;
		}

		$file = $this->dir . 'assets/build/' . $entry . '.asset.php';

		if ( ! $this->isInsidePlugin( $file ) ) {
			return $meta;
		}

		$manifest = include $file;

		if ( is_array( $manifest ) ) {
			$meta['dependencies'] = isset( $manifest['dependencies'] ) && is_array( $manifest['dependencies'] ) ? array_values( array_map( 'strval', $manifest['dependencies'] ) ) : array();
			$meta['version']      = isset( $manifest['version'] ) ? (string) $manifest['version'] : U2CODE_BAB_VERSION;
		}

		return $meta;
	}

	public function renderTemplate( string $key, array $args = array() ): string {
		ob_start();
		$this->includeTemplate( $key, $args );

		return (string) ob_get_clean();
	}
}
