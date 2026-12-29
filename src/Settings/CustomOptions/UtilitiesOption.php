<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\IndexTable;

/**
 * The Utilities panel (Settings → Advanced): tabs, each with a card of its own. Every tab is rendered, so the settings
 * inside each of them stay in the form; settings.js shows one at a time (without the script they stack).
 *
 * Field types, inside a title/sectionend pair:
 * - OPEN_TYPE   tabs (slug => label, icon) and the title of the first tab's card;
 * - PANEL_TYPE  tab (slug) and title: ends the previous tab, starts the next one;
 * - CLOSE_TYPE  ends the last tab;
 * - INDEX_TYPE  the box index status, read-only.
 */
class UtilitiesOption {

	const OPEN_TYPE = 'u2code_bab_tabs_open';

	const PANEL_TYPE = 'u2code_bab_tab';

	const CLOSE_TYPE = 'u2code_bab_tabs_close';

	const INDEX_TYPE = 'u2code_bab_index_status';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::OPEN_TYPE, array( $this, 'renderOpen' ) );
		add_action( 'woocommerce_admin_field_' . self::PANEL_TYPE, array( $this, 'renderPanel' ) );
		add_action( 'woocommerce_admin_field_' . self::CLOSE_TYPE, array( $this, 'renderClose' ) );
		add_action( 'woocommerce_admin_field_' . self::INDEX_TYPE, array( $this, 'renderIndexStatus' ) );
	}

	/**
	 * The tab list and the start of the first tab.
	 *
	 * @param array $field Field definition: tabs (slug => array{label: string, icon: string}), tab, title.
	 */
	public function renderOpen( $field ): void {
		$tabs  = isset( $field['tabs'] ) && is_array( $field['tabs'] ) ? $field['tabs'] : array();
		$first = (string) key( $tabs );
		?>
		<tr class="u2code-bab-utilities-row">
			<td colspan="2">
				<div class="u2code-bab-utilities" data-u2code-bab-tabs>
					<div class="u2code-bab-tabs" role="tablist">
						<?php foreach ( $tabs as $slug => $tab ) : ?>
							<button type="button" role="tab" class="u2code-bab-tabs__item <?php echo $slug === $first ? 'is-active' : ''; ?>"
								id="u2code-bab-tab-<?php echo esc_attr( (string) $slug ); ?>"
								aria-controls="u2code-bab-tab-panel-<?php echo esc_attr( (string) $slug ); ?>"
								aria-selected="<?php echo $slug === $first ? 'true' : 'false'; ?>"
								data-u2code-bab-tab="<?php echo esc_attr( (string) $slug ); ?>">
								<?php echo wp_kses( isset( $tab['icon'] ) ? (string) $tab['icon'] : '', ModuleOption::iconTags() ); ?>
								<span><?php echo esc_html( isset( $tab['label'] ) ? (string) $tab['label'] : '' ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
		<?php
		$this->startPanel( $first, isset( $field['title'] ) ? (string) $field['title'] : '', true );
	}

	/**
	 * End one tab, start the next.
	 *
	 * @param array $field Field definition: tab, title.
	 */
	public function renderPanel( $field ): void {
		$this->endPanel();
		$this->startPanel( isset( $field['tab'] ) ? (string) $field['tab'] : '', isset( $field['title'] ) ? (string) $field['title'] : '', false );
	}

	/**
	 * End the last tab and the panel.
	 *
	 * @param array $field Field definition.
	 */
	public function renderClose( $field ): void {
		$this->endPanel();
		?>
				</div>
			</td>
		</tr>
		<?php
	}

	private function startPanel( string $slug, string $title, bool $active ): void {
		?>
		<div class="u2code-bab-tabs__panel <?php echo $active ? 'is-active' : ''; ?>" role="tabpanel"
			id="u2code-bab-tab-panel-<?php echo esc_attr( $slug ); ?>"
			aria-labelledby="u2code-bab-tab-<?php echo esc_attr( $slug ); ?>"
			data-u2code-bab-tab-panel="<?php echo esc_attr( $slug ); ?>">
			<div class="u2code-bab-tabs__card">
				<?php if ( $title ) : ?>
					<div class="u2code-bab-tabs__card-head"><?php echo esc_html( $title ); ?></div>
				<?php endif; ?>
				<div class="u2code-bab-tabs__card-body">
		<?php
	}

	private function endPanel(): void {
		?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether the box index table exists and what it holds.
	 *
	 * @param array $field Field definition.
	 */
	public function renderIndexStatus( $field ): void {
		$ready = IndexTable::ready();
		$rows  = $ready ? self::indexRows() : 0;
		?>
		<p class="u2code-bab-facts__intro"><?php esc_html_e( 'A lookup table of which boxes contain each product, variation and category. It keeps boxes up to date when a product changes. It is filled when a box is saved.', 'u2code-build-a-box-for-woocommerce' ); ?></p>
		<dl class="u2code-bab-facts">
			<dt><?php esc_html_e( 'Status', 'u2code-build-a-box-for-woocommerce' ); ?></dt>
			<dd>
				<span class="u2code-bab-pill <?php echo $ready ? 'u2code-bab-pill--ok' : 'u2code-bab-pill--warning'; ?>">
					<?php echo $ready ? esc_html__( 'Ready', 'u2code-build-a-box-for-woocommerce' ) : esc_html__( 'Not created', 'u2code-build-a-box-for-woocommerce' ); ?>
				</span>
				<?php if ( ! $ready ) : ?>
					<span class="u2code-bab-facts__note"><?php esc_html_e( 'Deactivate and activate the plugin to create it.', 'u2code-build-a-box-for-woocommerce' ); ?></span>
				<?php endif; ?>
			</dd>
			<dt><?php esc_html_e( 'Table', 'u2code-build-a-box-for-woocommerce' ); ?></dt>
			<dd><code><?php echo esc_html( IndexTable::name() ); ?></code></dd>
			<dt><?php esc_html_e( 'Rows', 'u2code-build-a-box-for-woocommerce' ); ?></dt>
			<dd><?php echo esc_html( number_format_i18n( $rows ) ); ?></dd>
		</dl>
		<?php
	}

	/**
	 * Rows in the index.
	 */
	private static function indexRows(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- own table, current value needed.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}u2code_bab_box_items" );
	}
}
