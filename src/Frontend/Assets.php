<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;

/**
 * Frontend styles: only where a box form renders, and on cart, checkout and account pages when boxes are involved.
 */
class Assets {

	const STYLE_HANDLE = 'u2code-bab-frontend';

	const SCRIPT_HANDLE = 'u2code-bab-builder';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybeEnqueueForCart' ), 20 );
	}

	/**
	 * Box styles, and with $builder the builder script.
	 *
	 * @param bool $builder Also load the builder script (product page, shortcode).
	 */
	public function enqueue( bool $builder = false ): void {
		$files = ServiceContainer::instance()->get( FileManager::class );

		if ( ! wp_style_is( self::STYLE_HANDLE, 'enqueued' ) ) {
			wp_enqueue_style( self::STYLE_HANDLE, $files->assetUrl( 'frontend/box.css' ), array(), U2CODE_BAB_VERSION );

			// The Cart and Checkout blocks show the label of items in a fixed-price box from this.
			wp_add_inline_style( self::STYLE_HANDLE, ':root{--u2code-bab-included:' . self::cssString( (string) get_option( Options::CHILD_PRICE_LABEL, __( 'Included', 'u2code-build-a-box-for-woocommerce' ) ) ) . '}' );
		}

		if ( $builder && ! wp_script_is( self::SCRIPT_HANDLE, 'enqueued' ) ) {
			$meta = $files->scriptMeta( 'frontend/builder' );

			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				$files->assetUrl( 'build/frontend/builder.js' ),
				$meta['dependencies'],
				$meta['version'],
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Text as a CSS string: quoted, with every character that is not a letter, a digit or a space written as a CSS
	 * code point escape ("\21 " for "!"). Quotes, backslashes, angle brackets, line breaks, form feeds and every other
	 * control character are escaped too, so no saved text can end the string or the declaration.
	 *
	 * @param string $text Text.
	 */
	public static function cssString( string $text ): string {
		$escaped = preg_replace_callback(
			'/[^\p{L}\p{N} ]/u',
			static function ( array $match ): string {
				return '\\' . dechex( self::codePoint( $match[0] ) ) . ' ';
			},
			wp_check_invalid_utf8( $text )
		);

		return '"' . ( is_string( $escaped ) ? $escaped : '' ) . '"';
	}

	/**
	 * Unicode code point of one UTF-8 character (no mbstring needed).
	 *
	 * @param string $char One character, valid UTF-8.
	 */
	private static function codePoint( string $char ): int {
		$bytes = array_values( (array) unpack( 'C*', $char ) );

		switch ( count( $bytes ) ) {
			case 1:
				return $bytes[0];
			case 2:
				return ( ( $bytes[0] & 0x1F ) << 6 ) | ( $bytes[1] & 0x3F );
			case 3:
				return ( ( $bytes[0] & 0x0F ) << 12 ) | ( ( $bytes[1] & 0x3F ) << 6 ) | ( $bytes[2] & 0x3F );
			default:
				return ( ( $bytes[0] & 0x07 ) << 18 ) | ( ( $bytes[1] & 0x3F ) << 12 ) | ( ( $bytes[2] & 0x3F ) << 6 ) | ( $bytes[3] & 0x3F );
		}
	}

	public function maybeEnqueueForCart(): void {
		if ( ! function_exists( 'is_cart' ) ) {
			return;
		}

		if ( is_product() ) {
			$product = wc_get_product( get_queried_object_id() );

			if ( $product && \U2Code\BuildABox\Product\BoxProduct::TYPE === $product->get_type() ) {
				$this->enqueue( true );
			}

			return;
		}

		if ( is_account_page() || ( ( is_cart() || is_checkout() ) && $this->cartHasBoxes() ) ) {
			$this->enqueue();
		}
	}

	private function cartHasBoxes(): bool {
		if ( ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart_contents() as $item ) {
			if ( CartItems::isBox( $item ) ) {
				return true;
			}
		}

		return false;
	}
}
