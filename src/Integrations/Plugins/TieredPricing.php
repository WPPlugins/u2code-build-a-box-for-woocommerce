<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * Tiered Pricing Table: tiers on a fixed-price box apply by the number of boxes. Items inside a box keep the box's
 * pricing; inside boxes priced per item they can follow their own tiers when the store owner allows it.
 */
class TieredPricing extends PluginIntegrationAbstract {

	public function getSlug(): string {
		return 'tiered-pricing';
	}

	public function getTitle(): string {
		return 'Tiered Pricing Table';
	}

	public function getDescription(): string {
		return __( 'Quantity tiers on a fixed-price box apply by the number of boxes. Items inside a box keep the box\'s price.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'tier-pricing-table', 'tiered-pricing-table', 'tier-pricing-table-premium' );
	}

	protected function isPluginLoaded(): bool {
		return function_exists( 'tpt_fs' );
	}

	public function getGroup(): string {
		return 'suite';
	}

	public function getIcon(): string {
		return 'tiered-pricing-icon.png';
	}

	public function getUrl(): string {
		return 'https://wordpress.org/plugins/tier-pricing-table/';
	}

	public function getSectionName(): string {
		return 'Tiered Pricing';
	}

	public function getSettings(): array {
		return array(
			array(
				'id'      => Options::TIERED_PRICING_ITEMS,
				'title'   => __( 'Tiers for items in boxes priced per item', 'u2code-build-a-box-for-woocommerce' ),
				'desc'    => __( 'Items inside a box priced per item follow their own quantity tiers, before the box discount. Off: they use their regular price.', 'u2code-build-a-box-for-woocommerce' ),
				'default' => 'no',
			),
		);
	}

	public function run(): void {
		add_filter( 'tiered_pricing_table/cart/need_price_recalculation', array( $this, 'needsTieredPrice' ), 20, 2 );
		add_filter( 'tiered_pricing_table/cart/need_price_recalculation/item', array( $this, 'needsTieredPrice' ), 20, 2 );
	}

	/**
	 * Which box lines Tiered Pricing may price:
	 * - a fixed-price box line: yes (its tiers count boxes);
	 * - the line of a box priced per item: no (it is the box fee);
	 * - items in a fixed-price box: no (they are included);
	 * - items in a box priced per item: only with the "items follow their own tiers" setting.
	 *
	 * @param bool  $need Recalculate.
	 * @param array $item Cart item.
	 */
	public function needsTieredPrice( $need, $item ) {
		if ( ! $need || ! is_array( $item ) ) {
			return $need;
		}

		if ( CartItems::isBox( $item ) ) {
			return $item['data'] instanceof BoxProduct && ! $item['data']->isPricedPerItem();
		}

		if ( CartItems::isChild( $item ) ) {
			$box = $this->boxOf( $item );

			return $box && $box->isPricedPerItem() && 'yes' === get_option( Options::TIERED_PRICING_ITEMS, 'no' );
		}

		return $need;
	}

	private function boxOf( array $item ): ?BoxProduct {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		$line = WC()->cart->get_cart_item( (string) $item[ CartItems::PARENT ] );

		return $line && $line['data'] instanceof BoxProduct ? $line['data'] : null;
	}
}
