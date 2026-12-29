<?php
namespace U2Code\BuildABox\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Checks a product save request before any posted field is read: the nonce of the form that sent it and the right to
 * edit the product. WooCommerce checks the same nonces before its save actions run; this plugin checks them again
 * itself, so no handler depends on that order.
 */
final class ProductSaveGuard {

	/**
	 * Nonce field and action of the product form (meta boxes), then of variations saved over AJAX.
	 */
	const NONCES = array(
		'woocommerce_meta_nonce' => 'woocommerce_save_data',
		'security'               => 'save-variations',
	);

	/**
	 * Whether this request may save the product.
	 *
	 * @param int $productId Product being saved (for a variation, its parent).
	 */
	public static function allows( int $productId ): bool {
		if ( $productId <= 0 || ! current_user_can( 'edit_post', $productId ) ) {
			return false;
		}

		foreach ( self::NONCES as $field => $action ) {
			$nonce = isset( $_POST[ $field ] ) ? sanitize_key( wp_unslash( $_POST[ $field ] ) ) : '';

			if ( '' !== $nonce && false !== wp_verify_nonce( $nonce, $action ) ) {
				return true;
			}
		}

		return false;
	}
}
