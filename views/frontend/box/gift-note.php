<?php
/**
 * Gift note field on the box builder.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/gift-note.php
 *
 * @var array $args {
 *     @type string $name       Field name.
 *     @type string $value      Note to start with (when editing a box).
 *     @type int    $max_length Longest note allowed.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="u2code-bab-gift-note form-row">
	<label for="u2code-bab-gift-note"><?php esc_html_e( 'Gift note (optional)', 'u2code-build-a-box-for-woocommerce' ); ?></label>
	<textarea id="u2code-bab-gift-note" class="input-text" name="<?php echo esc_attr( $args['name'] ); ?>" rows="3" maxlength="<?php echo esc_attr( (string) $args['max_length'] ); ?>"
		aria-describedby="u2code-bab-gift-note-hint"><?php echo esc_textarea( $args['value'] ); ?></textarea>
	<span id="u2code-bab-gift-note-hint" class="u2code-bab-gift-note__hint">
		<?php
		/* translators: %d: maximum number of characters */
		echo esc_html( sprintf( __( 'Up to %d characters.', 'u2code-build-a-box-for-woocommerce' ), $args['max_length'] ) );
		?>
	</span>
</p>
