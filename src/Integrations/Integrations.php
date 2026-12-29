<?php
namespace U2Code\BuildABox\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Integration registry. Concrete integrations are added in later milestones.
 */
class Integrations {

	/**
	 * Registered integrations, by slug.
	 *
	 * @var array<string, PluginIntegrationAbstract>
	 */
	private $integrations = array();

	public function boot(): void {
		/**
		 * Plugin integrations.
		 *
		 * @param PluginIntegrationAbstract[] $integrations
		 */
		$integrations = apply_filters( 'u2code_bab/integrations/plugins', $this->coreIntegrations() );

		foreach ( (array) $integrations as $integration ) {
			if ( $integration instanceof PluginIntegrationAbstract ) {
				$this->integrations[ $integration->getSlug() ] = $integration;
			}
		}

		foreach ( $this->integrations as $integration ) {
			if ( $integration->isActive() && $integration->isEnabled() ) {
				$integration->run();
			}
		}
	}

	/**
	 * Registered integrations.
	 *
	 * @return array<string, PluginIntegrationAbstract>
	 */
	/**
	 * Integrations that ship in every build.
	 *
	 * @return PluginIntegrationAbstract[]
	 */
	protected function coreIntegrations(): array {
		return array(
			new Plugins\TieredPricing(),
			new Plugins\ProductAddons(),
			new Plugins\Multicurrency(),
			new Plugins\Paperwork(),
			new Plugins\Subscriptions(),
			new Plugins\MixAndMatch(),
			new Plugins\ProductBundles(),
			new Plugins\Wpml(),
		);
	}

	public function all(): array {
		return $this->integrations;
	}
}
