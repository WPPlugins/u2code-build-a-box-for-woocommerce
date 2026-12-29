<?php
namespace U2Code\BuildABox\Settings\Sections;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Settings\Settings;
use U2Code\BuildABox\Core\FileManager;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Integrations\Integrations;
use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;
use U2Code\BuildABox\Settings\CustomOptions\IntegrationOption;
use U2Code\BuildABox\Settings\SuitePlugins;

/**
 * Integrations: the U2Code plugins in a panel (their integrations' switches on their tiles), then a card per
 * integration with another plugin, in groups.
 */
class IntegrationsSection extends SectionAbstract {

	/**
	 * Switches drawn on this screen, saved by VALUE_TYPE fields.
	 *
	 * @var array<int, array{id: string, default: string}>
	 */
	private $drawn = array();

	public function getSlug(): string {
		return 'integrations';
	}

	public function getName(): string {
		return __( 'Integrations', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getSettings(): array {
		$this->drawn = array();
		$byGroup     = array();

		foreach ( ServiceContainer::instance()->get( Integrations::class )->all() as $integration ) {
			$group = in_array( $integration->getGroup(), array( 'suite', 'compatibility', 'coexistence', 'translation' ), true ) ? $integration->getGroup() : 'compatibility';

			$byGroup[ $group ][] = $integration;
		}

		$fields = array(
			array(
				'type' => 'title',
				'id'   => 'u2code_bab_suite',
			),
			array(
				'type'      => IntegrationOption::PANEL_TYPE,
				'id'        => 'u2code_bab_suite_panel',
				'is_option' => false,
				'title'     => __( 'U2Code plugins', 'u2code-build-a-box-for-woocommerce' ),
				'desc'      => __( 'More free plugins from the makers of Build a Box.', 'u2code-build-a-box-for-woocommerce' ),
				'tiles'     => $this->tiles( isset( $byGroup['suite'] ) ? $byGroup['suite'] : array() ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'u2code_bab_suite',
			),
		);

		$groups = array(
			'compatibility' => array(
				'title' => __( 'Compatibility', 'u2code-build-a-box-for-woocommerce' ),
				'desc'  => __( 'Other plugins that change prices, options or orders. Each integration runs only while its plugin is active.', 'u2code-build-a-box-for-woocommerce' ),
			),
			'coexistence'   => array(
				'title' => __( 'Box and bundle plugins', 'u2code-build-a-box-for-woocommerce' ),
				'desc'  => __( 'Other plugins that sell bundles or boxes. Their products keep working next to yours.', 'u2code-build-a-box-for-woocommerce' ),
			),
			'translation'   => array(
				'title' => __( 'Translation', 'u2code-build-a-box-for-woocommerce' ),
				'desc'  => '',
			),
		);

		foreach ( $groups as $key => $group ) {
			if ( empty( $byGroup[ $key ] ) ) {
				continue;
			}

			$fields[] = array(
				'title' => $group['title'],
				'desc'  => $group['desc'],
				'type'  => 'title',
				'id'    => 'u2code_bab_integrations_' . $key,
			);

			foreach ( self::availableFirst( $byGroup[ $key ] ) as $integration ) {
				$fields[] = $this->card( $integration );
			}

			$fields[] = array(
				'type' => 'sectionend',
				'id'   => 'u2code_bab_integrations_' . $key,
			);
		}

		// The switches the cards and tiles draw: saved here, only while they are on the screen.
		foreach ( $this->drawn as $switch ) {
			$fields[] = array(
				'id'      => $switch['id'],
				'type'    => IntegrationOption::VALUE_TYPE,
				'default' => $switch['default'],
			);
		}

		return $fields;
	}

	/**
	 * A card for one integration.
	 */
	private function card( PluginIntegrationAbstract $integration ): array {
		$status = $integration->getStatus();

		return array(
			'type'      => IntegrationOption::TYPE,
			'id'        => 'u2code_bab_integration_card_' . $integration->getSlug(),
			'is_option' => false,
			'slug'      => $integration->getSlug(),
			'title'     => $integration->getTitle(),
			'desc'      => $integration->getDescription(),
			'icon'      => $this->iconUrl( $integration->getIcon() ),
			'url'       => $integration->getUrl(),
			'status'    => $status,
			'switch'    => $this->integrationSwitch( $integration, $status ),
			'options'   => $this->optionsUrl( $integration ),
		);
	}

	/**
	 * Tiles for the U2Code plugins: every plugin of the list, with its integration when there is one, then the
	 * integrations of U2Code plugins that are not on the list.
	 *
	 * @param PluginIntegrationAbstract[] $suite Integrations in the suite group.
	 *
	 * @return array[]
	 */
	private function tiles( array $suite ): array {
		$tiles = array();
		$used  = array();

		foreach ( SuitePlugins::all() as $slug => $plugin ) {
			$integration = null;

			foreach ( $suite as $candidate ) {
				if ( array_intersect( $candidate->getPluginFolders(), $plugin['folders'] ) ) {
					$integration = $candidate;
					break;
				}
			}

			$state  = SuitePlugins::state( $plugin );
			$status = $integration && $integration->isActive() ? 'active' : $state['status'];

			if ( $integration ) {
				$used[] = $integration->getSlug();
			}

			$tiles[] = array(
				'slug'         => $slug,
				'wporg'        => true,
				'name'         => $plugin['name'],
				'desc'         => $integration ? $integration->getDescription() : $plugin['text'],
				'icon'         => $this->iconUrl( $plugin['icon'] ),
				'status'       => $status,
				'file'         => $state['file'],
				'settings_url' => 'active' === $status && $plugin['settings'] ? admin_url( $plugin['settings'] ) : '',
				'switch'       => $integration ? $this->integrationSwitch( $integration, $status ) : null,
				'options'      => $integration ? $this->optionsUrl( $integration ) : '',
			);
		}

		foreach ( $suite as $integration ) {
			if ( in_array( $integration->getSlug(), $used, true ) ) {
				continue;
			}

			$status  = $integration->getStatus();
			$tiles[] = array(
				'slug'         => $integration->getSlug(),
				'wporg'        => false,
				'url'          => $integration->getUrl(),
				'name'         => $integration->getTitle(),
				'desc'         => $integration->getDescription(),
				'icon'         => $this->iconUrl( $integration->getIcon() ),
				'status'       => $status,
				'file'         => '',
				'settings_url' => '',
				'switch'       => $this->integrationSwitch( $integration, $status ),
				'options'      => $this->optionsUrl( $integration ),
			);
		}

		return $tiles;
	}

	/**
	 * The integration's on/off switch, when it has one and its plugin is active.
	 *
	 * @return array{name: string, checked: bool}|null
	 */
	private function integrationSwitch( PluginIntegrationAbstract $integration, string $status ): ?array {
		if ( 'active' !== $status || ! $integration->isSwitchable() ) {
			return null;
		}

		$this->drawn[] = array(
			'id'      => $integration->getOptionName(),
			'default' => 'yes',
		);

		return array(
			'name'    => $integration->getOptionName(),
			'checked' => $integration->isEnabled(),
		);
	}

	/**
	 * The integration's own section, when it has one (its plugin active, the integration on, options to set).
	 */
	private function optionsUrl( PluginIntegrationAbstract $integration ): string {
		return IntegrationSettingsSection::wanted( $integration ) ? Settings::url( sanitize_key( $integration->getSlug() ) ) : '';
	}

	private function iconUrl( string $file ): string {
		$file = sanitize_file_name( $file );

		return ServiceContainer::instance()->get( FileManager::class )->assetUrl( 'admin/integrations/' . ( $file ? $file : 'placeholder.png' ) );
	}

	/**
	 * Active plugins first, then installed ones, then the rest; each group keeps its order.
	 *
	 * @param PluginIntegrationAbstract[] $integrations Integrations.
	 *
	 * @return PluginIntegrationAbstract[]
	 */
	public static function availableFirst( array $integrations ): array {
		$sorted = array(
			'active'        => array(),
			'inactive'      => array(),
			'not-installed' => array(),
		);

		foreach ( $integrations as $integration ) {
			$status = $integration->getStatus();
			$key    = isset( $sorted[ $status ] ) ? $status : 'not-installed';

			$sorted[ $key ][] = $integration;
		}

		return array_merge( $sorted['active'], $sorted['inactive'], $sorted['not-installed'] );
	}
}
