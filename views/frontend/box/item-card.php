<?php
/**
 * One item in the grid layout.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/item-card.php
 *
 * @var array $args {
 *     @type array    $item   Item: id, name, image, price, price_html, stock_html, description, min, max, value, available.
 *     @type array    $layout Layout values (LayoutSettings).
 *     @type callable $part   Prints another template part: $part( $key, $args ).
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_item = $args['item'];
?>
<li class="u2code-bab-item u2code-bab-card<?php echo $u2code_bab_item['available'] ? '' : ' is-unavailable'; ?><?php echo $u2code_bab_item['value'] > 0 ? ' is-chosen' : ''; ?>"
	data-name="<?php echo esc_attr( $u2code_bab_item['name'] ); ?>"
	data-item="<?php echo esc_attr( (string) $u2code_bab_item['id'] ); ?>"
	data-group="<?php echo esc_attr( isset( $u2code_bab_item['group_key'] ) ? $u2code_bab_item['group_key'] : '' ); ?>"
	data-price="<?php echo esc_attr( (string) $u2code_bab_item['price'] ); ?>"
	data-base-price="<?php echo esc_attr( (string) ( isset( $u2code_bab_item['base_price'] ) ? $u2code_bab_item['base_price'] : $u2code_bab_item['price'] ) ); ?>">
	<?php if ( 'none' !== $args['layout']['image_ratio'] && '' !== $u2code_bab_item['image'] ) : ?>
		<div class="u2code-bab-card__image"><?php echo wp_kses_post( $u2code_bab_item['image'] ); ?><span class="u2code-bab-item__count" aria-hidden="true"><?php echo $u2code_bab_item['value'] > 0 ? esc_html( (string) $u2code_bab_item['value'] ) : ''; ?></span></div>
	<?php endif; ?>
	<div class="u2code-bab-card__body">
		<p class="u2code-bab-card__name"><?php echo esc_html( $u2code_bab_item['name'] ); ?></p>
		<?php if ( 'show' === $args['layout']['short_description'] && '' !== $u2code_bab_item['description'] ) : ?>
			<div class="u2code-bab-card__description"><?php echo wp_kses_post( $u2code_bab_item['description'] ); ?></div>
		<?php endif; ?>
		<?php if ( 'show' === $args['layout']['item_prices'] ) : ?>
			<p class="u2code-bab-card__price price"><?php echo wp_kses_post( $u2code_bab_item['price_html'] ); ?></p>
		<?php endif; ?>
		<?php if ( $u2code_bab_item['min'] > 0 ) : ?>
			<p class="u2code-bab-required">
				<?php
				/* translators: %d: minimum quantity */
				echo esc_html( sprintf( __( 'At least %d in every box', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['min'] ) );
				?>
			</p>
		<?php endif; ?>
		<?php echo wp_kses_post( $u2code_bab_item['stock_html'] ); ?>
	</div>
	<?php
	$args['part'](
		'frontend/box/quantity',
		array(
			'item'    => $u2code_bab_item,
			'control' => $args['layout']['control'],
		)
	);
	?>
</li>
