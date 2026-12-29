<?php
/**
 * "Box rules" panel.
 *
 * @var array $args {
 *     @type \U2Code\BuildABox\Product\BoxProduct $box
 *     @type array  $teasers     Modules not installed: title, description.
 *     @type string $upgrade_url Upgrade link, '' when none.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_box   = $args['box'];
$u2code_bab_max   = $u2code_bab_box->get_size_max( 'edit' );
$u2code_bab_exact = '' !== $u2code_bab_max && (int) $u2code_bab_max === $u2code_bab_box->get_size_min( 'edit' );
?>
<div id="u2code_bab_rules_panel" class="panel woocommerce_options_panel hidden u2code-bab-panel">
	<div class="options_group">
		<?php
		woocommerce_wp_select(
			array(
				'id'      => 'u2code_bab_size_mode',
				'label'   => __( 'Box size', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => $u2code_bab_exact ? 'exact' : 'range',
				'options' => array(
					'exact' => __( 'An exact number of items', 'u2code-build-a-box-for-woocommerce' ),
					'range' => __( 'A range of items', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'u2code_bab_size_min',
				'label'             => __( 'Items (minimum for a range)', 'u2code-build-a-box-for-woocommerce' ),
				'value'             => $u2code_bab_box->get_size_min( 'edit' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '1',
					'step' => '1',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => 'u2code_bab_size_max',
				'label'             => __( 'Maximum items', 'u2code-build-a-box-for-woocommerce' ),
				'value'             => $u2code_bab_exact ? '' : $u2code_bab_max,
				'type'              => 'number',
				'placeholder'       => __( 'No limit', 'u2code-build-a-box-for-woocommerce' ),
				'wrapper_class'     => 'u2code-bab-range-only',
				'custom_attributes' => array(
					'min'  => '1',
					'step' => '1',
				),
			)
		);
		?>
	</div>

	<div class="options_group">
		<?php
		woocommerce_wp_select(
			array(
				'id'          => 'u2code_bab_pricing_mode',
				'label'       => __( 'Price', 'u2code-build-a-box-for-woocommerce' ),
				'value'       => $u2code_bab_box->get_pricing_mode( 'edit' ),
				'options'     => array(
					'fixed'    => __( 'One fixed price for the box', 'u2code-build-a-box-for-woocommerce' ),
					'per_item' => __( 'The sum of the chosen items', 'u2code-build-a-box-for-woocommerce' ),
				),
				'desc_tip'    => true,
				'description' => __( 'A fixed price uses the Regular and Sale price on the General tab.', 'u2code-build-a-box-for-woocommerce' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => 'u2code_bab_discount_type',
				'label'         => __( 'Box discount', 'u2code-build-a-box-for-woocommerce' ),
				'value'         => $u2code_bab_box->get_discount_type( 'edit' ),
				'wrapper_class' => 'u2code-bab-per-item-only',
				'options'       => array(
					'none'    => __( 'No discount', 'u2code-build-a-box-for-woocommerce' ),
					'percent' => __( 'Percentage off each item', 'u2code-build-a-box-for-woocommerce' ),
					'fixed'   => __( 'Fixed amount off the box', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => 'u2code_bab_discount_value',
				'label'         => __( 'Discount', 'u2code-build-a-box-for-woocommerce' ),
				'value'         => wc_format_localized_decimal( $u2code_bab_box->get_discount_value( 'edit' ) ),
				'data_type'     => 'decimal',
				'wrapper_class' => 'u2code-bab-per-item-only u2code-bab-discount-only',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => 'u2code_bab_base_fee',
				/* translators: %s: currency symbol */
				'label'         => sprintf( __( 'Box fee (%s)', 'u2code-build-a-box-for-woocommerce' ), get_woocommerce_currency_symbol() ),
				'value'         => wc_format_localized_price( $u2code_bab_box->get_base_fee( 'edit' ) ),
				'data_type'     => 'price',
				'wrapper_class' => 'u2code-bab-per-item-only',
				'desc_tip'      => true,
				'description'   => __( 'Added to every box, for example for packaging.', 'u2code-build-a-box-for-woocommerce' ),
			)
		);
		?>
	</div>

	<div class="options_group">
		<?php
		woocommerce_wp_select(
			array(
				'id'      => 'u2code_bab_packing_mode',
				'label'   => __( 'Shipping', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => $u2code_bab_box->get_packing_mode( 'edit' ),
				'options' => array(
					'together' => __( 'Packed together in one box', 'u2code-build-a-box-for-woocommerce' ),
					'separate' => __( 'Each item ships on its own', 'u2code-build-a-box-for-woocommerce' ),
					'virtual'  => __( 'Nothing ships', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => 'u2code_bab_weight_mode',
				'label'         => __( 'Shipping weight', 'u2code-build-a-box-for-woocommerce' ),
				'value'         => $u2code_bab_box->get_weight_mode( 'edit' ),
				'wrapper_class' => 'u2code-bab-together-only',
				'options'       => array(
					'box_only'       => __( 'The box\'s own weight (Shipping tab)', 'u2code-build-a-box-for-woocommerce' ),
					'box_plus_items' => __( 'The box\'s weight plus the items inside', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		?>
	</div>

	<div class="options_group">
		<?php
		woocommerce_wp_select(
			array(
				'id'      => 'u2code_bab_layout',
				'label'   => __( 'Layout', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => $u2code_bab_box->get_layout( 'edit' ),
				'options' => array(
					'inherit' => __( 'Store default', 'u2code-build-a-box-for-woocommerce' ),
					'grid'    => __( 'Grid', 'u2code-build-a-box-for-woocommerce' ),
					'list'    => __( 'List', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'u2code_bab_columns',
				'label'   => __( 'Grid columns', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => (string) $u2code_bab_box->get_columns( 'edit' ),
				'options' => array(
					'0' => __( 'Store default', 'u2code-build-a-box-for-woocommerce' ),
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
			)
		);
		// The gift-note module adds this field.
		if ( apply_filters( 'u2code_bab/admin/gift_note_field', false ) ) {
			woocommerce_wp_checkbox(
				array(
					'id'          => 'u2code_bab_gift_note',
					'label'       => __( 'Gift note', 'u2code-build-a-box-for-woocommerce' ),
					'value'       => $u2code_bab_box->get_gift_note( 'edit' ) ? 'yes' : 'no',
					'description' => __( 'Let shoppers add a note for the recipient', 'u2code-build-a-box-for-woocommerce' ),
				)
			);
			echo '<input type="hidden" name="u2code_bab_gift_note_field" value="1" />';
		}
		?>
	</div>

	<?php if ( $args['teasers'] ) : ?>
		<div class="options_group u2code-bab-teasers">
			<?php foreach ( $args['teasers'] as $u2code_bab_teaser ) : ?>
				<p class="form-field">
					<span class="u2code-bab-teaser__title"><?php echo esc_html( $u2code_bab_teaser['title'] ); ?></span>
					<span class="u2code-bab-badge"><?php esc_html_e( 'Premium', 'u2code-build-a-box-for-woocommerce' ); ?></span>
					<?php echo esc_html( $u2code_bab_teaser['description'] ); ?>
					<?php if ( $args['upgrade_url'] ) : ?>
						<a href="<?php echo esc_url( $args['upgrade_url'] ); ?>"><?php esc_html_e( 'Upgrade', 'u2code-build-a-box-for-woocommerce' ); ?></a>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
