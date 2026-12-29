<?php
/**
 * Box summary: the count and, for boxes priced per item, the running total. On phones it can stay at the bottom of
 * the screen while the shopper scrolls through the items.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/summary.php
 *
 * @var array $args {
 *     @type bool   $per_item   Priced per item.
 *     @type bool   $show_total Show the running total (always for boxes priced per item).
 *     @type string $total    Initial total (HTML), for boxes priced per item.
 *     @type string $count    Initial count text.
 *     @type string $add      Add button text.
 *     @type bool   $sticky   Stays at the bottom of the screen on phones.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="u2code-bab-summary<?php echo $args['sticky'] ? ' u2code-bab-summary--sticky' : ''; ?>">
	<p class="u2code-bab-summary__count" aria-hidden="true"><?php echo esc_html( $args['count'] ); ?></p>
	<?php if ( $args['per_item'] || ! empty( $args['show_total'] ) ) : ?>
		<p class="u2code-bab-total">
			<span class="u2code-bab-total__label"><?php esc_html_e( 'Box total:', 'u2code-build-a-box-for-woocommerce' ); ?></span>
			<span class="u2code-bab-total__amount"><?php echo wp_kses_post( $args['total'] ); ?></span>
		</p>
	<?php endif; ?>
	<button type="button" class="u2code-bab-summary__add button alt<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" data-u2code-bab-js hidden><?php echo esc_html( $args['add'] ); ?></button>
</div>
