<?php
namespace U2Code\BuildABox\Cart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Frontend\Assets;

/**
 * Loads the cart filter script (and the box styles) only where the Cart, Checkout or Mini-Cart block renders.
 */
class BlocksAssets {

	const SCRIPT_HANDLE = 'u2code-bab-cart-filters';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register' ), 5 );

		foreach ( array( 'woocommerce/cart', 'woocommerce/checkout', 'woocommerce/mini-cart' ) as $block ) {
			add_filter( 'render_block_' . $block, array( $this, 'enqueue' ) );
		}
	}

	/**
	 * Register early, so WooCommerce knows the script and its dependency before any block renders.
	 */
	public function register(): void {
		$files = ServiceContainer::instance()->get( FileManager::class );
		$meta  = $files->scriptMeta( 'blocks/cart-filters' );

		wp_register_script(
			self::SCRIPT_HANDLE,
			$files->assetUrl( 'build/blocks/cart-filters.js' ),
			array_unique( array_merge( $meta['dependencies'], array( 'wc-blocks-checkout' ) ) ),
			$meta['version'],
			true
		);
	}

	/**
	 * Enqueue on render; returns the block output unchanged.
	 *
	 * @param string $content Block HTML.
	 *
	 * @return string
	 */
	public function enqueue( $content ) {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'enqueued' ) ) {
			if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
				$this->register();
			}

			wp_enqueue_script( self::SCRIPT_HANDLE );
			ServiceContainer::instance()->get( Assets::class )->enqueue();
		}

		return $content;
	}
}
