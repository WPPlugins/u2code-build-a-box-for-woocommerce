<?php
/**
 * Box status: how many items are chosen, a bar or slots, and what is still needed.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/status.php
 *
 * @var array $args {
 *     @type string $counter   text, bar or slots.
 *     @type string $count     Initial count text.
 *     @type string $message   Initial message.
 *     @type float  $progress  Initial bar width, 0 to 100.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="u2code-bab-status u2code-bab-status--<?php echo esc_attr( $args['counter'] ); ?>">
	<p class="u2code-bab-status__count"><?php echo esc_html( $args['count'] ); ?></p>
	<?php if ( 'bar' === $args['counter'] ) : ?>
		<div class="u2code-bab-progress" aria-hidden="true"><span class="u2code-bab-progress__bar" style="width: <?php echo esc_attr( (string) round( $args['progress'], 2 ) ); ?>%"></span></div>
	<?php elseif ( 'slots' === $args['counter'] ) : ?>
		<div class="u2code-bab-slots" aria-hidden="true"></div>
	<?php endif; ?>
	<p class="u2code-bab-status__message" role="status" aria-live="polite"><?php echo esc_html( $args['message'] ); ?></p>
</div>
