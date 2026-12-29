<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * A yes/no setting shown as a toggle.
 */
class SwitchOption {

	const TYPE = 'u2code_bab_switch';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . static::TYPE, array( $this, 'render' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
	}

	/**
	 * Store yes or no; an unticked box posts nothing.
	 *
	 * @param mixed $value     Value after WooCommerce's default cleaning.
	 * @param array $option    Field definition.
	 * @param mixed $raw_value Posted value.
	 *
	 * @return mixed
	 */
	public function sanitize( $value, $option, $raw_value ) {
		if ( ! isset( $option['type'] ) || static::TYPE !== $option['type'] ) {
			return $value;
		}

		return ( 'yes' === $raw_value || '1' === $raw_value ) ? 'yes' : 'no';
	}

	/**
	 * Render the field row.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$id      = isset( $field['id'] ) ? (string) $field['id'] : '';
		$default = isset( $field['default'] ) ? (string) $field['default'] : 'no';
		$checked = 'yes' === get_option( $id, $default );
		?>
		<tr class="u2code-bab-switch-row">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( isset( $field['title'] ) ? $field['title'] : '' ); ?></label>
			</th>
			<td class="forminp">
				<label class="u2code-bab-switch">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="yes" <?php checked( $checked ); ?> />
					<span class="u2code-bab-switch__track" aria-hidden="true"></span>
				</label>
				<?php if ( ! empty( $field['desc'] ) ) : ?>
					<p class="description"><?php echo esc_html( $field['desc'] ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
}
