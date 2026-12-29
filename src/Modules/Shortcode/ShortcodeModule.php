<?php
namespace U2Code\BuildABox\Modules\Shortcode;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Frontend\AddToCartRenderer;
use U2Code\BuildABox\Frontend\Assets;
use U2Code\BuildABox\Frontend\ItemsEndpoint;
use U2Code\BuildABox\Modules\AbstractModule;

/**
 * [u2code_bab_box id="123"] puts a box builder on any page or post. The form posts back to that page.
 */
class ShortcodeModule extends AbstractModule {

	const TAG = 'u2code_bab_box';

	public function getSlug(): string {
		return 'shortcode';
	}

	public function getName(): string {
		return __( 'Shortcode', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getDescription(): string {
		/* translators: %s: shortcode example */
		return sprintf( __( 'Put a box builder on any page with %s.', 'u2code-build-a-box-for-woocommerce' ), '[u2code_bab_box id="123"]' );
	}

	public function run(): void {
		add_shortcode( self::TAG, array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Load styles and the builder early on pages whose content has the shortcode (classic themes print late styles
	 * in the footer otherwise).
	 */
	public function enqueue(): void {
		$post = get_post();

		if ( $post && has_shortcode( (string) $post->post_content, self::TAG ) ) {
			ServiceContainer::instance()->get( Assets::class )->enqueue( true );
		}
	}

	/**
	 * The builder for a published box; nothing for anything else.
	 *
	 * @param array|string $atts Attributes.
	 */
	public function render( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, self::TAG );
		$box  = wc_get_product( absint( $atts['id'] ) );

		if ( ! ItemsEndpoint::canRead( $box ) ) {
			return '';
		}

		// Other plugins' add-to-cart hooks inside the form read the global product, as on a product page.
		$previous = isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof \WC_Product ? $GLOBALS['product']->get_id() : 0;
		wc_setup_product_data( $box->get_id() );

		ob_start();

		echo '<div class="woocommerce u2code-bab-shortcode">';

		if ( function_exists( 'woocommerce_output_all_notices' ) && ! is_woocommerce() && ! is_cart() && ! is_checkout() ) {
			woocommerce_output_all_notices();
		}

		ServiceContainer::instance()->get( AddToCartRenderer::class )->renderBox( $box, array( 'action' => (string) get_permalink() ) );
		echo '</div>';

		if ( $previous ) {
			wc_setup_product_data( $previous );
		} else {
			unset( $GLOBALS['product'] );
		}

		return (string) ob_get_clean();
	}
}
