<?php
namespace U2Code\BuildABox\Modules\Customizer;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Admin\Customizer\Customizer;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Frontend\AddToCartRenderer;
use U2Code\BuildABox\Frontend\LayoutSettings;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * The box builder's layout customizer. LayoutSettings holds the only schema and sanitiser.
 */
class LayoutCustomizer extends Customizer {

	public function id(): string {
		return 'layout';
	}

	public function optionPrefix(): string {
		return LayoutSettings::PREFIX;
	}

	public function defaults(): array {
		return array_map(
			function ( $entry ) {
				return $entry[0];
			},
			LayoutSettings::schema()
		);
	}

	public function sanitize( string $key, $value ) {
		return LayoutSettings::sanitize( $key, $value );
	}

	protected function previewRequest( array $raw ): array {
		return array(
			'sample' => isset( $raw['sample'] ) && 'fixed' === $raw['sample'] ? 'fixed' : 'per_item',
		);
	}

	public function renderPreview( array $values, array $request ): string {
		return $this->renderBox( PreviewBox::make( 'fixed' !== $request['sample'] ), $values );
	}

	/**
	 * The builder, and the sample product's name and price for the product page around it.
	 *
	 * @param array<string, mixed> $values  Values by key.
	 * @param array<string, mixed> $request Preview options.
	 *
	 * @return array<string, string>
	 */
	protected function previewData( array $values, array $request ): array {
		$box = PreviewBox::make( 'fixed' !== $request['sample'] );

		return array(
			'fragment' => $this->renderBox( $box, $values ),
			'title'    => esc_html( $box->get_name() ),
			'price'    => wp_kses_post( $box->get_price_html() ),
		);
	}

	private function renderBox( BoxProduct $box, array $values ): string {
		$renderer = ServiceContainer::instance()->get( AddToCartRenderer::class );

		$data = array_merge( $renderer->viewData( $box, $values ), array( 'preview' => true ) );

		return ServiceContainer::instance()->get( FileManager::class )->renderTemplate( 'frontend/add-to-cart/box', $data );
	}

	protected function frameAssets(): array {
		$files = ServiceContainer::instance()->get( FileManager::class );
		$meta  = $files->scriptMeta( 'frontend/builder' );

		return array(
			'styles' => array( add_query_arg( 'ver', U2CODE_BAB_VERSION, $files->assetUrl( 'frontend/box.css' ) ) ),
			'script' => add_query_arg( 'ver', $meta['version'], $files->assetUrl( 'build/frontend/builder.js' ) ),
		);
	}

	protected function appConfig(): array {
		$choice = function ( $value, $label, $description = '' ) {
			return array(
				'value'       => (string) $value,
				'label'       => $label,
				'description' => $description,
			);
		};

		return array(
			'title'       => __( 'Box builder layout', 'u2code-build-a-box-for-woocommerce' ),
			// What the summary says when the builder is placed full width under the product.
			'pointer'     => __( 'Choose the items for your box below', 'u2code-build-a-box-for-woocommerce' ),
			// The product image of the sample page: the same on every store, whatever placeholder the store sets.
			'placeholder' => ServiceContainer::instance()->get( FileManager::class )->assetUrl( 'admin/images/preview-box.svg' ),
			'note'        => __( 'A box can still choose its own layout and columns on its Box rules tab.', 'u2code-build-a-box-for-woocommerce' ),
			'samples'     => array(
				$choice( 'per_item', __( 'Priced per item', 'u2code-build-a-box-for-woocommerce' ) ),
				$choice( 'fixed', __( 'Fixed price', 'u2code-build-a-box-for-woocommerce' ) ),
			),
			'labels'      => LayoutSettings::defaultLabels(),
			'choices'     => array(
				'layout'            => array(
					$choice( 'grid', __( 'Grid', 'u2code-build-a-box-for-woocommerce' ), __( 'Cards with images', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'list', __( 'List', 'u2code-build-a-box-for-woocommerce' ), __( 'A table, one item per row', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'position'          => array(
					$choice( 'summary', __( 'Next to the image', 'u2code-build-a-box-for-woocommerce' ), __( 'Where add to cart usually is', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'wide', __( 'Full width', 'u2code-build-a-box-for-woocommerce' ), __( 'Under the image, room for more columns', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'columns'           => array_map(
					function ( $n ) use ( $choice ) {
						return $choice( $n, (string) $n );
					},
					array( 2, 3, 4, 5, 6 )
				),
				'columns_phone'     => array( $choice( 1, '1' ), $choice( 2, '2' ) ),
				'image_ratio'       => array(
					$choice( 'square', __( 'Square', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'portrait', __( 'Portrait', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'landscape', __( 'Landscape', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'none', __( 'No images', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'short_description' => array(
					$choice( 'hide', __( 'Hide', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'show', __( 'Show', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'item_prices'       => array(
					$choice( 'show', __( 'Show', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'hide', __( 'Hide', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'control'           => array(
					$choice( 'stepper', __( 'Steppers', 'u2code-build-a-box-for-woocommerce' ), __( 'Minus, quantity, plus', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'tap', __( 'Tap to add', 'u2code-build-a-box-for-woocommerce' ), __( 'One Add button, then steppers', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'counter'           => array(
					$choice( 'text', __( 'Text', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'bar', __( 'Progress bar', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'slots', __( 'Slots', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'phone_summary'     => array(
					$choice( 'sticky', __( 'Stays at the bottom', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'static', __( 'Under the items', 'u2code-build-a-box-for-woocommerce' ) ),
				),
				'out_of_stock'      => array(
					$choice( 'disabled', __( 'Show, greyed out', 'u2code-build-a-box-for-woocommerce' ) ),
					$choice( 'hide', __( 'Hide', 'u2code-build-a-box-for-woocommerce' ) ),
				),
			),
		);
	}
}
