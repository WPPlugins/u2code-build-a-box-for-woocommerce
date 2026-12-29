<?php
namespace U2Code\BuildABox\Modules\EditInCart;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\AbstractModule;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * "Edit box" from the cart: the box's product page opens with the builder filled in as the box was, and saving
 * replaces the line in the cart. In the Cart and Checkout blocks and the Mini-Cart the box name links there.
 */
class EditInCartModule extends AbstractModule {

	const QUERY_ARG = 'u2code_bab_edit';

	const FIELD = 'u2code_bab_edit';

	/**
	 * Cart key of the line taken out for the edited box, until the new box is in the cart.
	 *
	 * @var string|null
	 */
	private $replacing = null;

	public function getSlug(): string {
		return 'edit-in-cart';
	}

	public function getName(): string {
		return __( 'Edit box in cart', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getDescription(): string {
		return __( 'An "Edit box" link in the cart opens the box with its items chosen, so shoppers can change it without starting again.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function run(): void {
		add_action( 'woocommerce_after_cart_item_name', array( $this, 'classicLink' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_permalink', array( $this, 'permalink' ), 10, 3 );
		add_filter( 'u2code_bab/builder/prefill', array( $this, 'prefill' ), 10, 2 );

		add_filter( 'u2code_bab/cart/add_replaces', array( $this, 'replacedLine' ), 10, 2 );
		// Last, so every other check has passed before the old line leaves the cart.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'takeOut' ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_add_to_cart', array( $this, 'replaced' ), 100 );
		add_action( 'u2code_bab/cart/form_add_failed', array( $this, 'putBack' ) );
		add_filter( 'wc_add_to_cart_message_html', array( $this, 'message' ), 10, 1 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'redirect' ) );
	}

	/**
	 * The edit URL of a box line.
	 *
	 * @param string $key  Cart key.
	 * @param array  $item Cart item.
	 */
	public static function url( string $key, array $item ): string {
		$url = add_query_arg( self::QUERY_ARG, rawurlencode( $key ), $item['data']->get_permalink() );

		/**
		 * The "Edit box" URL of a box line (integrations add their own edit arguments).
		 *
		 * @param string $url  URL.
		 * @param string $key  Cart key.
		 * @param array  $item Cart item.
		 */
		return (string) apply_filters( 'u2code_bab/cart/edit_url', $url, $key, $item );
	}

	/**
	 * Classic cart: "Edit box" under the box name.
	 *
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 */
	public function classicLink( $item, $key ): void {
		if ( ! CartItems::isBox( $item ) || ! $item['data']->is_visible() ) {
			return;
		}

		ServiceContainer::instance()->get( FileManager::class )->includeTemplate( 'frontend/cart/edit-link', array( 'url' => self::url( (string) $key, $item ) ) );
	}

	/**
	 * The box name links to the edit page (classic cart, blocks and Mini-Cart).
	 *
	 * @param string $url  Link.
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 */
	public function permalink( $url, $item, $key ) {
		return '' !== (string) $url && is_array( $item ) && CartItems::isBox( $item ) ? self::url( (string) $key, $item ) : $url;
	}

	/**
	 * Fill the builder from the cart line named in the URL, when it is this box.
	 *
	 * @param array      $prefill Prefill.
	 * @param BoxProduct $box     Box.
	 *
	 * @return array
	 */
	public function prefill( $prefill, $box ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: which of the shopper's own cart lines to show.
		$key  = isset( $_GET[ self::QUERY_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::QUERY_ARG ] ) ) : '';
		$line = $this->line( $key, $box );

		if ( ! $line ) {
			return $prefill;
		}

		$prefill['config']                = CartItems::config( $line );
		$prefill['quantity']              = (int) $line['quantity'];
		$prefill['hidden'][ self::FIELD ] = $key;
		$prefill['button']                = __( 'Update box', 'u2code-build-a-box-for-woocommerce' );
		$prefill['line']                  = $line;

		return $prefill;
	}

	/**
	 * The line an edited box replaces does not count against stock while the new box is checked.
	 *
	 * @param string $key       Cart key so far.
	 * @param int    $productId Box product ID.
	 */
	public function replacedLine( $key, $productId ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- see takeOut().
		$posted = isset( $_POST[ self::FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::FIELD ] ) ) : '';

		return '' !== $posted && $this->line( $posted, wc_get_product( $productId ) ) ? $posted : $key;
	}

	/**
	 * Once the edited box has passed every check, its old line leaves the cart, so WooCommerce's own checks (stock of
	 * the box, sold individually) do not count it twice, and an unchanged box is not added on top of itself.
	 *
	 * @param bool $passed    Valid so far.
	 * @param int  $productId Product ID.
	 */
	public function takeOut( $passed, $productId ) {
		$this->replacing = null;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart forms carry no nonce (as in core); only the shopper's own cart line can be named.
		$key = isset( $_POST[ self::FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::FIELD ] ) ) : '';

		if ( $passed && '' !== $key && $this->line( $key, wc_get_product( $productId ) ) ) {
			$this->replacing = $key;
			WC()->cart->remove_cart_item( $key );
		}

		return $passed;
	}

	/**
	 * The new box is in the cart: the old line is gone for good (no "Undo" for it).
	 */
	public function replaced(): void {
		if ( null === $this->replacing ) {
			return;
		}

		unset( WC()->cart->removed_cart_contents[ $this->replacing ] );
		$this->replacing = null;
	}

	/**
	 * The new box was not added: the old line comes back as it was.
	 */
	public function putBack(): void {
		if ( null === $this->replacing ) {
			return;
		}

		WC()->cart->restore_cart_item( $this->replacing );
		$this->replacing = null;
	}

	/**
	 * "Box updated" instead of "added to your cart" after an edit.
	 *
	 * @param string $message Message HTML.
	 */
	public function message( $message ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: was this an edit.
		if ( ! empty( $_POST[ self::FIELD ] ) ) {
			return esc_html__( 'Your box has been updated.', 'u2code-build-a-box-for-woocommerce' );
		}

		return $message;
	}

	/**
	 * Back to the cart after an edit.
	 *
	 * @param string $url Redirect URL.
	 */
	public function redirect( $url ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only: was this an edit.
		return ! empty( $_POST[ self::FIELD ] ) && ! wc_notice_count( 'error' ) ? wc_get_cart_url() : $url;
	}

	/**
	 * A box line of the current cart, for the given box product.
	 *
	 * @param string $key Cart key.
	 * @param mixed  $box Box product.
	 */
	private function line( string $key, $box ): ?array {
		if ( '' === $key || ! $box instanceof BoxProduct || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		$line = WC()->cart->get_cart_item( $key );

		return $line && CartItems::isBox( $line ) && (int) $line['product_id'] === $box->get_id() ? $line : null;
	}
}
