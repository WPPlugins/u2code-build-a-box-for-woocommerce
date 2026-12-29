<?php
namespace U2Code\BuildABox\Modules\BoxOnlyItems;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Admin\ProductSaveGuard;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use U2Code\BuildABox\Box\IndexTable;
use U2Code\BuildABox\Modules\AbstractModule;
use U2Code\BuildABox\Product\BoxOnlyMeta;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Product;

/**
 * "Sell only inside a box" on simple products, variable products and single variations. Such an item can still be
 * chosen in any box; on its own it cannot be added to the cart, and its page points to the boxes that offer it.
 */
class BoxOnlyItemsModule extends AbstractModule {

	const FIELD = 'u2code_bab_box_only';

	public function getSlug(): string {
		return 'box-only-items';
	}

	public function getName(): string {
		return __( 'Box-only items', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getDescription(): string {
		return __( 'Mark products or variations as "Sell only inside a box": shoppers can choose them in a box but cannot buy them on their own.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function run(): void {
		if ( is_admin() ) {
			add_action( 'woocommerce_product_options_general_product_data', array( $this, 'productField' ) );
			add_action( 'woocommerce_admin_process_product_object', array( $this, 'saveProduct' ) );
			add_action( 'woocommerce_variation_options', array( $this, 'variationField' ), 10, 3 );
			add_action( 'woocommerce_admin_process_variation_object', array( $this, 'saveVariation' ), 10, 2 );
		}

		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'refuseAlone' ), 5, 6 );
		add_action( 'woocommerce_store_api_validate_add_to_cart', array( $this, 'refuseAloneStoreApi' ), 5, 2 );

		add_action( 'woocommerce_simple_add_to_cart', array( $this, 'replaceForm' ), 1 );
		add_action( 'woocommerce_variable_add_to_cart', array( $this, 'replaceForm' ), 1 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'loopText' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'loopUrl' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'noAjaxAdd' ), 20, 3 );
	}

	public function productField(): void {
		echo '<div class="options_group show_if_simple show_if_variable">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::FIELD,
				'label'       => __( 'Sell only inside a box', 'u2code-build-a-box-for-woocommerce' ),
				'description' => __( 'Shoppers can choose this product in a box but cannot buy it on its own. For a variable product, this covers every variation.', 'u2code-build-a-box-for-woocommerce' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the product flag. WooCommerce verifies woocommerce_meta_nonce before this action.
	 *
	 * @param WC_Product $product Product.
	 */
	public function saveProduct( $product ): void {
		if ( ! $product instanceof WC_Product || $product instanceof BoxProduct || ! in_array( $product->get_type(), array( 'simple', 'variable' ), true ) ) {
			return;
		}

		if ( ! ProductSaveGuard::allows( (int) $product->get_id() ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- ProductSaveGuard::allows() verified the nonce and the capability above.
		$product->update_meta_data( BoxOnlyMeta::KEY, isset( $_POST[ self::FIELD ] ) ? 'yes' : 'no' );
	}

	/**
	 * Checkbox on each variation.
	 *
	 * @param int      $loop      Variation index.
	 * @param array    $data      Variation data.
	 * @param \WP_Post $variation Variation post.
	 */
	public function variationField( $loop, $data, $variation ): void {
		$checked = 'yes' === get_post_meta( $variation->ID, BoxOnlyMeta::KEY, true );
		?>
		<label class="tips" data-tip="<?php esc_attr_e( 'Shoppers can choose this variation in a box but cannot buy it on its own.', 'u2code-build-a-box-for-woocommerce' ); ?>">
			<?php esc_html_e( 'Only inside a box', 'u2code-build-a-box-for-woocommerce' ); ?>
			<input type="checkbox" class="checkbox" name="<?php echo esc_attr( self::FIELD . '[' . (int) $loop . ']' ); ?>" <?php checked( $checked ); ?> />
		</label>
		<?php
	}

	/**
	 * Save a variation's flag, sent by the product form or by the variations' own AJAX save.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @param int                   $index     Index in the posted arrays.
	 */
	public function saveVariation( $variation, $index ): void {
		if ( ! ProductSaveGuard::allows( (int) $variation->get_parent_id() ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- ProductSaveGuard::allows() verified the nonce and the capability above.
		$variation->update_meta_data( BoxOnlyMeta::KEY, isset( $_POST[ self::FIELD ][ $index ] ) ? 'yes' : 'no' );
	}

	/**
	 * Classic add to cart and order again: a box-only item on its own is refused. Items inside a box never pass
	 * through here (they are put in the cart with their box), except when ordering a box again.
	 *
	 * @param bool  $passed      Valid so far.
	 * @param int   $productId   Product ID.
	 * @param int   $quantity    Quantity.
	 * @param int   $variationId Variation ID.
	 * @param array $variations  Attributes.
	 * @param array $data        Cart item data.
	 */
	public function refuseAlone( $passed, $productId, $quantity = 1, $variationId = 0, $variations = array(), $data = array() ) {
		if ( ! $passed || ! empty( $data['u2code_bab_order_again_child'] ) ) {
			return $passed;
		}

		$product = wc_get_product( $variationId ? $variationId : $productId );

		if ( BoxOnlyMeta::isBoxOnly( $product ) ) {
			wc_add_notice( $this->message( $product ), 'error' );

			return false;
		}

		return $passed;
	}

	/**
	 * Store API add to cart: the same rule.
	 *
	 * @param WC_Product       $product Product.
	 * @param \WP_REST_Request $request Request.
	 *
	 * @throws RouteException When the item is sold only inside a box.
	 */
	public function refuseAloneStoreApi( $product, $request ): void {
		if ( BoxOnlyMeta::isBoxOnly( $product ) ) {
			throw new RouteException( 'u2code_bab_box_only', esc_html( wp_strip_all_tags( $this->message( $product ) ) ), 400 );
		}
	}

	/**
	 * Product page of a box-only product: the boxes that offer it instead of the add-to-cart form.
	 */
	public function replaceForm(): void {
		global $product;

		if ( ! $product instanceof WC_Product || 'yes' !== $product->get_meta( BoxOnlyMeta::KEY ) ) {
			return;
		}

		remove_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
		remove_action( 'woocommerce_variable_add_to_cart', 'woocommerce_variable_add_to_cart', 30 );

		$boxes = $this->boxesFor( $product );
		$links = array_map(
			function ( WC_Product $box ) {
				return '<a href="' . esc_url( $box->get_permalink() ) . '">' . esc_html( $box->get_name() ) . '</a>';
			},
			$boxes
		);

		echo '<p class="u2code-bab-box-only">';
		if ( $links ) {
			/* translators: %s: links to boxes */
			echo wp_kses_post( sprintf( __( 'Sold only inside a box. Choose it in: %s', 'u2code-build-a-box-for-woocommerce' ), implode( ', ', $links ) ) );
		} else {
			esc_html_e( 'Sold only inside a box.', 'u2code-build-a-box-for-woocommerce' );
		}
		echo '</p>';
	}

	/**
	 * Shop and category pages: "Choose in a box" links to the product page instead of adding it.
	 *
	 * @param string     $text    Button text.
	 * @param WC_Product $product Product.
	 */
	public function loopText( $text, $product ) {
		return $this->flagged( $product ) ? __( 'Choose in a box', 'u2code-build-a-box-for-woocommerce' ) : $text;
	}

	/**
	 * Link of the loop button.
	 *
	 * @param string     $url     URL.
	 * @param WC_Product $product Product.
	 */
	public function loopUrl( $url, $product ) {
		return $this->flagged( $product ) ? $product->get_permalink() : $url;
	}

	/**
	 * No AJAX add on shop pages for box-only products.
	 *
	 * @param bool       $supports Supports.
	 * @param string     $feature  Feature.
	 * @param WC_Product $product  Product.
	 */
	public function noAjaxAdd( $supports, $feature, $product ) {
		return 'ajax_add_to_cart' === $feature && $this->flagged( $product ) ? false : $supports;
	}

	private function flagged( $product ): bool {
		return $product instanceof WC_Product && ! $product->is_type( 'variation' ) && 'yes' === $product->get_meta( BoxOnlyMeta::KEY );
	}

	private function message( WC_Product $product ): string {
		$boxes = $this->boxesFor( $product );

		if ( $boxes ) {
			$box = reset( $boxes );

			/* translators: 1: product name, 2: link to a box */
			return sprintf( __( '%1$s is sold only inside a box. Choose it in %2$s.', 'u2code-build-a-box-for-woocommerce' ), esc_html( $product->get_name() ), '<a href="' . esc_url( $box->get_permalink() ) . '">' . esc_html( $box->get_name() ) . '</a>' );
		}

		/* translators: %s: product name */
		return sprintf( __( '%s is sold only inside a box.', 'u2code-build-a-box-for-woocommerce' ), esc_html( $product->get_name() ) );
	}

	/**
	 * Published boxes that offer the product, by the index.
	 *
	 * @param WC_Product $product Product or variation.
	 *
	 * @return BoxProduct[]
	 */
	private function boxesFor( WC_Product $product ): array {
		$productId = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$ids       = array( $product->get_id(), $productId );
		$terms     = wp_get_post_terms( $productId, array( 'product_cat', 'product_tag' ), array( 'fields' => 'ids' ) );
		$boxes     = array();

		foreach ( IndexTable::boxesContaining( $ids, is_wp_error( $terms ) ? array() : $terms ) as $boxId ) {
			$box = wc_get_product( $boxId );

			if ( $box instanceof BoxProduct && 'publish' === $box->get_status() && $box->is_visible() ) {
				$boxes[] = $box;
			}
		}

		return array_slice( $boxes, 0, 5 );
	}
}
