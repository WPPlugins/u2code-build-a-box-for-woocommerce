<?php
/**
 * "Box contents" panel.
 *
 * @var array $args {
 *     @type \U2Code\BuildABox\Product\BoxProduct $box
 *     @type array $items   Picked items: id, name, sku (or #ID), min, max, all_variations, is_variable.
 *     @type array $terms   taxonomy => [ term_id => name ].
 *     @type array $left_out id => name.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_box = $args['box'];
?>
<div id="u2code_bab_contents_panel" class="panel woocommerce_options_panel hidden u2code-bab-panel">
	<div class="options_group">
		<?php
		woocommerce_wp_radio(
			array(
				'id'      => 'u2code_bab_source',
				'label'   => __( 'Items come from', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => $u2code_bab_box->get_source( 'edit' ),
				'options' => array(
					'items' => __( 'Products I choose', 'u2code-build-a-box-for-woocommerce' ),
					'terms' => __( 'Categories and tags (updates itself as you add products)', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		?>
	</div>

	<div class="options_group u2code-bab-source-group" data-source="items">
		<p class="form-field">
			<label for="u2code_bab_item_search"><?php esc_html_e( 'Add items', 'u2code-build-a-box-for-woocommerce' ); ?></label>
			<select class="wc-product-search" id="u2code_bab_item_search"
				data-placeholder="<?php esc_attr_e( 'Search for a product or variation', 'u2code-build-a-box-for-woocommerce' ); ?>"
				data-action="woocommerce_json_search_products_and_variations"
				data-exclude_type="<?php echo esc_attr( \U2Code\BuildABox\Product\BoxProduct::TYPE . ',grouped,external' ); ?>"></select>
			<?php echo wp_kses_post( wc_help_tip( __( 'A variable product adds all its variations. To offer only some, add the variations themselves.', 'u2code-build-a-box-for-woocommerce' ) ) ); ?>
		</p>

		<table class="u2code-bab-items" aria-label="<?php esc_attr_e( 'Items in this box', 'u2code-build-a-box-for-woocommerce' ); ?>">
			<thead>
				<tr>
					<th class="u2code-bab-items__handle"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'u2code-build-a-box-for-woocommerce' ); ?></span></th>
					<th class="u2code-bab-items__name"><?php esc_html_e( 'Item', 'u2code-build-a-box-for-woocommerce' ); ?></th>
					<th class="u2code-bab-items__number"><?php esc_html_e( 'Minimum', 'u2code-build-a-box-for-woocommerce' ); ?></th>
					<th class="u2code-bab-items__number"><?php esc_html_e( 'Maximum', 'u2code-build-a-box-for-woocommerce' ); ?></th>
					<th class="u2code-bab-items__actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'u2code-build-a-box-for-woocommerce' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<tr class="u2code-bab-items__empty"<?php echo $args['items'] ? ' hidden' : ''; ?>>
					<td colspan="5"><?php esc_html_e( 'No items yet. Search above to add the products shoppers choose from.', 'u2code-build-a-box-for-woocommerce' ); ?></td>
				</tr>
				<?php foreach ( $args['items'] as $u2code_bab_i => $u2code_bab_item ) : ?>
					<tr class="u2code-bab-item" data-id="<?php echo esc_attr( $u2code_bab_item['id'] ); ?>">
						<td class="u2code-bab-items__handle" title="<?php esc_attr_e( 'Drag to reorder', 'u2code-build-a-box-for-woocommerce' ); ?>"><span class="u2code-bab-grip" aria-hidden="true"></span></td>
						<td class="u2code-bab-items__name">
							<span class="u2code-bab-items__title"><?php echo esc_html( $u2code_bab_item['name'] ); ?></span>
							<span class="u2code-bab-items__meta">
								<?php echo esc_html( $u2code_bab_item['sku'] ); ?>
								<?php if ( $u2code_bab_item['is_variable'] ) : ?>
									<span class="u2code-bab-badge"><?php esc_html_e( 'All variations', 'u2code-build-a-box-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</span>
							<input type="hidden" name="u2code_bab_items[<?php echo esc_attr( $u2code_bab_i ); ?>][id]" value="<?php echo esc_attr( $u2code_bab_item['id'] ); ?>" />
							<input type="hidden" name="u2code_bab_items[<?php echo esc_attr( $u2code_bab_i ); ?>][all_variations]" value="1" />
						</td>
						<td class="u2code-bab-items__number">
							<?php /* translators: %s: product name */ ?>
							<input type="number" min="0" step="1" name="u2code_bab_items[<?php echo esc_attr( $u2code_bab_i ); ?>][min]" value="<?php echo esc_attr( $u2code_bab_item['min'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Minimum of %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>" />
						</td>
						<td class="u2code-bab-items__number">
							<?php /* translators: %s: product name */ ?>
							<input type="number" min="1" step="1" name="u2code_bab_items[<?php echo esc_attr( $u2code_bab_i ); ?>][max]" value="<?php echo esc_attr( $u2code_bab_item['max'] ); ?>" placeholder="<?php esc_attr_e( 'No limit', 'u2code-build-a-box-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Maximum of %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>" />
						</td>
						<td class="u2code-bab-items__actions">
							<?php /* translators: %s: product name */ ?>
							<button type="button" class="u2code-bab-icon-button u2code-bab-item-remove" title="<?php esc_attr_e( 'Remove', 'u2code-build-a-box-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_item['name'] ) ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description u2code-bab-items-hint"><?php esc_html_e( 'A minimum makes an item part of every box. Leave the maximum empty for no limit.', 'u2code-build-a-box-for-woocommerce' ); ?></p>
	</div>

	<div class="options_group u2code-bab-source-group" data-source="terms">
		<p class="form-field">
			<label for="u2code_bab_terms_product_cat"><?php esc_html_e( 'Categories', 'u2code-build-a-box-for-woocommerce' ); ?></label>
			<select class="wc-category-search" multiple="multiple" id="u2code_bab_terms_product_cat" name="u2code_bab_terms_product_cat[]" data-return_id="id"
				data-placeholder="<?php esc_attr_e( 'Search for a category', 'u2code-build-a-box-for-woocommerce' ); ?>">
				<?php foreach ( $args['terms']['product_cat'] as $u2code_bab_id => $u2code_bab_name ) : ?>
					<option value="<?php echo esc_attr( $u2code_bab_id ); ?>" selected="selected"><?php echo esc_html( $u2code_bab_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="form-field">
			<label for="u2code_bab_terms_product_tag"><?php esc_html_e( 'Tags', 'u2code-build-a-box-for-woocommerce' ); ?></label>
			<select class="wc-taxonomy-term-search" multiple="multiple" id="u2code_bab_terms_product_tag" name="u2code_bab_terms_product_tag[]" data-taxonomy="product_tag" data-return_id="id"
				data-placeholder="<?php esc_attr_e( 'Search for a tag', 'u2code-build-a-box-for-woocommerce' ); ?>">
				<?php foreach ( $args['terms']['product_tag'] as $u2code_bab_id => $u2code_bab_name ) : ?>
					<option value="<?php echo esc_attr( $u2code_bab_id ); ?>" selected="selected"><?php echo esc_html( $u2code_bab_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="form-field">
			<label for="u2code_bab_left_out"><?php esc_html_e( 'Leave out', 'u2code-build-a-box-for-woocommerce' ); ?></label>
			<select class="wc-product-search" multiple="multiple" id="u2code_bab_left_out" name="u2code_bab_left_out[]"
				data-placeholder="<?php esc_attr_e( 'Products or variations to leave out', 'u2code-build-a-box-for-woocommerce' ); ?>"
				data-action="woocommerce_json_search_products_and_variations">
				<?php foreach ( $args['left_out'] as $u2code_bab_id => $u2code_bab_name ) : ?>
					<option value="<?php echo esc_attr( $u2code_bab_id ); ?>" selected="selected"><?php echo esc_html( $u2code_bab_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
		woocommerce_wp_text_input(
			array(
				'id'                => 'u2code_bab_term_item_max',
				'label'             => __( 'Maximum of each item', 'u2code-build-a-box-for-woocommerce' ),
				'value'             => $u2code_bab_box->get_term_item_max( 'edit' ),
				'type'              => 'number',
				'placeholder'       => __( 'No limit', 'u2code-build-a-box-for-woocommerce' ),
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
				'id'      => 'u2code_bab_sort',
				'label'   => __( 'Show items', 'u2code-build-a-box-for-woocommerce' ),
				'value'   => $u2code_bab_box->get_sort( 'edit' ),
				'options' => array(
					'manual'     => __( 'In the order you added them', 'u2code-build-a-box-for-woocommerce' ),
					'name'       => __( 'By name', 'u2code-build-a-box-for-woocommerce' ),
					'price'      => __( 'By price, lowest first', 'u2code-build-a-box-for-woocommerce' ),
					'menu_order' => __( 'By the products\' menu order', 'u2code-build-a-box-for-woocommerce' ),
				),
			)
		);
		?>
	</div>
</div>
