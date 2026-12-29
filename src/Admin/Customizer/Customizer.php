<?php
namespace U2Code\BuildABox\Admin\Customizer;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Settings\Settings;

/**
 * A customizer: controls on the left, a live preview of the real storefront templates on the right, saved by
 * WooCommerce's own settings form. The plumbing of the U2Code suite's layout customizer, in one base class:
 *
 * - a settings field that closes WooCommerce's form table and prints one hidden input per option plus the app root;
 *   the app writes into the hidden inputs, so the ordinary "Save changes" stores everything;
 * - one schema: every option is sanitised by the subclass's sanitize() on save and in the preview;
 * - a preview endpoint (admin-ajax, nonce and manage_woocommerce) that renders the real templates with unsaved values;
 * - the stylesheets the storefront loads, so the preview frame looks like the theme.
 */
abstract class Customizer {

	const SCRIPT_HANDLE = 'u2code-bab-customizer';

	const VALUE_TYPE = 'u2code_bab_customizer_value';

	/**
	 * Short id, such as "layout". Used in the field type, the AJAX action and the option prefix.
	 */
	abstract public function id(): string;

	/**
	 * Option name prefix; each key is stored as <prefix><key>.
	 */
	abstract public function optionPrefix(): string;

	/**
	 * Option keys (without the prefix) => default value.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function defaults(): array;

	/**
	 * Clean one value; unknown keys return null.
	 *
	 * @param string $key   Key without the prefix.
	 * @param mixed  $value Raw value.
	 *
	 * @return mixed
	 */
	abstract public function sanitize( string $key, $value );

	/**
	 * Everything else the app needs: titles, choices, hints.
	 *
	 * @return array
	 */
	abstract protected function appConfig(): array;

	/**
	 * Preview HTML for the given (sanitised, unsaved) values.
	 *
	 * @param array<string, mixed> $values  Values by key.
	 * @param array<string, mixed> $request Preview options the app sends (sanitised by previewRequest()).
	 */
	abstract public function renderPreview( array $values, array $request ): string;

	/**
	 * What the preview endpoint sends back: the fragment, plus whatever else the frame shows around it. Every value
	 * goes into the frame document, so it must be escaped HTML.
	 *
	 * @param array<string, mixed> $values  Values by key.
	 * @param array<string, mixed> $request Preview options (sanitised by previewRequest()).
	 *
	 * @return array<string, string>
	 */
	protected function previewData( array $values, array $request ): array {
		return array( 'fragment' => $this->renderPreview( $values, $request ) );
	}

	/**
	 * Preview options from the request, such as which sample to show. Override to accept some.
	 *
	 * @param array<string, mixed> $raw Unslashed request values.
	 *
	 * @return array<string, mixed>
	 */
	protected function previewRequest( array $raw ): array {
		return array();
	}

	/**
	 * Extra stylesheets and the script the preview frame loads after the theme's.
	 *
	 * @return array{styles: string[], script: string}
	 */
	abstract protected function frameAssets(): array;

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . $this->fieldType(), array( $this, 'render' ) );
		add_action( 'wp_ajax_' . $this->ajaxAction(), array( $this, 'ajax' ) );

		foreach ( array_keys( $this->defaults() ) as $key ) {
			add_filter(
				'woocommerce_admin_settings_sanitize_option_' . $this->optionPrefix() . $key,
				function ( $value, $option, $rawValue ) use ( $key ) {
					return $this->sanitize( $key, is_string( $rawValue ) ? $rawValue : $value );
				},
				10,
				3
			);
		}
	}

	public function fieldType(): string {
		return 'u2code_bab_customizer_' . $this->id();
	}

	public function ajaxAction(): string {
		return 'u2code_bab_customizer_' . $this->id();
	}

	/**
	 * Settings fields for a section: the app, and one saved-only field per option (rendered by the app).
	 *
	 * @param string $title Customizer title.
	 *
	 * @return array[]
	 */
	public function settingsFields( string $title ): array {
		$fields = array(
			array(
				'title'     => $title,
				'type'      => $this->fieldType(),
				'id'        => 'u2code_bab_customizer_' . $this->id(),
				'is_option' => false,
			),
		);

		foreach ( $this->defaults() as $key => $default ) {
			$fields[] = array(
				'id'      => $this->optionPrefix() . $key,
				'type'    => self::VALUE_TYPE,
				'default' => $default,
			);
		}

		return $fields;
	}

	/**
	 * Stored values, sanitised, by key.
	 *
	 * @return array<string, mixed>
	 */
	public function storedValues(): array {
		$values = array();

		foreach ( $this->defaults() as $key => $default ) {
			$values[ $key ] = $this->sanitize( $key, get_option( $this->optionPrefix() . $key, $default ) );
		}

		return $values;
	}

	/**
	 * The field: WooCommerce prints settings inside <table class="form-table">; the customizer needs the full width,
	 * so it closes the table, prints itself and reopens the table for any fields that follow.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$this->enqueue();
		?>
		</table>
		<div class="u2code-bab-customizer" aria-label="<?php echo esc_attr( isset( $field['title'] ) ? $field['title'] : '' ); ?>">
			<?php foreach ( $this->storedValues() as $key => $value ) : ?>
				<input type="hidden"
					name="<?php echo esc_attr( $this->optionPrefix() . $key ); ?>"
					value="<?php echo esc_attr( (string) $value ); ?>"
					data-u2code-bab-cz-option="<?php echo esc_attr( $key ); ?>">
			<?php endforeach; ?>
			<div class="u2code-bab-customizer__app" data-u2code-bab-cz-root>
				<p><?php esc_html_e( 'Loading the customizer…', 'u2code-build-a-box-for-woocommerce' ); ?></p>
			</div>
		</div>
		<table class="form-table">
		<?php
	}

	public function enqueue(): void {
		$files = ServiceContainer::instance()->get( FileManager::class );
		$meta  = $files->scriptMeta( 'admin/customizer' );

		wp_enqueue_script( self::SCRIPT_HANDLE, $files->assetUrl( 'build/admin/customizer.js' ), $meta['dependencies'], $meta['version'], true );
		wp_set_script_translations( self::SCRIPT_HANDLE, 'u2code-build-a-box-for-woocommerce', $files->getPluginDirectory() . 'languages' );
		wp_enqueue_style( self::SCRIPT_HANDLE, $files->assetUrl( 'build/admin/style-customizer.css' ), array( 'wp-components' ), $meta['version'] );

		$frame  = $this->frameAssets();
		$config = array_merge(
			$this->appConfig(),
			array(
				'values'       => $this->storedValues(),
				'defaults'     => $this->defaults(),
				'ajax'         => array(
					'url'    => admin_url( 'admin-ajax.php' ),
					'action' => $this->ajaxAction(),
					'nonce'  => wp_create_nonce( $this->ajaxAction() ),
				),
				'stylesheets'  => array_merge( $this->themeStylesheets(), $frame['styles'] ),
				'inlineStyles' => $this->themeInlineStyles(),
				'script'       => $frame['script'],
				'blockTheme'   => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
			)
		);

		wp_add_inline_script( self::SCRIPT_HANDLE, 'window.u2codeBabCustomizer = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Preview: the real templates with the unsaved values. Logged-in store managers only.
	 */
	public function ajax(): void {
		check_ajax_referer( $this->ajaxAction(), 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ), 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value goes through sanitize() below.
		$raw     = isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array();
		$values  = array();
		$request = $this->previewRequest( isset( $_POST['preview'] ) && is_array( $_POST['preview'] ) ? map_deep( wp_unslash( $_POST['preview'] ), 'sanitize_text_field' ) : array() );

		foreach ( $this->defaults() as $key => $default ) {
			$values[ $key ] = array_key_exists( $key, $raw ) && is_scalar( $raw[ $key ] ) ? $this->sanitize( $key, (string) $raw[ $key ] ) : $default;
		}

		wp_send_json_success( $this->previewData( $values, $request ) );
	}

	/**
	 * The active theme's stylesheets (parent first) and WooCommerce's storefront sheets, in the storefront's order.
	 *
	 * @return string[]
	 */
	protected function themeStylesheets(): array {
		$urls  = array();
		$theme = wp_get_theme();

		if ( $theme->exists() ) {
			if ( $theme->parent() ) {
				$urls[] = add_query_arg( 'ver', $theme->parent()->get( 'Version' ), get_template_directory_uri() . '/style.css' );
			}

			$urls[] = add_query_arg( 'ver', $theme->get( 'Version' ), get_stylesheet_uri() );
		}

		if ( function_exists( 'WC' ) && class_exists( 'WC_Frontend_Scripts' ) ) {
			if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
				$urls[] = add_query_arg( 'ver', WC_VERSION, WC()->plugin_url() . '/assets/css/woocommerce-blocktheme.css' );
			}

			foreach ( \WC_Frontend_Scripts::get_styles() as $handle => $style ) {
				// The small-screen sheet is tied to a media query; the frame's own width decides instead.
				if ( 'woocommerce-smallscreen' === $handle || empty( $style['src'] ) ) {
					continue;
				}

				$urls[] = add_query_arg( 'ver', isset( $style['version'] ) ? $style['version'] : WC_VERSION, $style['src'] );
			}
		}

		return array_values( array_unique( $urls ) );
	}

	/**
	 * The theme's global styles and font faces, as WordPress prints them inline on the storefront.
	 */
	protected function themeInlineStyles(): string {
		$css = '';

		if ( function_exists( 'wp_print_font_faces' ) ) {
			ob_start();
			wp_print_font_faces();
			$css .= preg_replace( '#</?style[^>]*>#i', '', (string) ob_get_clean() );
		}

		if ( function_exists( 'wp_get_global_stylesheet' ) ) {
			$css .= "\n" . wp_get_global_stylesheet();
		}

		// The app puts this into the frame document; keep it from closing its style element early.
		return str_replace( '</style', '<\/style', trim( $css ) );
	}

	public static function isOwnScreen(): bool {
		return Settings::isSettingsScreen();
	}
}
