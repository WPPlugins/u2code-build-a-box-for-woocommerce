<?php
/**
 * Box builder on the product page.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/add-to-cart/box.php
 *
 * Without JavaScript the number inputs post as they are and the server validates the box. The builder script adds
 * steppers, the live counter and the running total on top of the same markup.
 *
 * @var array $args {
 *     @type \U2Code\BuildABox\Product\BoxProduct $product
 *     @type array       $layout    Layout values (LayoutSettings).
 *     @type array       $items     Items of the first page.
 *     @type array|null  $more      "Show more": url and next page, when the box has more items than one page.
 *     @type bool        $per_item  Priced per item.
 *     @type string      $size_text "Choose 6 items."
 *     @type array       $extras    Discount and fee lines (HTML).
 *     @type array       $status    Arguments for frontend/box/status.
 *     @type array       $summary   Arguments for frontend/box/summary.
 *     @type array       $config    Settings for the builder script.
 *     @type string      $style     CSS custom properties for this box.
 *     @type string[]    $classes   Form classes.
 *     @type callable    $part      Prints another template part: $part( $key, $args ).
 *     @type string      $action    Form action.
 *     @type int         $quantity  Number of boxes to start with.
 *     @type array       $hidden    Extra hidden fields (name => value), such as the cart line being edited.
 *     @type string      $button    Add button text that replaces the layout's (for example "Update box"), or empty.
 *     @type bool        $preview   Rendered for the customizer preview (WooCommerce's form hooks are not fired).
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_product = $args['product'];
$u2code_bab_part    = $args['part'];
// The customizer preview renders a sample box that other plugins cannot load: their form hooks stay out of it.
$u2code_bab_hooks = empty( $args['preview'] );

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's standard add-to-cart form hooks, fired so other plugins can add fields.
$u2code_bab_hooks && do_action( 'woocommerce_before_add_to_cart_form' );
?>
<form class="cart u2code-bab-form <?php echo esc_attr( implode( ' ', $args['classes'] ) ); ?>"
	action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $args['action'] ) ); ?>"
	method="post" enctype="multipart/form-data"
	style="<?php echo esc_attr( $args['style'] ); ?>"
	data-u2code-bab="<?php echo esc_attr( wp_json_encode( $args['config'] ) ); ?>">

	<div class="u2code-bab-intro">
		<p class="u2code-bab-size"><?php echo esc_html( $args['size_text'] ); ?></p>
		<?php if ( $args['extras'] ) : ?>
			<ul class="u2code-bab-extras">
				<?php foreach ( $args['extras'] as $u2code_bab_extra ) : ?>
					<li><?php echo wp_kses_post( $u2code_bab_extra ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<?php do_action( 'u2code_bab/builder/before_items', $u2code_bab_product, $args ); ?>

	<?php $u2code_bab_part( 'frontend/box/status', $args['status'] ); ?>

	<?php
	$u2code_bab_part(
		'list' === $args['layout']['layout'] ? 'frontend/box/layout-list' : 'frontend/box/layout-grid',
		array(
			'items'  => $args['items'],
			'layout' => $args['layout'],
			'part'   => $u2code_bab_part,
		)
	);
	?>

	<div class="u2code-bab-tools">
		<?php if ( $args['more'] ) : ?>
			<button type="button" class="u2code-bab-more button" data-u2code-bab-js hidden
				data-url="<?php echo esc_url( $args['more']['url'] ); ?>"
				data-box="<?php echo esc_attr( (string) $args['more']['box'] ); ?>"
				data-page="<?php echo esc_attr( (string) $args['more']['page'] ); ?>"><?php esc_html_e( 'Show more items', 'u2code-build-a-box-for-woocommerce' ); ?></button>
		<?php endif; ?>
		<button type="button" class="u2code-bab-reset" data-u2code-bab-js hidden><?php esc_html_e( 'Start over', 'u2code-build-a-box-for-woocommerce' ); ?></button>
	</div>

	<?php do_action( 'u2code_bab/builder/before_add_button', $u2code_bab_product, $args ); ?>

	<?php $u2code_bab_hooks && do_action( 'woocommerce_before_add_to_cart_button' ); ?>

	<?php $u2code_bab_part( 'frontend/box/summary', $args['summary'] ); ?>

	<div class="u2code-bab-actions">
		<?php
		$u2code_bab_hooks && do_action( 'woocommerce_before_add_to_cart_quantity' );

		woocommerce_quantity_input(
			array(
				'min_value'   => 1,
				'max_value'   => $u2code_bab_product->get_max_purchase_quantity(),
				'input_value' => $args['quantity'],
			),
			$u2code_bab_product
		);

		$u2code_bab_hooks && do_action( 'woocommerce_after_add_to_cart_quantity' );
		?>
		<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $u2code_bab_product->get_id() ); ?>" class="single_add_to_cart_button button alt<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>"><?php echo esc_html( '' !== $args['button'] ? $args['button'] : $args['layout']['label_add'] ); ?></button>
	</div>

	<?php foreach ( $args['hidden'] as $u2code_bab_name => $u2code_bab_value ) : ?>
		<input type="hidden" name="<?php echo esc_attr( $u2code_bab_name ); ?>" value="<?php echo esc_attr( $u2code_bab_value ); ?>" />
	<?php endforeach; ?>

	<?php $u2code_bab_hooks && do_action( 'woocommerce_after_add_to_cart_button' ); ?>
</form>
<?php
$u2code_bab_hooks && do_action( 'woocommerce_after_add_to_cart_form' );
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
