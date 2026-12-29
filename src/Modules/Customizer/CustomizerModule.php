<?php
namespace U2Code\BuildABox\Modules\Customizer;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Frontend\LayoutSettings;
use U2Code\BuildABox\Modules\AbstractModule;

/**
 * Layout customizer: the customizer with live preview at the top of Settings → General, and the stored layout
 * options on the storefront. Off: the builder uses the default layout (a box's own layout and columns still apply).
 */
class CustomizerModule extends AbstractModule {

	public function getSlug(): string {
		return 'customizer';
	}

	public function getName(): string {
		return __( 'Layout customizer', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getDescription(): string {
		return __( 'Choose how the box builder looks, with a live preview: grid or list, columns, images, steppers, counter, colours and wording.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function run(): void {
		LayoutSettings::useStoredOptions( true );

		if ( ! is_admin() ) {
			return;
		}

		$customizer = new LayoutCustomizer();

		add_filter(
			'u2code_bab/settings/general',
			function ( $settings ) use ( $customizer ) {
				// A title-less title/sectionend pair: the customizer closes WooCommerce's table and opens it again.
				return array_merge(
					array(
						array(
							'type' => 'title',
							'id'   => 'u2code_bab_layout',
						),
					),
					$customizer->settingsFields( __( 'Box builder layout', 'u2code-build-a-box-for-woocommerce' ) ),
					array(
						array(
							'type' => 'sectionend',
							'id'   => 'u2code_bab_layout',
						),
					),
					(array) $settings
				);
			}
		);
	}
}
