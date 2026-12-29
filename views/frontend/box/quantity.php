<?php
/**
 * Quantity of one item: a number input that posts without JavaScript, with plus and minus buttons the script reveals.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/quantity.php
 *
 * @var array $args {
 *     @type array  $item    Item: id, name, min, max, value, available.
 *     @type string $control stepper or tap.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_item  = $args['item'];
$u2code_bab_field = 'u2code_bab_qty_' . $u2code_bab_item['id'];
?>
<div class="u2code-bab-quantity">
	<button type="button" class="u2code-bab-step u2code-bab-step--minus" data-u2code-bab-js hidden
		aria-controls="<?php echo esc_attr( $u2code_bab_field ); ?>"
		aria-label="<?php echo esc_attr( sprintf( /* translators: %s: item name */ __( 'Remove one %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>">&minus;</button>
	<label class="screen-reader-text" for="<?php echo esc_attr( $u2code_bab_field ); ?>">
		<?php echo esc_html( sprintf( /* translators: %s: item name */ __( '%s quantity', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>
	</label>
	<input type="number" class="input-text qty text u2code-bab-qty" step="1" inputmode="numeric"
		id="<?php echo esc_attr( $u2code_bab_field ); ?>"
		name="u2code_bab_qty[<?php echo esc_attr( $u2code_bab_item['id'] ); ?>]"
		value="<?php echo esc_attr( $u2code_bab_item['value'] ); ?>"
		min="<?php echo esc_attr( $u2code_bab_item['min'] ); ?>"
		<?php echo '' !== $u2code_bab_item['max'] ? 'max="' . esc_attr( $u2code_bab_item['max'] ) . '"' : ''; ?>
		<?php disabled( ! $u2code_bab_item['available'] ); ?> />
	<button type="button" class="u2code-bab-step u2code-bab-step--plus" data-u2code-bab-js hidden
		aria-controls="<?php echo esc_attr( $u2code_bab_field ); ?>"
		aria-label="<?php echo esc_attr( sprintf( /* translators: %s: item name */ __( 'Add one %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>">
		<?php if ( 'tap' === $args['control'] ) : ?>
			<span class="u2code-bab-step__label"><?php esc_html_e( 'Add', 'u2code-build-a-box-for-woocommerce' ); ?></span>
		<?php else : ?>
			+
		<?php endif; ?>
	</button>
</div>
