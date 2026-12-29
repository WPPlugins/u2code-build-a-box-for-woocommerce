<?php
namespace U2Code\BuildABox\Order;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Product\BoxProduct;
use WC_Order_Item_Product;

/**
 * Boxes in orders: the link between a box line and its items (cart key in order item meta), a readable "Contents"
 * line under the box and "Part of" under each item, indented rows in e-mails, My Account and the admin order,
 * "Included" instead of a price in fixed-price boxes, order again, and a note when a box is added by hand.
 *
 * Order item meta (HPOS-safe: order items keep their own tables):
 *   box:   _u2code_bab_box_key, _u2code_bab_config (item ID => per box), _u2code_bab_pricing, _u2code_bab_packing,
 *          u2code_bab_contents (shown as "Contents")
 *   child: _u2code_bab_parent_key, _u2code_bab_per_box, _u2code_bab_pricing, u2code_bab_part_of (shown as "Part of")
 */
class OrderItems {

	const BOX_KEY    = '_u2code_bab_box_key';
	const CONFIG     = '_u2code_bab_config';
	const PRICING    = '_u2code_bab_pricing';
	const PACKING    = '_u2code_bab_packing';
	const PARENT_KEY = '_u2code_bab_parent_key';
	const PER_BOX    = '_u2code_bab_per_box';
	const OPTIONS    = '_u2code_bab_options';
	const CONTENTS   = 'u2code_bab_contents';
	const PART_OF    = 'u2code_bab_part_of';

	const STYLE_HANDLE = 'u2code-bab-orders';

	public function __construct() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'addMeta' ), 10, 4 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'displayKey' ), 10, 3 );
		add_filter( 'woocommerce_order_item_class', array( $this, 'rowClass' ), 10, 3 );
		add_filter( 'woocommerce_admin_html_order_item_class', array( $this, 'rowClass' ), 10, 3 );
		add_filter( 'woocommerce_order_formatted_line_subtotal', array( $this, 'lineSubtotal' ), 10, 3 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'boxTotalMeta' ), 10, 2 );
		add_filter( 'woocommerce_email_styles', array( $this, 'emailStyles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'adminStyles' ) );
		add_filter( 'woocommerce_order_again_cart_item_data', array( $this, 'orderAgainData' ), 10, 3 );
		add_action( 'woocommerce_ajax_add_order_item_meta', array( $this, 'manualAddNote' ), 10, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hiddenMeta' ) );
	}

	/**
	 * The links between a box and its items are for the plugin, not for people: WooCommerce shows every other key on
	 * the order screen, underscore or not. Contents, Part of and the gift note stay visible.
	 *
	 * @param string[] $keys Hidden keys.
	 *
	 * @return string[]
	 */
	public function hiddenMeta( $keys ) {
		return array_merge( (array) $keys, array( self::BOX_KEY, self::CONFIG, self::PRICING, self::PACKING, self::PARENT_KEY, self::PER_BOX, self::OPTIONS ) );
	}

	/**
	 * Copy the box link into the order line.
	 *
	 * @param WC_Order_Item_Product $item   Order item.
	 * @param string                $key    Cart key.
	 * @param array                 $values Cart item.
	 * @param \WC_Order             $order  Order.
	 */
	public function addMeta( $item, $key, $values, $order ): void {
		if ( CartItems::isBox( $values ) ) {
			/**
			 * The box.
			 *
			 * @var BoxProduct $box
			 */
			$box = $values['data'];

			$item->add_meta_data( self::BOX_KEY, $key, true );
			$item->add_meta_data( self::CONFIG, CartItems::config( $values ), true );
			$item->add_meta_data( self::PRICING, $box->get_pricing_mode(), true );
			$item->add_meta_data( self::PACKING, $box->get_packing_mode(), true );
			$item->add_meta_data( self::CONTENTS, $this->contentsLine( CartItems::config( $values ) ), true );

			// Anything modules keep with the box beyond its items, such as a chosen size: back on order again.
			$options = array_diff_key( (array) $values[ CartItems::BOX ], array( 'config' => true ) );

			if ( $options ) {
				$item->add_meta_data( self::OPTIONS, $options, true );
			}

			return;
		}

		if ( CartItems::isChild( $values ) ) {
			$box = CartItems::parentOf( $values );

			$item->add_meta_data( self::PARENT_KEY, $values[ CartItems::PARENT ], true );
			$item->add_meta_data( self::PER_BOX, (int) $values[ CartItems::PER_BOX ], true );

			if ( $box && $box['data'] instanceof BoxProduct ) {
				$item->add_meta_data( self::PRICING, $box['data']->get_pricing_mode(), true );
				$item->add_meta_data( self::PART_OF, $box['data']->get_name(), true );
			}
		}
	}

	/**
	 * "3 x Pale Ale, 3 x Oatmeal Stout".
	 *
	 * @param array<int, int> $config Item ID => quantity per box.
	 */
	public function contentsLine( array $config ): string {
		$parts = array();

		foreach ( $config as $id => $qty ) {
			$product = wc_get_product( $id );

			if ( $product ) {
				/* translators: 1: quantity, 2: item name */
				$parts[] = sprintf( __( '%1$d &times; %2$s', 'u2code-build-a-box-for-woocommerce' ), $qty, wp_strip_all_tags( $product->get_name() ) );
			}
		}

		return html_entity_decode( implode( ', ', $parts ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Labels for the visible meta keys.
	 *
	 * @param string $displayKey Display key.
	 * @param object $meta       Meta.
	 * @param object $item       Item.
	 *
	 * @return string
	 */
	public function displayKey( $displayKey, $meta, $item ) {
		if ( isset( $meta->key ) && self::CONTENTS === $meta->key ) {
			return __( 'Contents', 'u2code-build-a-box-for-woocommerce' );
		}

		if ( isset( $meta->key ) && self::PART_OF === $meta->key ) {
			return __( 'Part of', 'u2code-build-a-box-for-woocommerce' );
		}

		return $displayKey;
	}

	/**
	 * Row classes in e-mails, My Account and the admin order.
	 *
	 * @param string $class Classes.
	 * @param object $item  Order item.
	 * @param object $order Order.
	 *
	 * @return string
	 */
	public function rowClass( $class, $item, $order = null ) {
		if ( $item instanceof WC_Order_Item_Product ) {
			if ( $item->get_meta( self::PARENT_KEY ) ) {
				return $class . ' u2code-bab-order-item';
			}

			if ( $item->get_meta( self::BOX_KEY ) ) {
				return $class . ' u2code-bab-order-box';
			}
		}

		return $class;
	}

	/**
	 * Items in fixed-price boxes show "Included".
	 *
	 * @param string $subtotal Formatted subtotal.
	 * @param object $item     Order item.
	 * @param object $order    Order.
	 *
	 * @return string
	 */
	public function lineSubtotal( $subtotal, $item, $order ) {
		if ( $item instanceof WC_Order_Item_Product && $item->get_meta( self::PARENT_KEY ) && BoxProduct::PRICING_FIXED === $item->get_meta( self::PRICING ) && (float) $item->get_subtotal() <= 0 ) {
			return esc_html( (string) get_option( Options::CHILD_PRICE_LABEL, __( 'Included', 'u2code-build-a-box-for-woocommerce' ) ) );
		}

		return $subtotal;
	}

	/**
	 * A per-item box line costs its fee and its items carry the rest: say what the whole box cost, as the cart does.
	 *
	 * @param array  $formatted Formatted meta, keyed by meta ID.
	 * @param object $item      Order item.
	 *
	 * @return array
	 */
	public function boxTotalMeta( $formatted, $item ) {
		if ( ! $item instanceof WC_Order_Item_Product || BoxProduct::PRICING_PER_ITEM !== $item->get_meta( self::PRICING ) ) {
			return $formatted;
		}

		$boxKey = (string) $item->get_meta( self::BOX_KEY );
		$order  = $item->get_order();

		if ( '' === $boxKey || ! $order ) {
			return $formatted;
		}

		$incTax = 'incl' === get_option( 'woocommerce_tax_display_cart' );
		$total  = (float) $order->get_line_subtotal( $item, $incTax, false );

		foreach ( $order->get_items() as $line ) {
			if ( $line instanceof WC_Order_Item_Product && $line->get_meta( self::PARENT_KEY ) === $boxKey ) {
				$total += (float) $order->get_line_subtotal( $line, $incTax, false );
			}
		}

		$formatted['u2code_bab_box_total'] = (object) array(
			'key'           => 'u2code_bab_box_total',
			'value'         => wc_format_decimal( $total, wc_get_price_decimals() ),
			'display_key'   => __( 'Box total', 'u2code-build-a-box-for-woocommerce' ),
			'display_value' => wc_price( $total, array( 'currency' => $order->get_currency() ) ),
		);

		return $formatted;
	}

	/**
	 * Indent items under their box in e-mails (WooCommerce inlines these rules).
	 *
	 * @param string $css E-mail CSS.
	 *
	 * @return string
	 */
	public function emailStyles( $css ) {
		return $css . "\n.u2code-bab-order-item td:first-child { padding-left: 24px !important; }\n";
	}

	/**
	 * Indent items under their box on the admin order screens (classic and HPOS).
	 *
	 * @param string $hookSuffix Admin page hook suffix.
	 */
	public function adminStyles( $hookSuffix ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ! in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}

		wp_register_style( self::STYLE_HANDLE, false, array(), U2CODE_BAB_VERSION );
		wp_enqueue_style( self::STYLE_HANDLE );
		wp_add_inline_style( self::STYLE_HANDLE, '#order_line_items tr.u2code-bab-order-item td.name { padding-left: 2.5em; }' );
	}

	/**
	 * Order again: a box re-adds its items from its stored configuration; its item lines are skipped.
	 *
	 * @param array                 $data  Cart item data.
	 * @param WC_Order_Item_Product $item  Order item.
	 * @param \WC_Order             $order Order.
	 *
	 * @return array
	 */
	public function orderAgainData( $data, $item, $order ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			return $data;
		}

		if ( $item->get_meta( self::PARENT_KEY ) ) {
			$data['u2code_bab_order_again_child'] = true;

			return $data;
		}

		$config = $item->get_meta( self::CONFIG );

		if ( $item->get_meta( self::BOX_KEY ) && is_array( $config ) ) {
			$options                = $item->get_meta( self::OPTIONS );
			$data[ CartItems::BOX ] = array_merge( is_array( $options ) ? $options : array(), array( 'config' => $config ) );
		}

		return $data;
	}

	/**
	 * A box added in the admin order editor has no items yet: say so.
	 *
	 * @param int    $itemId Order item ID.
	 * @param object $item   Order item.
	 * @param object $order  Order.
	 */
	public function manualAddNote( $itemId, $item, $order ): void {
		if ( $item instanceof WC_Order_Item_Product && $item->get_product() instanceof BoxProduct && is_callable( array( $order, 'add_order_note' ) ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: box name */
					__( '%s was added without its contents. Add the items that go in the box as separate lines.', 'u2code-build-a-box-for-woocommerce' ),
					$item->get_name()
				)
			);
		}
	}
}
