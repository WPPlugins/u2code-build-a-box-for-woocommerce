<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * What items inside a fixed-price box show in place of a price: a label (such as "Included") or nothing, with a
 * small cart preview that follows the choice as it is typed. One option holds it: the label, or '' for nothing.
 */
class IncludedLabelOption {

	const TYPE = 'u2code_bab_included_label';

	/**
	 * The posted choice: label or none. Read with the label; not an option of its own.
	 */
	const MODE_FIELD = 'u2code_bab_included_label_mode';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::TYPE, array( $this, 'render' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize' ), 10, 3 );
	}

	/**
	 * The label as typed, '' for "Nothing", or the default when "A label" is chosen with an empty field.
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

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the settings nonce before saving.
		$mode = isset( $_POST[ self::MODE_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::MODE_FIELD ] ) ) : 'label';

		if ( 'none' === $mode ) {
			return '';
		}

		// sanitize_text_field() keeps form feeds and other control characters: a label never needs them.
		$label = is_scalar( $raw_value ) ? trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', sanitize_text_field( (string) $raw_value ) ) ) : '';

		return '' === $label && isset( $option['default'] ) ? (string) $option['default'] : $label;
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
		$none    = '' === $value;
		$shown   = $none ? $default : $value;
		$choices = array(
			'label' => __( 'A label', 'u2code-build-a-box-for-woocommerce' ),
			'none'  => __( 'Nothing', 'u2code-build-a-box-for-woocommerce' ),
		);
		?>
		<div class="u2code-bab-settings-card__row u2code-bab-included-label" data-u2code-bab-included>
			<div class="u2code-bab-settings-card__text">
				<span class="u2code-bab-settings-card__label" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( isset( $field['title'] ) ? (string) $field['title'] : '' ); ?></span>
				<?php if ( ! empty( $field['desc'] ) ) : ?>
					<p class="u2code-bab-settings-card__desc" id="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_html( (string) $field['desc'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="u2code-bab-included-label__control">
				<div class="u2code-bab-included-label__choices" role="radiogroup" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
					<?php foreach ( $choices as $mode => $text ) : ?>
						<label class="u2code-bab-included-label__choice">
							<input type="radio" name="<?php echo esc_attr( self::MODE_FIELD ); ?>" value="<?php echo esc_attr( $mode ); ?>" <?php checked( 'none' === $mode ? $none : ! $none ); ?> />
							<span><?php echo esc_html( $text ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<input type="text" class="u2code-bab-included-label__input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $shown ); ?>" placeholder="<?php echo esc_attr( $default ); ?>" maxlength="40"
					aria-labelledby="<?php echo esc_attr( $id ); ?>-title" aria-describedby="<?php echo esc_attr( $id ); ?>-description"<?php echo $none ? ' hidden' : ''; ?> />
			</div>
			<div class="u2code-bab-included-label__preview" aria-hidden="true">
				<span class="u2code-bab-included-label__caption"><?php esc_html_e( 'In the cart', 'u2code-build-a-box-for-woocommerce' ); ?></span>
				<div class="u2code-bab-included-label__line is-box">
					<span><?php esc_html_e( 'Beer box', 'u2code-build-a-box-for-woocommerce' ); ?></span>
					<span><?php echo wp_kses_post( wc_price( 18 ) ); ?></span>
				</div>
				<?php foreach ( array( __( 'Pale Ale', 'u2code-build-a-box-for-woocommerce' ), __( 'Oatmeal Stout', 'u2code-build-a-box-for-woocommerce' ) ) as $item ) : ?>
					<div class="u2code-bab-included-label__line">
						<span><?php echo esc_html( $item ); ?> <span class="u2code-bab-included-label__qty">&times; 3</span></span>
						<span class="u2code-bab-included-label__value" data-u2code-bab-included-value data-default="<?php echo esc_attr( $default ); ?>"><?php echo esc_html( $none ? '' : $shown ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
