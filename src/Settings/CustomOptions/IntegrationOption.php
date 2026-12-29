<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Settings\SuitePlugins;

/**
 * The Integrations screen:
 * - TYPE: one compact card per integration (logo, name, what it does, a switch or a status);
 * - PANEL_TYPE: the U2Code plugins, one tile each, with the switch of their integration once they are active;
 * - VALUE_TYPE: saves a switch that a card or a tile draws (yes or no). The section lists one only for a switch it
 *   draws, so a plugin that is not active keeps its stored value.
 */
class IntegrationOption {

	const TYPE = 'u2code_bab_integration';

	const PANEL_TYPE = 'u2code_bab_suite_panel';

	const VALUE_TYPE = 'u2code_bab_integration_value';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::TYPE, array( $this, 'render' ) );
		add_action( 'woocommerce_admin_field_' . self::PANEL_TYPE, array( $this, 'renderPanel' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
	}

	/**
	 * Store yes or no; an unticked switch posts nothing.
	 *
	 * @param mixed $value     Value after WooCommerce's default cleaning.
	 * @param array $option    Field definition.
	 * @param mixed $raw_value Posted value.
	 *
	 * @return mixed
	 */
	public function sanitize( $value, $option, $raw_value ) {
		if ( ! isset( $option['type'] ) || self::VALUE_TYPE !== $option['type'] ) {
			return $value;
		}

		return ( 'yes' === $raw_value || '1' === $raw_value ) ? 'yes' : 'no';
	}

	/**
	 * One integration card.
	 *
	 * @param array $field Field definition: slug, title, desc, icon, url, status, switch, settings.
	 */
	public function render( $field ): void {
		$slug    = isset( $field['slug'] ) ? (string) $field['slug'] : '';
		$title   = isset( $field['title'] ) ? (string) $field['title'] : '';
		$url     = isset( $field['url'] ) ? (string) $field['url'] : '';
		$status  = isset( $field['status'] ) ? (string) $field['status'] : 'not-installed';
		$switch  = isset( $field['switch'] ) && is_array( $field['switch'] ) ? $field['switch'] : null;
		$options = isset( $field['options'] ) ? (string) $field['options'] : '';
		$label   = self::statusLabel( $status, null !== $switch );
		$idBase  = 'u2code-bab-integration-' . $slug;
		$classes = array( 'u2code-bab-integration__wrapper' );

		if ( null === $switch ) {
			$classes[] = 'u2code-bab-integration__wrapper--static';
		}

		if ( 'active' !== $status ) {
			$classes[] = 'u2code-bab-integration__wrapper--unavailable';
		}
		?>
		<tr class="u2code-bab-integration">
			<td>
				<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
					<span class="u2code-bab-integration__image">
						<img src="<?php echo esc_url( isset( $field['icon'] ) ? (string) $field['icon'] : '' ); ?>" alt="">
					</span>
					<div class="u2code-bab-integration__description">
						<h4 id="<?php echo esc_attr( $idBase ); ?>-title">
							<?php if ( $url ) : ?>
								<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $title ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $title ); ?>
							<?php endif; ?>
						</h4>
						<p class="description" id="<?php echo esc_attr( $idBase ); ?>-description"><?php echo esc_html( isset( $field['desc'] ) ? (string) $field['desc'] : '' ); ?></p>
						<?php if ( $options ) : ?>
							<a class="u2code-bab-integration__options" href="<?php echo esc_url( $options ); ?>"><?php esc_html_e( 'Box options', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
						<?php endif; ?>
					</div>
					<?php if ( $switch ) : ?>
						<?php self::renderSwitch( $switch, $title, $idBase . '-description', 'u2code-bab-integration__checkbox' ); ?>
					<?php endif; ?>
					<?php if ( $label ) : ?>
						<span class="u2code-bab-integration__status u2code-bab-integration__status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $label ); ?></span>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * The U2Code plugins: a heading with arrows and one tile per plugin.
	 *
	 * @param array $field Field definition: title, desc, tiles.
	 */
	public function renderPanel( $field ): void {
		$tiles = isset( $field['tiles'] ) && is_array( $field['tiles'] ) ? $field['tiles'] : array();
		?>
		<tr class="u2code-bab-suite-row">
			<td colspan="2">
				<section class="u2code-bab-suite" aria-labelledby="u2code-bab-suite-title" data-u2code-bab-slider>
					<div class="u2code-bab-suite__head">
						<div>
							<h2 id="u2code-bab-suite-title"><?php echo esc_html( isset( $field['title'] ) ? (string) $field['title'] : '' ); ?></h2>
							<?php if ( ! empty( $field['desc'] ) ) : ?>
								<p><?php echo esc_html( (string) $field['desc'] ); ?></p>
							<?php endif; ?>
						</div>
						<div class="u2code-bab-suite__nav">
							<button type="button" class="u2code-bab-suite__arrow" data-u2code-bab-slider-prev aria-label="<?php esc_attr_e( 'Previous plugins', 'u2code-build-a-box-for-woocommerce' ); ?>">
								<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M10 3L5 8l5 5"/></svg>
							</button>
							<button type="button" class="u2code-bab-suite__arrow" data-u2code-bab-slider-next aria-label="<?php esc_attr_e( 'Next plugins', 'u2code-build-a-box-for-woocommerce' ); ?>">
								<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3l5 5-5 5"/></svg>
							</button>
						</div>
					</div>
					<ul class="u2code-bab-suite__grid" data-u2code-bab-slider-track tabindex="0" aria-labelledby="u2code-bab-suite-title">
						<?php foreach ( $tiles as $tile ) : ?>
							<?php $this->renderTile( (array) $tile ); ?>
						<?php endforeach; ?>
					</ul>
				</section>
			</td>
		</tr>
		<?php
	}

	/**
	 * One U2Code plugin.
	 *
	 * @param array $tile name, desc, icon, slug, status, file, settings_url, switch, options (URL of its section).
	 */
	private function renderTile( array $tile ): void {
		$name    = isset( $tile['name'] ) ? (string) $tile['name'] : '';
		$slug    = isset( $tile['slug'] ) ? (string) $tile['slug'] : '';
		$status  = isset( $tile['status'] ) ? (string) $tile['status'] : 'not-installed';
		$file    = isset( $tile['file'] ) ? (string) $tile['file'] : '';
		$switch  = isset( $tile['switch'] ) && is_array( $tile['switch'] ) ? $tile['switch'] : null;
		$options = isset( $tile['options'] ) ? (string) $tile['options'] : '';
		$wporg   = isset( $tile['wporg'] ) && $tile['wporg'];
		$page    = $wporg ? SuitePlugins::pageUrl( $slug ) : ( isset( $tile['url'] ) ? (string) $tile['url'] : '' );
		$idBase  = 'u2code-bab-suite-' . sanitize_html_class( $slug );
		?>
		<li class="u2code-bab-suite__tile">
			<div class="u2code-bab-suite__top">
				<img class="u2code-bab-suite__icon" src="<?php echo esc_url( isset( $tile['icon'] ) ? (string) $tile['icon'] : '' ); ?>" alt="">
				<?php if ( $switch ) : ?>
					<?php self::renderSwitch( $switch, $name, $idBase . '-description', 'u2code-bab-suite__switch u2code-bab-integration__checkbox' ); ?>
				<?php endif; ?>
			</div>
			<h3>
				<?php if ( $page ) : ?>
					<a href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $name ); ?>
				<?php endif; ?>
			</h3>
			<p id="<?php echo esc_attr( $idBase ); ?>-description"><?php echo esc_html( isset( $tile['desc'] ) ? (string) $tile['desc'] : '' ); ?></p>
			<div class="u2code-bab-suite__actions">
				<?php if ( 'active' === $status ) : ?>
					<span class="u2code-bab-suite__state">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z" fill="currentColor"/></svg>
						<?php esc_html_e( 'Active', 'u2code-build-a-box-for-woocommerce' ); ?>
					</span>
					<?php if ( ! empty( $tile['settings_url'] ) ) : ?>
						<a class="u2code-bab-suite__link" href="<?php echo esc_url( (string) $tile['settings_url'] ); ?>"><?php esc_html_e( 'Settings', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
					<?php endif; ?>
					<?php if ( $options ) : ?>
						<a class="u2code-bab-suite__link" href="<?php echo esc_url( $options ); ?>"><?php esc_html_e( 'Box options', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
					<?php endif; ?>
				<?php else : ?>
					<?php if ( 'inactive' === $status && $file && current_user_can( 'activate_plugin', $file ) ) : ?>
						<a class="button" href="<?php echo esc_url( SuitePlugins::activateUrl( $file ) ); ?>"><?php esc_html_e( 'Activate', 'u2code-build-a-box-for-woocommerce' ); ?></a>
					<?php elseif ( 'not-installed' === $status && $wporg && current_user_can( 'install_plugins' ) ) : ?>
						<a class="button thickbox open-plugin-details-modal" href="<?php echo esc_url( SuitePlugins::detailsUrl( $slug ) ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name */ __( 'Install %s', 'u2code-build-a-box-for-woocommerce' ), $name ) ); ?>"
							data-title="<?php echo esc_attr( $name ); ?>"><?php esc_html_e( 'Install and activate', 'u2code-build-a-box-for-woocommerce' ); ?></a>
					<?php endif; ?>
					<?php if ( $page ) : ?>
						<a class="u2code-bab-suite__link" href="<?php echo esc_url( $page ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</li>
		<?php
	}

	/**
	 * A switch alone (no visible On/Off words), for a card or a tile.
	 *
	 * @param array  $switch    name, checked.
	 * @param string $title     What it switches, for screen readers.
	 * @param string $describer Id of the description.
	 * @param string $classes   Wrapper classes.
	 */
	private static function renderSwitch( array $switch, string $title, string $describer, string $classes ): void {
		$name = isset( $switch['name'] ) ? (string) $switch['name'] : '';
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<input type="checkbox" class="u2code-bab-toggle" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="yes"
				aria-describedby="<?php echo esc_attr( $describer ); ?>"
				<?php checked( ! empty( $switch['checked'] ) ); ?> />
			<label for="<?php echo esc_attr( $name ); ?>">
				<span class="screen-reader-text">
					<?php
					/* translators: %s: plugin name */
					echo esc_html( sprintf( __( 'Integration with %s', 'u2code-build-a-box-for-woocommerce' ), $title ) );
					?>
				</span>
			</label>
		</div>
		<?php
	}

	/**
	 * Why a card has no switch.
	 */
	private static function statusLabel( string $status, bool $hasSwitch ): string {
		if ( 'inactive' === $status ) {
			return __( 'Inactive', 'u2code-build-a-box-for-woocommerce' );
		}

		if ( 'not-installed' === $status ) {
			return __( 'Not installed', 'u2code-build-a-box-for-woocommerce' );
		}

		return $hasSwitch ? '' : __( 'Active', 'u2code-build-a-box-for-woocommerce' );
	}
}
