<?php
/**
 * List layout: a table in the store's default look (collapsed borders, start-aligned headers, no column lines).
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/layout-list.php
 *
 * @var array $args {
 *     @type array    $items  Items for this page.
 *     @type array    $layout Layout values (LayoutSettings).
 *     @type callable $part   Prints another template part: $part( $key, $args ).
 *     @type bool     $inner  Only the rows (a "Show more" page), without the table around them.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_columns = 2 + ( 'none' !== $args['layout']['image_ratio'] ? 1 : 0 ) + ( 'show' === $args['layout']['item_prices'] ? 1 : 0 );
$u2code_bab_group   = null;

if ( empty( $args['inner'] ) ) :
	?>
	<table class="u2code-bab-table">
		<thead>
			<tr>
				<th class="u2code-bab-table__item" colspan="<?php echo esc_attr( (string) ( 'none' !== $args['layout']['image_ratio'] ? 2 : 1 ) ); ?>"><?php esc_html_e( 'Item', 'u2code-build-a-box-for-woocommerce' ); ?></th>
				<?php if ( 'show' === $args['layout']['item_prices'] ) : ?>
					<th class="u2code-bab-table__price"><?php esc_html_e( 'Price', 'u2code-build-a-box-for-woocommerce' ); ?></th>
				<?php endif; ?>
				<th class="u2code-bab-table__qty"><?php esc_html_e( 'Quantity', 'u2code-build-a-box-for-woocommerce' ); ?></th>
			</tr>
		</thead>
		<tbody class="u2code-bab-items u2code-bab-items--list">
	<?php
endif;

foreach ( $args['items'] as $u2code_bab_item ) {
	if ( '' !== $u2code_bab_item['group'] && $u2code_bab_item['group'] !== $u2code_bab_group && empty( $u2code_bab_item['group_seen'] ) ) {
		echo '<tr class="u2code-bab-group" data-group="' . esc_attr( $u2code_bab_item['group_key'] ) . '"><th scope="colgroup" colspan="' . esc_attr( (string) $u2code_bab_columns ) . '">' . esc_html( $u2code_bab_item['group'] ) . ' <span class="u2code-bab-group__count"></span></th></tr>';
	}

	$u2code_bab_group = $u2code_bab_item['group'];
	$args['part'](
		'frontend/box/item-row',
		array(
			'item'   => $u2code_bab_item,
			'layout' => $args['layout'],
			'part'   => $args['part'],
		)
	);
}

if ( empty( $args['inner'] ) ) :
	?>
		</tbody>
	</table>
	<?php
endif;
