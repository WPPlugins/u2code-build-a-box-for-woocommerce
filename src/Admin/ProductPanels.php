<?php
namespace U2Code\BuildABox\Admin;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\ModuleCatalogue;
use U2Code\BuildABox\Modules\Modules;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Product;

/**
 * "Box contents" and "Box rules" tabs in the product data panel. Saved through WC CRUD on
 * woocommerce_admin_process_product_object, after WooCommerce has verified its own meta-box nonce.
 */
class ProductPanels {

	const SCRIPT_HANDLE = 'u2code-bab-product-editor';

	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'tabs' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'panels' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'product_type_options', array( $this, 'hideTypeOptions' ) );
	}

	/**
	 * Tabs shown only for boxes; standard tabs that make no sense for a box are hidden for it.
	 *
	 * @param array $tabs Product data tabs.
	 *
	 * @return array
	 */
	public function tabs( $tabs ) {
		foreach ( array( 'linked_product', 'attribute', 'variations' ) as $key ) {
			if ( isset( $tabs[ $key ]['class'] ) ) {
				$tabs[ $key ]['class'][] = 'hide_if_' . BoxProduct::TYPE;
			}
		}

		if ( isset( $tabs['inventory']['class'] ) ) {
			$tabs['inventory']['class'][] = 'show_if_' . BoxProduct::TYPE;
		}

		$tabs['u2code_bab_contents'] = array(
			'label'    => __( 'Box contents', 'u2code-build-a-box-for-woocommerce' ),
			'target'   => 'u2code_bab_contents_panel',
			'class'    => array( 'show_if_' . BoxProduct::TYPE ),
			'priority' => 11,
		);

		$tabs['u2code_bab_rules'] = array(
			'label'    => __( 'Box rules', 'u2code-build-a-box-for-woocommerce' ),
			'target'   => 'u2code_bab_rules_panel',
			'class'    => array( 'show_if_' . BoxProduct::TYPE ),
			'priority' => 12,
		);

		/**
		 * Product data tabs of a box (modules add theirs; show them with the class show_if_u2code_bab_box).
		 *
		 * @param array $tabs Tabs.
		 */
		return (array) apply_filters( 'u2code_bab/admin/product_tabs', $tabs );
	}

	/**
	 * Virtual and Downloadable do not apply to a box: shipping comes from the packing mode.
	 *
	 * @param array $options Type options.
	 *
	 * @return array
	 */
	public function hideTypeOptions( $options ) {
		foreach ( array( 'virtual', 'downloadable' ) as $key ) {
			if ( isset( $options[ $key ]['wrapper_class'] ) ) {
				$options[ $key ]['wrapper_class'] .= ' hide_if_' . BoxProduct::TYPE;
			}
		}

		return $options;
	}

	public function panels(): void {
		global $product_object;

		$box   = $product_object instanceof BoxProduct ? $product_object : new BoxProduct();
		$files = ServiceContainer::instance()->get( FileManager::class );
		$items = array();

		foreach ( $box->get_items( 'edit' ) as $item ) {
			$product = wc_get_product( $item['id'] );

			if ( $product ) {
				$items[] = array(
					'id'             => $item['id'],
					'name'           => wp_strip_all_tags( $product->get_name() ),
					'sku'            => $product->get_sku() ? $product->get_sku() : '#' . $product->get_id(),
					'min'            => $item['min'],
					'max'            => $item['max'],
					'all_variations' => $item['all_variations'],
					'is_variable'    => $product->is_type( 'variable' ),
				);
			}
		}

		$terms = array(
			'product_cat' => array(),
			'product_tag' => array(),
		);

		foreach ( $box->get_terms( 'edit' ) as $term ) {
			$object = get_term( $term['term_id'], $term['taxonomy'] );

			if ( $object && ! is_wp_error( $object ) ) {
				$terms[ $term['taxonomy'] ][ $object->term_id ] = $object->name;
			}
		}

		$leftOut = array();

		foreach ( $box->get_left_out( 'edit' ) as $id ) {
			$product = wc_get_product( $id );

			if ( $product ) {
				$leftOut[ $id ] = wp_strip_all_tags( $product->get_formatted_name() );
			}
		}

		$files->includeTemplate(
			'admin/product/contents',
			array(
				'box'      => $box,
				'items'    => $items,
				'terms'    => $terms,
				'left_out' => $leftOut,
			)
		);

		$teasers  = array();
		$registry = ServiceContainer::instance()->get( Modules::class );

		foreach ( ModuleCatalogue::premium() as $slug => $info ) {
			if ( ! $registry->has( $slug ) ) {
				$teasers[] = $info;
			}
		}

		$files->includeTemplate(
			'admin/product/rules',
			array(
				'box'         => $box,
				'teasers'     => current_user_can( 'manage_options' ) ? $teasers : array(),
				'upgrade_url' => ModuleCatalogue::upgradeUrl(),
			)
		);

		/**
		 * Print the panels of the tabs modules added through u2code_bab/admin/product_tabs.
		 *
		 * @param BoxProduct $box Box being edited.
		 */
		do_action( 'u2code_bab/admin/product_panels', $box );
	}

	/**
	 * Save box props from the product form.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public function save( $product ): void {
		if ( ! $product instanceof BoxProduct || ! ProductSaveGuard::allows( (int) $product->get_id() ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- ProductSaveGuard::allows() verified the nonce and the capability above.
		$post = wp_unslash( $_POST );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$items = array();

		if ( isset( $post['u2code_bab_items'] ) && is_array( $post['u2code_bab_items'] ) ) {
			foreach ( $post['u2code_bab_items'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}

				$items[] = array(
					'id'             => isset( $row['id'] ) ? absint( $row['id'] ) : 0,
					'min'            => isset( $row['min'] ) ? absint( $row['min'] ) : 0,
					'max'            => isset( $row['max'] ) && '' !== trim( (string) $row['max'] ) ? absint( $row['max'] ) : '',
					'all_variations' => ! empty( $row['all_variations'] ),
				);
			}
		}

		$terms = array();

		foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
			$key = 'u2code_bab_terms_' . $taxonomy;

			foreach ( isset( $post[ $key ] ) ? (array) $post[ $key ] : array() as $termId ) {
				$terms[] = array(
					'taxonomy' => $taxonomy,
					'term_id'  => absint( $termId ),
				);
			}
		}

		$text = static function ( string $key, string $fallback = '' ) use ( $post ): string {
			return isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? sanitize_text_field( (string) $post[ $key ] ) : $fallback;
		};

		$product->set_props(
			array(
				'source'         => $text( 'u2code_bab_source', BoxProduct::SOURCE_ITEMS ),
				'items'          => $items,
				'terms'          => $terms,
				'left_out'       => isset( $post['u2code_bab_left_out'] ) ? array_map( 'absint', (array) $post['u2code_bab_left_out'] ) : array(),
				'term_item_max'  => $text( 'u2code_bab_term_item_max' ),
				'size_min'       => $text( 'u2code_bab_size_min', '1' ),
				'size_max'       => 'exact' === $text( 'u2code_bab_size_mode', 'exact' ) ? $text( 'u2code_bab_size_min', '1' ) : $text( 'u2code_bab_size_max' ),
				'pricing_mode'   => $text( 'u2code_bab_pricing_mode', BoxProduct::PRICING_FIXED ),
				'discount_type'  => $text( 'u2code_bab_discount_type', BoxProduct::DISCOUNT_NONE ),
				'discount_value' => $text( 'u2code_bab_discount_value', '0' ),
				'base_fee'       => $text( 'u2code_bab_base_fee', '0' ),
				'packing_mode'   => $text( 'u2code_bab_packing_mode', BoxProduct::PACKING_TOGETHER ),
				'weight_mode'    => $text( 'u2code_bab_weight_mode', 'box_only' ),
				'layout'         => $text( 'u2code_bab_layout', 'inherit' ),
				'columns'        => $text( 'u2code_bab_columns', '0' ),
				'sort'           => $text( 'u2code_bab_sort', 'manual' ),
			)
		);

		// Only when the field was on the form (the gift-note module is on); otherwise the stored choice stays.
		if ( isset( $post['u2code_bab_gift_note_field'] ) ) {
			$product->set_gift_note( isset( $post['u2code_bab_gift_note'] ) ? 'yes' : 'no' );
		}
	}

	/**
	 * Editor script on product screens only.
	 *
	 * @param string $hookSuffix Admin page hook suffix.
	 */
	public function enqueue( $hookSuffix ): void {
		if ( ! in_array( $hookSuffix, array( 'post.php', 'post-new.php' ), true ) || ! Admin::isPluginScreen( (string) $hookSuffix ) ) {
			return;
		}

		$files = ServiceContainer::instance()->get( FileManager::class );

		wp_enqueue_script( self::SCRIPT_HANDLE, $files->assetUrl( 'admin/product-editor.js' ), array( 'jquery', 'wc-enhanced-select', 'jquery-ui-sortable', 'wc-admin-product-meta-boxes' ), U2CODE_BAB_VERSION, true );
		wp_localize_script(
			self::SCRIPT_HANDLE,
			'u2codeBabEditor',
			array(
				'type' => BoxProduct::TYPE,
				'i18n' => array(
					'remove'        => __( 'Remove', 'u2code-build-a-box-for-woocommerce' ),
					/* translators: %s: product name */
					'removeItem'    => __( 'Remove %s', 'u2code-build-a-box-for-woocommerce' ),
					/* translators: %s: product name */
					'minimumOf'     => __( 'Minimum of %s', 'u2code-build-a-box-for-woocommerce' ),
					/* translators: %s: product name */
					'maximumOf'     => __( 'Maximum of %s', 'u2code-build-a-box-for-woocommerce' ),
					'allVariations' => __( 'All variations', 'u2code-build-a-box-for-woocommerce' ),
					'noLimit'       => __( 'No limit', 'u2code-build-a-box-for-woocommerce' ),
					'drag'          => __( 'Drag to reorder', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
	}
}
