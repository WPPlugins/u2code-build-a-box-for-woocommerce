<?php
namespace U2Code\BuildABox\Settings\Sections;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Settings\CustomOptions\CollapsibleCardOption;
use U2Code\BuildABox\Settings\CustomOptions\SwitchRowOption;
use U2Code\BuildABox\Settings\CustomOptions\IncludedLabelOption;

/**
 * General: the layout customizer on top (added by its module), then the cart settings in a card.
 */
class GeneralSection extends SectionAbstract {

	public function getSlug(): string {
		return '';
	}

	public function getName(): string {
		return __( 'General', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getSettings(): array {
		$settings = array(
			array(
				'title'     => __( 'Cart and orders', 'u2code-build-a-box-for-woocommerce' ),
				'desc'      => __( 'How boxes and the items inside them show in the cart, at checkout and in orders.', 'u2code-build-a-box-for-woocommerce' ),
				'id'        => 'u2code_bab_cart_options',
				'type'      => CollapsibleCardOption::OPEN_TYPE,
				'open'      => true,
				'is_option' => false,
			),
			array(
				'title'   => __( 'Items in a fixed-price box', 'u2code-build-a-box-for-woocommerce' ),
				'desc'    => __( 'The box has one price, so its items show this in place of a price: in the cart, at checkout, in orders and in e-mails.', 'u2code-build-a-box-for-woocommerce' ),
				'id'      => Options::CHILD_PRICE_LABEL,
				'type'    => IncludedLabelOption::TYPE,
				'default' => __( 'Included', 'u2code-build-a-box-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Count a box as one item', 'u2code-build-a-box-for-woocommerce' ),
				'desc'    => __( 'The cart item count shows boxes, not the items inside them.', 'u2code-build-a-box-for-woocommerce' ),
				'id'      => Options::COUNT_BOXES_AS_ONE,
				'type'    => SwitchRowOption::TYPE,
				'default' => 'yes',
			),
			array(
				'type'      => CollapsibleCardOption::CLOSE_TYPE,
				'id'        => 'u2code_bab_cart_options_end',
				'is_option' => false,
			),
		);

		/**
		 * Settings of the General section. The layout customizer module puts itself first.
		 *
		 * @param array $settings WooCommerce settings fields.
		 */
		return (array) apply_filters( 'u2code_bab/settings/general', $settings );
	}
}
