<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Box\BoxOptions;
use U2Code\BuildABox\Box\ConfigurationValidator;
use U2Code\BuildABox\Box\PriceComposer;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Product\BoxProduct;
use U2Code\BuildABox\Product\ContentsResolver;
use WC_Product;

/**
 * Renders the box builder on the product page through woocommerce_u2code_bab_box_add_to_cart, the hook classic
 * themes, the Add to Cart form block and the Add to Cart + Options block all fall back to.
 *
 * Everything the templates print is computed here, so the templates only print.
 */
class AddToCartRenderer {

	/**
	 * Items rendered with the page; the rest load with "Show more".
	 */
	const PAGE_SIZE = 48;

	public function __construct() {
		add_action( 'woocommerce_' . BoxProduct::TYPE . '_add_to_cart', array( $this, 'render' ) );
	}

	public function render(): void {
		global $product;

		if ( ! $product instanceof BoxProduct ) {
			return;
		}

		$this->renderBox( $product );
	}

	/**
	 * Print the builder for a box (the product page, or the shortcode).
	 *
	 * @param BoxProduct $box  Box.
	 * @param array      $args Overrides: action (form action URL).
	 */
	public function renderBox( BoxProduct $box, array $args = array() ): void {
		ServiceContainer::instance()->get( Assets::class )->enqueue( true );

		if ( ! $box->is_purchasable() || ! $box->is_in_stock() ) {
			echo wp_kses_post( wc_get_stock_html( $box ) );

			return;
		}

		$this->files()->includeTemplate( 'frontend/add-to-cart/box', array_merge( $this->viewData( $box ), $args ) );
	}

	/**
	 * Data for the box template.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array|null $unsaved Layout values to use instead of the stored ones (the customizer preview).
	 *
	 * @return array
	 */
	public function viewData( BoxProduct $box, ?array $unsaved = null ): array {
		$layout  = LayoutSettings::forBox( $box, $unsaved );
		$prefill = $this->prefill( $box );
		// The line being edited, or the box's default option: its size and prices, as the cart will see them.
		$line    = $prefill['line'] ? $prefill['line'] : BoxOptions::line( array() );
		$rule    = BoxOptions::sizeRule( $box, $prefill['config'], isset( $line[ CartItems::BOX ] ) && is_array( $line[ CartItems::BOX ] ) ? $line[ CartItems::BOX ] : array() );
		$pricing = BoxOptions::pricing( $box, $line );
		$items   = $this->items( $box, $layout, $prefill['config'], $pricing );
		$perItem = $box->isPricedPerItem();
		$sizeMin = $rule['size_min'];
		$sizeMax = $rule['size_max'];
		$labels  = $this->labels( $layout );
		$chosen  = array_sum( array_column( $items, 'value' ) );
		$status  = $this->status( $chosen, $sizeMin, $sizeMax, $labels );
		/**
		 * Show a running total for a fixed-price box too (a module that changes its price, such as box sizes, does).
		 *
		 * @param bool       $show Whether to show it.
		 * @param BoxProduct $box  Box.
		 */
		$showTotal  = $perItem || (bool) apply_filters( 'u2code_bab/builder/show_total', false, $box );
		$fixedPrice = $perItem ? 0.0 : $this->displayAmount( $box, null !== $pricing['price'] ? $pricing['price'] : (float) $box->get_price( 'edit' ) );
		$total      = $perItem ? $this->runningTotal( $box, $items, $pricing ) : $fixedPrice + $this->extrasTotal( $items );
		$first      = $this->decorate( array_slice( $items, 0, $this->pageSize( $box ) ), $layout );

		$data = array(
			'product'   => $box,
			'layout'    => $layout,
			'items'     => $first,
			'more'      => count( $items ) > $this->pageSize( $box ) ? array(
				'url'  => ItemsEndpoint::url(),
				'box'  => $box->get_id(),
				'page' => 2,
			) : null,
			'per_item'  => $perItem,
			'size_text' => $this->sizeText( $sizeMin, $sizeMax ),
			'extras'    => $this->extras( $box, $pricing ),
			'status'    => array(
				'counter'  => $layout['counter'],
				'count'    => $status['count'],
				'message'  => $status['message'],
				'progress' => $status['progress'],
			),
			'summary'   => array(
				'per_item'   => $perItem,
				'show_total' => $showTotal,
				'total'      => wc_price( $total ),
				'count'      => $status['count'],
				'add'        => $layout['label_add'],
				'sticky'     => 'sticky' === $layout['phone_summary'],
			),
			'config'    => array(
				'min'      => $sizeMin,
				'max'      => $sizeMax,
				'perItem'  => $perItem,
				'price'    => $fixedPrice,
				'discount' => array(
					'type'  => $pricing['discount_type'],
					'value' => BoxProduct::DISCOUNT_FIXED === $pricing['discount_type'] ? $this->displayAmount( $box, $pricing['discount_value'] ) : $pricing['discount_value'],
				),
				'fee'      => $perItem ? $this->displayAmount( $box, $pricing['base_fee'] ) : 0,
				'currency' => array(
					'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					'position' => (string) get_option( 'woocommerce_currency_pos', 'left' ),
					'decimals' => wc_get_price_decimals(),
					'thousand' => wc_get_price_thousand_separator(),
					'decimal'  => wc_get_price_decimal_separator(),
				),
				'labels'   => $labels,
			),
			'style'     => $this->style( $layout ),
			'classes'   => array(
				'u2code-bab-form--' . $layout['layout'],
				'u2code-bab-form--' . $layout['control'],
				'u2code-bab-form--ratio-' . $layout['image_ratio'],
			),
			'part'      => $this->part(),
			'action'    => $box->get_permalink(),
			'quantity'  => $prefill['quantity'],
			'hidden'    => $prefill['hidden'],
			'button'    => $prefill['button'],
			'preview'   => false,
		);

		$data['config']['groups'] = $this->scriptGroups( $box );

		/**
		 * Settings for the builder script (modules add their own, such as sizes or value limits).
		 *
		 * @param array      $config  Script settings.
		 * @param BoxProduct $box     Box.
		 * @param array      $prefill The box being edited, if any: config, quantity and its cart line.
		 */
		$data['config'] = (array) apply_filters( 'u2code_bab/builder/config', $data['config'], $box, $prefill );

		return $data;
	}

	/**
	 * Groups with limits, for the script: each array{ key, name, min, max, items }. Groups without limits (category
	 * headings) are left out.
	 *
	 * @param BoxProduct $box Box.
	 *
	 * @return array[]
	 */
	private function scriptGroups( BoxProduct $box ): array {
		$out = array();

		foreach ( $this->groups( $box ) as $group ) {
			if ( ! isset( $group['items'] ) ) {
				continue;
			}

			$out[] = array(
				'key'   => isset( $group['key'] ) ? (string) $group['key'] : sanitize_title( $group['name'] ),
				'name'  => (string) $group['name'],
				'min'   => isset( $group['min'] ) ? (int) $group['min'] : 0,
				'max'   => isset( $group['max'] ) && '' !== $group['max'] && null !== $group['max'] ? (int) $group['max'] : null,
				'items' => array_map( 'intval', (array) $group['items'] ),
			);
		}

		return $out;
	}

	/**
	 * A builder that starts from an existing box (edit in cart) instead of each item's minimum.
	 *
	 * @param BoxProduct $box Box.
	 *
	 * @return array{config: array<int, int>, quantity: int, hidden: array<string, string>, button: string}
	 */
	private function prefill( BoxProduct $box ): array {
		/**
		 * Start the builder from a given box.
		 *
		 * @param array      $prefill config (item ID => quantity per box), quantity (boxes), hidden (extra form fields),
		 *                            button (add button text, empty for the layout's).
		 * @param BoxProduct $box     Box.
		 */
		$prefill = (array) apply_filters(
			'u2code_bab/builder/prefill',
			array(
				'config'   => array(),
				'quantity' => 1,
				'hidden'   => array(),
				'button'   => '',
			),
			$box
		);

		return array(
			'config'   => array_map( 'absint', isset( $prefill['config'] ) && is_array( $prefill['config'] ) ? $prefill['config'] : array() ),
			'quantity' => max( 1, isset( $prefill['quantity'] ) ? (int) $prefill['quantity'] : 1 ),
			'hidden'   => isset( $prefill['hidden'] ) && is_array( $prefill['hidden'] ) ? array_map( 'strval', $prefill['hidden'] ) : array(),
			'button'   => isset( $prefill['button'] ) ? (string) $prefill['button'] : '',
			'line'     => isset( $prefill['line'] ) && is_array( $prefill['line'] ) ? $prefill['line'] : array(),
		);
	}

	/**
	 * One "Show more" page of items, rendered with the layout's templates.
	 *
	 * @param BoxProduct $box  Box.
	 * @param int        $page Page number, from 2.
	 *
	 * @return array{html: string, next: int|null}
	 */
	public function renderPage( BoxProduct $box, int $page ): array {
		$layout = LayoutSettings::forBox( $box );
		$items  = $this->items( $box, $layout );
		$size   = $this->pageSize( $box );
		$offset = ( $page - 1 ) * $size;
		$slice  = $this->decorate( array_slice( $items, $offset, $size ), $layout );

		// The heading of a group that started on the previous page is not repeated.
		if ( $slice && $offset > 0 && $items[ $offset - 1 ]['group'] === $slice[0]['group'] ) {
			$slice[0]['group_seen'] = true;
		}

		$html = $this->files()->renderTemplate(
			'list' === $layout['layout'] ? 'frontend/box/layout-list' : 'frontend/box/layout-grid',
			array(
				'items'  => $slice,
				'layout' => $layout,
				'part'   => $this->part(),
				'inner'  => true,
			)
		);

		return array(
			'html' => $html,
			'next' => count( $items ) > $offset + $size ? $page + 1 : null,
		);
	}

	/**
	 * Every item of the box, in display order.
	 *
	 * Required items come first when the pool needs more than one page, so they are always in the posted form.
	 * Boxes filled from categories or tags are grouped by the box's own term order.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $layout  Layout values.
	 * @param array      $prefill Item ID => quantity to start from.
	 * @param array|null $pricing Box-level prices (BoxOptions::pricing()); the default option's when null.
	 *
	 * @return array[]
	 */
	public function items( BoxProduct $box, array $layout, array $prefill = array(), ?array $pricing = null ): array {
		$pricing = null === $pricing ? BoxOptions::pricing( $box ) : $pricing;
		$perItem = $box->isPricedPerItem();
		$percent = BoxProduct::DISCOUNT_PERCENT === $pricing['discount_type'] ? $pricing['discount_value'] : 0.0;
		$groups  = $this->groups( $box );
		$items   = array();
		$index   = 0;

		foreach ( ( new ContentsResolver() )->pool( $box ) as $id => $entry ) {
			$item      = $entry['product'];
			$available = ConfigurationValidator::available( $item );
			$max       = $entry['max'];

			if ( 0 === $available && 'hide' === $layout['out_of_stock'] && (int) $entry['min'] <= 0 ) {
				continue;
			}

			if ( null !== $available ) {
				$max = null === $max ? $available : min( $max, $available );
			}

			$display = $perItem ? DisplayPrice::unit( $item ) : 0.0;
			$unit    = $perItem ? PriceComposer::unitPrice( $display, $percent > 0 ? BoxProduct::DISCOUNT_PERCENT : BoxProduct::DISCOUNT_NONE, $percent ) : 0.0;
			$group   = $this->groupOf( $item, $groups );
			$row     = array(
				'id'          => $id,
				'name'        => $item->get_name(),
				'product'     => $item,
				'price'       => round( $unit, 6 ),
				'base_price'  => round( $display, 6 ),
				'price_html'  => ! $perItem ? '' : ( $unit < $display ? wc_format_sale_price( $display, $unit ) : wc_price( $unit ) ),

				'min'         => (int) $entry['min'],
				'max'         => null === $max ? '' : (int) $max,
				'value'       => 0 === $available ? 0 : max( (int) $entry['min'], isset( $prefill[ $id ] ) ? (int) $prefill[ $id ] : 0 ),
				'available'   => 0 !== $available,
				'group'       => null === $group ? '' : $group['name'],
				'group_key'   => null === $group ? '' : ( isset( $group['key'] ) ? (string) $group['key'] : sanitize_title( $group['name'] ) ),
				'group_order' => null === $group ? 0 : $group['order'],
				'order'       => $index++,
			);

			/**
			 * One item of the builder, before it is shown. Change price (the unit price the running total adds, in the
			 * shopper's currency, with the store's tax display) and price_html; leave id, min, max and value alone.
			 *
			 * @param array       $row  Item.
			 * @param BoxProduct  $box  Box.
			 * @param \WC_Product $item Product or variation.
			 */
			$items[] = array_merge( $row, array_intersect_key( (array) apply_filters( 'u2code_bab/builder/item', $row, $box, $item ), array_flip( array( 'price', 'base_price', 'price_html' ) ) ) );
		}

		$paged = count( $items ) > $this->pageSize( $box );

		usort(
			$items,
			static function ( $a, $b ) use ( $paged ) {
				if ( $paged && ( $a['min'] > 0 ) !== ( $b['min'] > 0 ) ) {
					return $a['min'] > 0 ? -1 : 1;
				}

				return array( $a['group_order'], $a['order'] ) <=> array( $b['group_order'], $b['order'] );
			}
		);

		return $items;
	}

	/**
	 * Image, stock label and description, which cost the most, for the items of one page only.
	 *
	 * @param array[] $items  Items.
	 * @param array   $layout Layout values.
	 *
	 * @return array[]
	 */
	private function decorate( array $items, array $layout ): array {
		foreach ( $items as $index => $item ) {
			$product = $item['product'];

			$items[ $index ]['image']       = 'none' === $layout['image_ratio'] ? '' : $product->get_image( 'woocommerce_thumbnail' );
			$items[ $index ]['stock_html']  = wc_get_stock_html( $product );
			$items[ $index ]['description'] = 'show' === $layout['short_description'] ? $this->description( $product ) : '';
		}

		return $items;
	}

	/**
	 * The box's terms, in the order the merchant listed them.
	 *
	 * @param BoxProduct $box Box.
	 *
	 * @return array<int, array{taxonomy: string, term_id: int, name: string, order: int}>
	 */
	private function termGroups( BoxProduct $box ): array {
		$groups = array();

		foreach ( $box->get_terms() as $order => $entry ) {
			$term = get_term( (int) $entry['term_id'], (string) $entry['taxonomy'] );

			if ( $term && ! is_wp_error( $term ) ) {
				$groups[] = array(
					'taxonomy' => $term->taxonomy,
					'term_id'  => (int) $term->term_id,
					'name'     => $term->name,
					'order'    => (int) $order,
				);
			}
		}

		return count( $groups ) > 1 ? $groups : array();
	}

	/**
	 * Headings to group the items under: a module's sections, else the box's categories or tags.
	 *
	 * @param BoxProduct $box Box.
	 *
	 * @return array[] Each array{ name: string, order: int } plus items (IDs) for module groups, or taxonomy and
	 *                 term_id for term groups.
	 */
	public function groups( BoxProduct $box ): array {
		/**
		 * Item groups of a box, such as sections. Each array{ key: string, name: string, order: int, items: int[],
		 * min: int, max: int|null }. Items in no group show last.
		 *
		 * @param array      $groups Groups (none by default).
		 * @param BoxProduct $box    Box.
		 */
		$groups = (array) apply_filters( 'u2code_bab/builder/groups', array(), $box );

		if ( $groups ) {
			return array_values( $groups );
		}

		return BoxProduct::SOURCE_TERMS === $box->get_source() ? $this->termGroups( $box ) : array();
	}

	private function groupOf( WC_Product $item, array $groups ): ?array {
		$productId = $item->get_parent_id() ? $item->get_parent_id() : $item->get_id();

		foreach ( $groups as $group ) {
			if ( isset( $group['items'] ) ) {
				if ( in_array( $item->get_id(), array_map( 'intval', (array) $group['items'] ), true ) ) {
					return $group;
				}

				continue;
			}

			if ( has_term( $group['term_id'], $group['taxonomy'], $productId ) ) {
				return $group;
			}
		}

		return null;
	}

	private function description( WC_Product $item ): string {
		$text = $item->get_parent_id() ? $item->get_description() : $item->get_short_description();

		if ( '' === trim( wp_strip_all_tags( $text ) ) && $item->get_parent_id() ) {
			$parent = wc_get_product( $item->get_parent_id() );
			$text   = $parent ? $parent->get_short_description() : '';
		}

		return wp_trim_words( wp_strip_all_tags( $text ), 24 );
	}

	/**
	 * Running total of the items chosen by default (required minimums), as the cart would charge it.
	 */
	private function runningTotal( BoxProduct $box, array $items, array $pricing ): float {
		$sum = 0.0;

		// Per line, as the cart rounds.
		foreach ( $items as $item ) {
			$sum += round( $item['price'] * $item['value'], wc_get_price_decimals() );
		}

		if ( $sum <= 0 ) {
			return 0.0;
		}

		$discount = BoxProduct::DISCOUNT_FIXED === $pricing['discount_type'] ? min( $sum, $this->displayAmount( $box, $pricing['discount_value'] ) ) : 0.0;

		return max( 0.0, $sum - $discount ) + $this->displayAmount( $box, $pricing['base_fee'] );
	}

	/**
	 * What the chosen items of a fixed-price box add to its price (items a module prices on top of the box).
	 *
	 * @param array[] $items Items.
	 */
	private function extrasTotal( array $items ): float {
		$sum = 0.0;

		foreach ( $items as $item ) {
			$sum += round( (float) $item['price'] * $item['value'], wc_get_price_decimals() );
		}

		return $sum;
	}

	/**
	 * A box-level amount (fee or fixed discount) in the active currency, with the store's tax display.
	 */
	private function displayAmount( BoxProduct $box, float $amount ): float {
		if ( $amount <= 0 ) {
			return 0.0;
		}

		$converted = (float) apply_filters( 'u2code_bab/convert_amount', $amount );

		return (float) wc_get_price_to_display( $box, array( 'price' => $converted ) );
	}

	private function sizeText( int $sizeMin, ?int $sizeMax ): string {
		if ( null !== $sizeMax && $sizeMax === $sizeMin ) {
			/* translators: %d: number of items */
			return sprintf( _n( 'Choose %d item.', 'Choose %d items.', $sizeMin, 'u2code-build-a-box-for-woocommerce' ), $sizeMin );
		}

		if ( null !== $sizeMax ) {
			/* translators: 1: minimum items, 2: maximum items */
			return sprintf( __( 'Choose %1$d to %2$d items.', 'u2code-build-a-box-for-woocommerce' ), $sizeMin, $sizeMax );
		}

		/* translators: %d: minimum items */
		return sprintf( _n( 'Choose at least %d item.', 'Choose at least %d items.', $sizeMin, 'u2code-build-a-box-for-woocommerce' ), $sizeMin );
	}

	/**
	 * The box's price rules, as lines under its size text.
	 *
	 * @param BoxProduct $box     Box.
	 * @param array      $pricing Box-level prices (BoxOptions::pricing()).
	 */
	private function extras( BoxProduct $box, array $pricing ): array {
		$extras = array();

		if ( ! $box->isPricedPerItem() ) {
			return $extras;
		}

		if ( BoxProduct::DISCOUNT_FIXED === $pricing['discount_type'] && $pricing['discount_value'] > 0 ) {
			/* translators: %s: discount amount */
			$extras[] = sprintf( __( 'Box discount: %s off', 'u2code-build-a-box-for-woocommerce' ), wc_price( $this->displayAmount( $box, $pricing['discount_value'] ) ) );
		}

		if ( BoxProduct::DISCOUNT_PERCENT === $pricing['discount_type'] && $pricing['discount_value'] > 0 ) {
			/* translators: %s: percentage */
			$extras[] = sprintf( __( '%s%% off every item in this box', 'u2code-build-a-box-for-woocommerce' ), wc_format_localized_decimal( $pricing['discount_value'] ) );
		}

		if ( $pricing['base_fee'] > 0 ) {
			/* translators: %s: fee */
			$extras[] = sprintf( __( 'Box fee: %s', 'u2code-build-a-box-for-woocommerce' ), wc_price( $this->displayAmount( $box, $pricing['base_fee'] ) ) );
		}

		return $extras;
	}

	/**
	 * Label templates for the script and the first render. Placeholders: {selected}, {size}, {remaining}, {over},
	 * {name}, {min}, {max}.
	 *
	 * @param array $layout Layout values.
	 *
	 * @return array<string, string>
	 */
	private function labels( array $layout ): array {
		return array(
			'selected'       => $layout['label_selected'],
			'remaining'      => $layout['label_remaining'],
			'full'           => $layout['label_full'],
			'ready'          => __( 'Your box is ready', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {over} is a placeholder; keep it as it is. */
			'over'           => __( 'Remove {over} to fit the box', 'u2code-build-a-box-for-woocommerce' ),
			'boxFull'        => __( 'The box is full', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {name} and {max} are placeholders; keep them as they are. */
			'itemMax'        => __( 'No more {name} available for this box', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {name} and {min} are placeholders; keep them as they are. */
			'itemMin'        => __( 'Every box has at least {min} {name}', 'u2code-build-a-box-for-woocommerce' ),
			'loadError'      => __( 'The items could not be loaded. Please try again.', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {remaining} and {group} are placeholders; keep them as they are. */
			'groupRemaining' => __( 'Choose {remaining} more from {group}', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {over} and {group} are placeholders; keep them as they are. */
			'groupOver'      => __( 'Remove {over} from {group}', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {group} is a placeholder; keep it as it is. */
			'groupFull'      => __( '{group} is full', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {group} is a placeholder; keep it as it is. */
			'groupFirst'     => __( 'Fill {group} first', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {selected}, {min} and {max} are placeholders; keep them as they are. */
			'groupCount'     => __( '{selected} of {size}', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {amount} is a placeholder; keep it as it is. */
			'valueBelow'     => __( 'Add {amount} more to reach the minimum box value', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {amount} is a placeholder; keep it as it is. */
			'valueAbove'     => __( 'Remove items worth {amount} to stay within the box value', 'u2code-build-a-box-for-woocommerce' ),
		);
	}

	/**
	 * Count and message for the first render, the same wording the script uses.
	 */
	private function status( int $chosen, int $sizeMin, ?int $sizeMax, array $labels ): array {
		if ( null === $sizeMax ) {
			$size = $sizeMin . '+';
		} elseif ( $sizeMin === $sizeMax ) {
			$size = (string) $sizeMax;
		} else {
			$size = $sizeMin . "\u{2013}" . $sizeMax;
		}

		$values = array(
			'{selected}'  => $chosen,
			'{size}'      => $size,
			'{remaining}' => max( 0, $sizeMin - $chosen ),
			'{over}'      => null === $sizeMax ? 0 : max( 0, $chosen - $sizeMax ),
		);

		if ( $chosen < $sizeMin ) {
			$message = $labels['remaining'];
		} elseif ( null !== $sizeMax && $chosen > $sizeMax ) {
			$message = $labels['over'];
		} elseif ( null !== $sizeMax && $chosen === $sizeMax ) {
			$message = $labels['full'];
		} else {
			$message = $labels['ready'];
		}

		$target = null === $sizeMax ? $sizeMin : $sizeMax;

		return array(
			'count'    => strtr( $labels['selected'], $values ),
			'message'  => strtr( $message, $values ),
			'progress' => $target > 0 ? min( 100, $chosen / $target * 100 ) : 0,
		);
	}

	/**
	 * Layout values as CSS custom properties on the form, so a theme or the customizer can restyle without code.
	 */
	private function style( array $layout ): string {
		$ratios = array(
			'square'    => '1 / 1',
			'portrait'  => '3 / 4',
			'landscape' => '4 / 3',
			'none'      => 'auto',
		);
		$props  = array(
			'--u2code-bab-columns'       => (string) (int) $layout['columns'],
			'--u2code-bab-columns-phone' => (string) (int) $layout['columns_phone'],
			'--u2code-bab-image-ratio'   => isset( $ratios[ $layout['image_ratio'] ] ) ? $ratios[ $layout['image_ratio'] ] : $ratios['square'],
		);

		// Colours are checked again here, at output: only a hex colour reaches the style attribute.
		$colors = array(
			'accent_color' => '--u2code-bab-accent',
			'button_color' => '--u2code-bab-button',
		);

		foreach ( $colors as $key => $property ) {
			$color = sanitize_hex_color( (string) $layout[ $key ] );

			if ( $color ) {
				$props[ $property ] = $color;
			}
		}

		$css = '';

		foreach ( $props as $name => $value ) {
			$css .= $name . ': ' . $value . '; ';
		}

		return trim( $css );
	}

	/**
	 * Prints a template part from inside another template.
	 */
	private function part(): callable {
		$files = $this->files();

		return static function ( string $key, array $args = array() ) use ( $files ): void {
			$files->includeTemplate( $key, $args );
		};
	}

	/**
	 * Items per page of the builder.
	 */
	public function pageSize( ?BoxProduct $box = null ): int {
		/**
		 * Items rendered with the product page; the rest load with "Show more".
		 *
		 * @param int             $size Items per page.
		 * @param BoxProduct|null $box  Box.
		 */
		return max( 6, (int) apply_filters( 'u2code_bab/builder/page_size', self::PAGE_SIZE, $box ) );
	}

	private function files(): FileManager {
		return ServiceContainer::instance()->get( FileManager::class );
	}
}
