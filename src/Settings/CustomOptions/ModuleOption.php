<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * The Modules list (Settings → Advanced): one card per module with its icon, name, description and switch, and
 * group headings. Saved like a switch. settings.js keeps the counts current and marks unsaved switches.
 */
class ModuleOption extends SwitchOption {

	const TYPE = 'u2code_bab_module';

	const GROUP_TYPE = 'u2code_bab_module_group';

	public function __construct() {
		parent::__construct();

		add_action( 'woocommerce_admin_field_' . self::GROUP_TYPE, array( $this, 'renderGroup' ) );
	}

	/**
	 * Render the module card.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$id      = isset( $field['id'] ) ? (string) $field['id'] : '';
		$default = isset( $field['default'] ) ? (string) $field['default'] : 'yes';
		$isOn    = 'yes' === get_option( $id, $default );
		$title   = isset( $field['title'] ) ? (string) $field['title'] : '';
		?>
		<tr class="u2code-bab-module-card <?php echo $isOn ? '' : 'is-off'; ?>" data-u2code-bab-module>
			<td>
				<div class="u2code-bab-module-card__wrapper">
					<span class="u2code-bab-module-card__icon" aria-hidden="true">
						<?php echo wp_kses( isset( $field['icon'] ) ? (string) $field['icon'] : '', self::iconTags() ); ?>
					</span>
					<div class="u2code-bab-module-card__description">
						<h4 id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $title ); ?></h4>
						<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( isset( $field['desc'] ) ? (string) $field['desc'] : '' ); ?></p>
						<span class="u2code-bab-module-card__pending" hidden><?php esc_html_e( 'Save changes to apply', 'u2code-build-a-box-for-woocommerce' ); ?></span>
					</div>
					<div class="u2code-bab-module-card__checkbox">
						<input type="checkbox" class="u2code-bab-toggle" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="yes"
							data-u2code-bab-module-switch
							data-u2code-bab-module-initial="<?php echo $isOn ? '1' : '0'; ?>"
							aria-describedby="<?php echo esc_attr( $id ); ?>-description"
							<?php checked( $isOn ); ?> />
						<label for="<?php echo esc_attr( $id ); ?>"><span class="screen-reader-text"><?php echo esc_html( $title ); ?></span></label>
					</div>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * A group heading: its name and how many of its modules are on.
	 *
	 * @param array $field Field definition: title, group, on, total.
	 */
	public function renderGroup( $field ): void {
		$total = isset( $field['total'] ) ? (int) $field['total'] : 0;
		?>
		<tr class="u2code-bab-module-group" data-u2code-bab-module-group="<?php echo esc_attr( isset( $field['group'] ) ? (string) $field['group'] : '' ); ?>">
			<td>
				<h3>
					<?php echo esc_html( isset( $field['title'] ) ? (string) $field['title'] : '' ); ?>
					<?php if ( $total > 0 ) : ?>
						<span class="u2code-bab-module-group__count" data-u2code-bab-module-group-count><?php echo esc_html( ( isset( $field['on'] ) ? (int) $field['on'] : 0 ) . ' / ' . $total ); ?></span>
					<?php endif; ?>
				</h3>
			</td>
		</tr>
		<?php
	}

	/**
	 * The module icons are small inline SVGs.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function iconTags(): array {
		$shape = array(
			'd'         => true,
			'fill'      => true,
			'fill-rule' => true,
			'clip-rule' => true,
		);

		return array(
			'svg'  => array(
				'xmlns'       => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path' => $shape,
		);
	}
}
