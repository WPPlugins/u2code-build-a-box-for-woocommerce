<?php
/**
 * One item in the list layout.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/item-row.php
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
<tr class="u2code-bab-item u2code-bab-row<?php echo $u2code_bab_item['available'] ? '' : ' is-unavailable'; ?><?php echo $u2code_bab_item['value'] > 0 ? ' is-chosen' : ''; ?>"
	data-name="<?php echo esc_attr( $u2code_bab_item['name'] ); ?>"
	data-item="<?php echo esc_attr( (string) $u2code_bab_item['id'] ); ?>"
	data-group="<?php echo esc_attr( isset( $u2code_bab_item['group_key'] ) ? $u2code_bab_item['group_key'] : '' ); ?>"
	data-price="<?php echo esc_attr( (string) $u2code_bab_item['price'] ); ?>"
	data-base-price="<?php echo esc_attr( (string) ( isset( $u2code_bab_item['base_price'] ) ? $u2code_bab_item['base_price'] : $u2code_bab_item['price'] ) ); ?>">
	<?php if ( 'none' !== $args['layout']['image_ratio'] ) : ?>
		<td class="u2code-bab-table__image"><?php echo wp_kses_post( $u2code_bab_item['image'] ); ?></td>
	<?php endif; ?>
	<td class="u2code-bab-table__item">
		<span class="u2code-bab-row__name"><?php echo esc_html( $u2code_bab_item['name'] ); ?></span>
		<?php if ( 'show' === $args['layout']['short_description'] && '' !== $u2code_bab_item['description'] ) : ?>
			<div class="u2code-bab-row__description"><?php echo wp_kses_post( $u2code_bab_item['description'] ); ?></div>
		<?php endif; ?>
		<?php if ( $u2code_bab_item['min'] > 0 ) : ?>
			<span class="u2code-bab-required">
				<?php
				/* translators: %d: minimum quantity */
				echo esc_html( sprintf( __( 'At least %d in every box', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['min'] ) );
				?>
			</span>
		<?php endif; ?>
		<?php echo wp_kses_post( $u2code_bab_item['stock_html'] ); ?>
	</td>
	<?php if ( 'show' === $args['layout']['item_prices'] ) : ?>
		<td class="u2code-bab-table__price price"><?php echo wp_kses_post( $u2code_bab_item['price_html'] ); ?></td>
	<?php endif; ?>
	<td class="u2code-bab-table__qty">
		<?php
		$args['part'](
			'frontend/box/quantity',
			array(
				'item'    => $u2code_bab_item,
				'control' => 'stepper',
			)
		);
		?>
	</td>
</tr>
