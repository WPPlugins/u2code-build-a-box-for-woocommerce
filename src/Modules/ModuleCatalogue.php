<?php
namespace U2Code\BuildABox\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Names and descriptions of modules sold separately. The Modules list (Settings → Advanced) shows the ones that are not installed as
 * plain information cards with a link; nothing here runs or checks anything.
 */
final class ModuleCatalogue {

	/**
	 * Slug => title and description.
	 *
	 * @return array<string, array{title: string, description: string}>
	 */
	public static function premium(): array {
		return array(
			'composition-rules' => array(
				'title'       => __( 'Sections and quotas', 'u2code-build-a-box-for-woocommerce' ),
				'description' => __( 'Split a box into sections, each with its own items and limits, such as 3 ales and 3 stouts, and let shoppers fill it step by step.', 'u2code-build-a-box-for-woocommerce' ),
			),
			'box-sizes'         => array(
				'title'       => __( 'Several box sizes', 'u2code-build-a-box-for-woocommerce' ),
				'description' => __( 'Offer 6, 12 or 24 items in one product, each size with its own price, plus a minimum box value and items that cost extra.', 'u2code-build-a-box-for-woocommerce' ),
			),
		);
	}

	public static function upgradeUrl(): string {
		$fs = function_exists( 'u2code_bab_fs' ) ? u2code_bab_fs() : null;

		return $fs ? (string) $fs->get_upgrade_url() : '';
	}
}
