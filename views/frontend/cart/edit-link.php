<?php
/**
 * "Edit box" link under a box in the classic cart.
 *
 * Override in your theme: yourtheme/u2code-build-a-box/frontend/cart/edit-link.php
 *
 * @var array $args {
 *     @type string $url Edit URL.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="u2code-bab-edit-link" href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'Edit box', 'u2code-build-a-box-for-woocommerce' ); ?></a>
