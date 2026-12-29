<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Cart\CartItems;
use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;

/**
 * U2Code Product Addons (and Bespoke Product Options): options on the box itself, such as gift wrap, are added to the
 * box line. Items inside a box never carry options. Editing a box keeps its options filled in.
 */
class ProductAddons extends PluginIntegrationAbstract {

	const EDIT_ARG = 'u2code_pa_edit';

	public function getSlug(): string {
		return 'product-addons';
	}

	public function getTitle(): string {
		return 'U2Code Product Addons';
	}

	public function getDescription(): string {
		return __( 'Options on a box, such as gift wrap or a printed card, are priced on the box line and kept when the box is edited from the cart.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'u2code-product-addons-for-woocommerce', 'u2code-product-addons-for-woocommerce-premium', 'simple-product-addons', 'bespoke-product-options' );
	}

	protected function isPluginLoaded(): bool {
		return defined( 'U2CODE_PA_LOADED' );
	}

	public function getGroup(): string {
		return 'suite';
	}

	public function getIcon(): string {
		return 'u2code-product-addons-icon.svg';
	}

	public function getUrl(): string {
		return 'https://wordpress.org/plugins/u2code-product-addons-for-woocommerce/';
	}

	public function run(): void {
		add_filter( 'u2code_bab/cart/edit_url', array( $this, 'editUrl' ), 10, 3 );
		add_filter( 'u2code_pa/edit_link', array( $this, 'addonsEditLink' ), 10, 3 );
	}

	/**
	 * "Edit box" also asks Product Addons to fill in the box's options.
	 *
	 * @param string $url  Edit URL.
	 * @param string $key  Cart key.
	 * @param array  $item Cart item.
	 */
	public function editUrl( $url, $key, $item ) {
		return add_query_arg( self::EDIT_ARG, rawurlencode( (string) $key ), (string) $url );
	}

	/**
	 * Product Addons' own "Edit options" link on a box opens the same box editor.
	 *
	 * @param string $url  Link.
	 * @param array  $item Cart item.
	 * @param string $key  Cart key.
	 */
	public function addonsEditLink( $url, $item, $key ) {
		if ( ! is_array( $item ) || ! CartItems::isBox( $item ) ) {
			return $url;
		}

		/** This filter is documented in src/Modules/EditInCart/EditInCartModule.php */
		return (string) apply_filters( 'u2code_bab/cart/edit_url', add_query_arg( 'u2code_bab_edit', rawurlencode( (string) $key ), $item['data']->get_permalink() ), (string) $key, $item );
	}
}
