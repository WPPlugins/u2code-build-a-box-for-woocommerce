<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;

/**
 * Where the builder sits on the product page. By default it is the add-to-cart form, in the summary column next to
 * the product image, where most themes have room for three or four cards in a row. With the layout position "wide"
 * it moves under the image and summary, across the whole content width, and the summary points down to it.
 *
 * Classic themes: the add-to-cart template moves from woocommerce_single_product_summary to
 * woocommerce_after_single_product_summary. Block themes: the Add to Cart form block's output moves to just before
 * the Product Details block, when the template has one (otherwise the builder stays where it is).
 */
class BuilderPlacement {

	const ANCHOR = 'u2code-bab-builder';

	/**
	 * Builder HTML from a block template, waiting for the Product Details block.
	 *
	 * @var string|null
	 */
	private $held = null;

	public function __construct() {
		add_action( 'wp', array( $this, 'setup' ) );
	}

	public function setup(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$box = wc_get_product( get_queried_object_id() );

		if ( ! $box instanceof BoxProduct || 'wide' !== LayoutSettings::forBox( $box )['position'] ) {
			return;
		}

		// Block themes: WooCommerce also fires the classic product hooks inside block templates (for compatibility),
		// so only one of the two ways may run, or the builder would show twice.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'hold' ) );
			add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'hold' ) );
			add_filter( 'render_block_woocommerce/product-details', array( $this, 'release' ) );

			return;
		}

		if ( false !== has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart' ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
			add_action( 'woocommerce_single_product_summary', array( $this, 'printPointer' ), 30 );
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'printWide' ), 5 );
		}
	}

	/**
	 * Classic: the builder, full width, before the product tabs.
	 */
	public function printWide(): void {
		echo '<div class="u2code-bab-wide" id="' . esc_attr( self::ANCHOR ) . '">';
		woocommerce_template_single_add_to_cart();
		echo '</div>';
	}

	public function printPointer(): void {
		echo wp_kses_post( $this->pointer() );
	}

	/**
	 * Block themes: keep the form's output for the Product Details block, and leave a pointer in its place.
	 *
	 * @param string $content Block output.
	 */
	public function hold( $content ) {
		if ( null !== $this->held || ! $this->templateHasProductDetails() ) {
			return $content;
		}

		$this->held = (string) $content;

		return $this->pointer();
	}

	/**
	 * Block themes: the builder, full width, right before the product details.
	 *
	 * @param string $content Block output.
	 */
	public function release( $content ) {
		if ( null === $this->held ) {
			return $content;
		}

		$builder    = '<div class="u2code-bab-wide alignwide" id="' . esc_attr( self::ANCHOR ) . '">' . $this->held . '</div>';
		$this->held = null;

		return $builder . $content;
	}

	private function pointer(): string {
		return '<p class="u2code-bab-pointer"><a href="#' . esc_attr( self::ANCHOR ) . '">' . esc_html__( 'Choose the items for your box below', 'u2code-build-a-box-for-woocommerce' ) . '</a></p>';
	}

	/**
	 * Whether the block template being rendered has a Product Details block to place the builder before.
	 */
	private function templateHasProductDetails(): bool {
		global $_wp_current_template_content;

		return is_string( $_wp_current_template_content ) && false !== strpos( $_wp_current_template_content, '<!-- wp:woocommerce/product-details' );
	}
}
