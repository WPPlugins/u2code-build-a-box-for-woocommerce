<?php
namespace U2Code\BuildABox\Settings\Sections;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;
use U2Code\BuildABox\Settings\CustomOptions\CollapsibleCardOption;
use U2Code\BuildABox\Settings\CustomOptions\SwitchRowOption;

/**
 * A section of its own for an integration's options, such as "Tiered Pricing". It shows only while the plugin is
 * active, the integration is on and it has options.
 */
final class IntegrationSettingsSection extends SectionAbstract {

	/**
	 * Integration.
	 *
	 * @var PluginIntegrationAbstract
	 */
	private $integration;

	public function __construct( PluginIntegrationAbstract $integration ) {
		$this->integration = $integration;
	}

	/**
	 * Whether an integration gets a section.
	 */
	public static function wanted( PluginIntegrationAbstract $integration ): bool {
		return $integration->isActive() && $integration->isEnabled() && (bool) $integration->getSettings();
	}

	public function getSlug(): string {
		return sanitize_key( $this->integration->getSlug() );
	}

	public function getName(): string {
		return $this->integration->getSectionName();
	}

	public function getSettings(): array {
		$id     = 'u2code_bab_integration_' . $this->getSlug();
		$fields = array(
			array(
				'title'     => $this->integration->getTitle(),
				'desc'      => $this->integration->getDescription(),
				'id'        => $id,
				'type'      => CollapsibleCardOption::OPEN_TYPE,
				'open'      => true,
				'is_option' => false,
			),
		);

		foreach ( $this->integration->getSettings() as $setting ) {
			if ( empty( $setting['id'] ) ) {
				continue;
			}

			$fields[] = array(
				'id'      => (string) $setting['id'],
				'title'   => isset( $setting['title'] ) ? (string) $setting['title'] : '',
				'desc'    => isset( $setting['desc'] ) ? (string) $setting['desc'] : '',
				'type'    => SwitchRowOption::TYPE,
				'default' => isset( $setting['default'] ) && 'yes' === $setting['default'] ? 'yes' : 'no',
			);
		}

		$fields[] = array(
			'type'      => CollapsibleCardOption::CLOSE_TYPE,
			'id'        => $id . '_end',
			'is_option' => false,
		);

		return $fields;
	}
}
