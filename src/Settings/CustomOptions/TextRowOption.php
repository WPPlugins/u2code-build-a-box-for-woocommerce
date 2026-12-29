<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * A text setting as a card row (title, description, input), for use inside a card. WooCommerce saves it like a
 * text field; the value is cleaned again here.
 */
class TextRowOption {

	const TYPE = 'u2code_bab_text_row';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::TYPE, array( $this, 'render' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
	}

	/**
	 * Plain text, one line.
	 *
	 * @param mixed $value     Value after WooCommerce's default cleaning.
	 * @param array $option    Field definition.
	 * @param mixed $raw_value Posted value.
	 *
	 * @return mixed
	 */
	public function sanitize( $value, $option, $raw_value ) {
		if ( ! isset( $option['type'] ) || self::TYPE !== $option['type'] ) {
			return $value;
		}

		return is_scalar( $raw_value ) ? sanitize_text_field( (string) $raw_value ) : '';
	}

	/**
	 * Render the row.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$id      = isset( $field['id'] ) ? (string) $field['id'] : '';
		$default = isset( $field['default'] ) ? (string) $field['default'] : '';
		$value   = (string) get_option( $id, $default );
		?>
		<div class="u2code-bab-settings-card__row u2code-bab-settings-card__row--text">
			<div class="u2code-bab-settings-card__text">
				<label class="u2code-bab-settings-card__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( isset( $field['title'] ) ? (string) $field['title'] : '' ); ?></label>
				<?php if ( ! empty( $field['desc'] ) ) : ?>
					<p class="u2code-bab-settings-card__desc" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( (string) $field['desc'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="u2code-bab-settings-card__control">
				<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $default ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-description" />
			</div>
		</div>
		<?php
	}
}
