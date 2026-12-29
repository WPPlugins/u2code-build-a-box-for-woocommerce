<?php
/**
 * Grid layout: item cards, with a heading per category in boxes filled from categories or tags.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/box/layout-grid.php
 *
 * @var array $args {
 *     @type array    $items  Items for this page.
 *     @type array    $layout Layout values (LayoutSettings).
 *     @type callable $part   Prints another template part: $part( $key, $args ).
 *     @type bool     $inner  Only the items (a "Show more" page), without the list around them.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_group = null;

if ( empty( $args['inner'] ) ) {
	echo '<ul class="u2code-bab-items u2code-bab-items--grid">';
}

foreach ( $args['items'] as $u2code_bab_item ) {
	if ( '' !== $u2code_bab_item['group'] && $u2code_bab_item['group'] !== $u2code_bab_group && empty( $u2code_bab_item['group_seen'] ) ) {
		echo '<li class="u2code-bab-group" role="presentation" data-group="' . esc_attr( $u2code_bab_item['group_key'] ) . '"><h3 class="u2code-bab-group__title">' . esc_html( $u2code_bab_item['group'] ) . ' <span class="u2code-bab-group__count"></span></h3></li>';
	}

	$u2code_bab_group = $u2code_bab_item['group'];
	$args['part'](
		'frontend/box/item-card',
		array(
			'item'   => $u2code_bab_item,
			'layout' => $args['layout'],
			'part'   => $args['part'],
		)
	);
}

if ( empty( $args['inner'] ) ) {
	echo '</ul>';
}
