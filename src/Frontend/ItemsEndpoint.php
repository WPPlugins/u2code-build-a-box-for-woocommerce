<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Product\BoxProduct;
use WC_AJAX;

/**
 * "Show more" for large boxes: ?wc-ajax=u2code_bab_box_items&box=<id>&items_page=<n> returns the next page of items,
 * rendered with the same templates as the product page.
 *
 * A wc-ajax request runs in the storefront context with the shopper's session and login, so prices come out as on
 * page one (role prices, tax location, currency). It only reads, so it needs no nonce, and a nonce would go stale on
 * cached product pages anyway.
 */
class ItemsEndpoint {

	const ACTION = 'u2code_bab_box_items';

	public function __construct() {
		add_action( 'wc_ajax_' . self::ACTION, array( $this, 'respond' ) );
	}

	public static function url(): string {
		return WC_AJAX::get_endpoint( self::ACTION );
	}

	/**
	 * Only published boxes without a password, which anyone can open on the store.
	 *
	 * @param mixed $box Product.
	 */
	public static function canRead( $box ): bool {
		return $box instanceof BoxProduct && 'publish' === $box->get_status() && ! post_password_required( $box->get_id() ) && $box->is_purchasable();
	}

	public function respond(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only storefront request, see the class comment.
		$boxId = isset( $_GET['box'] ) ? absint( wp_unslash( $_GET['box'] ) ) : 0;
		$page  = isset( $_GET['items_page'] ) ? absint( wp_unslash( $_GET['items_page'] ) ) : 2;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$box = $boxId ? wc_get_product( $boxId ) : null;

		if ( ! self::canRead( $box ) ) {
			wp_send_json( array( 'message' => __( 'This box is not available.', 'u2code-build-a-box-for-woocommerce' ) ), 404 );
		}

		wp_send_json( ServiceContainer::instance()->get( AddToCartRenderer::class )->renderPage( $box, max( 2, $page ) ), 200 );
	}
}
