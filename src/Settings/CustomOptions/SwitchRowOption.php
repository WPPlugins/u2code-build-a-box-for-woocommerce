<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * A yes/no setting as a compact row (switch with On/Off, title, description) for use inside a card, instead of a
 * row of the WooCommerce settings table. Saved like SwitchOption: "yes" or "no".
 */
class SwitchRowOption extends SwitchOption {

	const TYPE = 'u2code_bab_switch_row';

	/**
	 * Render the row.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$id      = isset( $field['id'] ) ? (string) $field['id'] : '';
		$default = isset( $field['default'] ) ? (string) $field['default'] : 'no';

		self::renderRow(
			array(
				'name'    => $id,
				'title'   => isset( $field['title'] ) ? (string) $field['title'] : '',
				'desc'    => isset( $field['desc'] ) ? (string) $field['desc'] : '',
				'checked' => 'yes' === get_option( $id, $default ),
			)
		);
	}

	/**
	 * The row markup, also used by cards that draw the switches of their own saved-only fields.
	 *
	 * @param array{name: string, title: string, desc: string, checked: bool} $row Row.
	 */
	public static function renderRow( array $row ): void {
		$name = (string) $row['name'];
		?>
		<div class="u2code-bab-settings-card__row">
			<div class="u2code-bab-settings-card__switch">
				<input type="checkbox" class="u2code-bab-toggle" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( ! empty( $row['checked'] ) ); ?> />
				<label for="<?php echo esc_attr( $name ); ?>">
					<span data-u2code-bab-on><?php esc_html_e( 'On', 'u2code-build-a-box-for-woocommerce' ); ?></span>
					<span data-u2code-bab-off><?php esc_html_e( 'Off', 'u2code-build-a-box-for-woocommerce' ); ?></span>
				</label>
			</div>
			<div class="u2code-bab-settings-card__text">
				<label class="u2code-bab-settings-card__label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( (string) $row['title'] ); ?></label>
				<?php if ( ! empty( $row['desc'] ) ) : ?>
					<p class="u2code-bab-settings-card__desc"><?php echo esc_html( (string) $row['desc'] ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
