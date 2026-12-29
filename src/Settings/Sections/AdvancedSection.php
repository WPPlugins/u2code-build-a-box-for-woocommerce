<?php
namespace U2Code\BuildABox\Settings\Sections;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\AbstractModule;
use U2Code\BuildABox\Modules\ModuleCatalogue;
use U2Code\BuildABox\Modules\Modules;
use U2Code\BuildABox\Settings\CustomOptions\ModuleOption;
use U2Code\BuildABox\Settings\CustomOptions\SwitchRowOption;
use U2Code\BuildABox\Settings\CustomOptions\TeaserOption;
use U2Code\BuildABox\Settings\CustomOptions\UtilitiesOption;

/**
 * Advanced: the utilities (data clean-up, box index), then the module switches in groups.
 */
class AdvancedSection extends SectionAbstract {

	/**
	 * Free modules by group; other registered modules and the catalogue's teasers are listed under Premium.
	 */
	const MODULE_GROUPS = array(
		'customizer'     => 'builder',
		'edit-in-cart'   => 'builder',
		'gift-note'      => 'builder',
		'shortcode'      => 'builder',
		'box-only-items' => 'catalogue',
	);

	public function getSlug(): string {
		return 'advanced';
	}

	public function getName(): string {
		return __( 'Advanced', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getSettings(): array {
		return array_merge( $this->utilitiesSettings(), $this->modulesSettings() );
	}

	/**
	 * Utilities: a tab per tool.
	 *
	 * @return array[]
	 */
	protected function utilitiesSettings(): array {
		return array(
			array(
				'title' => __( 'Utilities', 'u2code-build-a-box-for-woocommerce' ),
				'desc'  => __( 'Clean up the plugin\'s data and check the box index.', 'u2code-build-a-box-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'u2code_bab_utilities',
			),
			array(
				'type'      => UtilitiesOption::OPEN_TYPE,
				'id'        => 'u2code_bab_utilities_tabs',
				'is_option' => false,
				'title'     => __( 'When the plugin is deleted', 'u2code-build-a-box-for-woocommerce' ),
				'tabs'      => array(
					'cleanup' => array(
						'label' => __( 'Data clean up', 'u2code-build-a-box-for-woocommerce' ),
						'icon'  => self::icon( 'M12 5.5A2.25 2.25 0 0 0 9.878 7h4.244A2.251 2.251 0 0 0 12 5.5ZM12 4a3.751 3.751 0 0 0-3.675 3H5v1.5h1.27l.818 8.997a2.75 2.75 0 0 0 2.739 2.501h4.347a2.75 2.75 0 0 0 2.738-2.5L17.73 8.5H19V7h-3.325A3.751 3.751 0 0 0 12 4Zm4.224 4.5H7.776l.806 8.861a1.25 1.25 0 0 0 1.245 1.137h4.347a1.25 1.25 0 0 0 1.245-1.137l.805-8.861Z' ),
					),
					'index'   => array(
						'label' => __( 'Box index', 'u2code-build-a-box-for-woocommerce' ),
						'icon'  => self::icon( 'M4 6v11.5h16V6H4zm1.5 1.5h6V11h-6V7.5zm0 8.5v-3.5h6V16h-6zm13 0H13v-3.5h5.5V16zM13 11V7.5h5.5V11H13z', false ),
					),
				),
			),
			array(
				'title'   => __( 'Delete data on uninstall', 'u2code-build-a-box-for-woocommerce' ),
				'desc'    => __( 'When the plugin is deleted, also delete its settings and box data. Orders are never deleted.', 'u2code-build-a-box-for-woocommerce' ),
				'id'      => Options::DELETE_DATA,
				'type'    => SwitchRowOption::TYPE,
				'default' => 'no',
			),
			array(
				'type'      => UtilitiesOption::PANEL_TYPE,
				'id'        => 'u2code_bab_utilities_index',
				'is_option' => false,
				'tab'       => 'index',
				'title'     => __( 'Box index', 'u2code-build-a-box-for-woocommerce' ),
			),
			array(
				'type'      => UtilitiesOption::INDEX_TYPE,
				'id'        => 'u2code_bab_index_status',
				'is_option' => false,
			),
			array(
				'type'      => UtilitiesOption::CLOSE_TYPE,
				'id'        => 'u2code_bab_utilities_tabs_end',
				'is_option' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'u2code_bab_utilities',
			),
		);
	}

	/**
	 * Modules: a card per registered module and per module sold separately, in groups.
	 *
	 * @return array[]
	 */
	protected function modulesSettings(): array {
		$registry = ServiceContainer::instance()->get( Modules::class );
		$catalog  = ModuleCatalogue::premium();
		$groups   = array(
			'builder'   => array(
				'title' => __( 'Box builder', 'u2code-build-a-box-for-woocommerce' ),
				'cards' => array(),
				'on'    => 0,
				'total' => 0,
			),
			'catalogue' => array(
				'title' => __( 'Catalogue', 'u2code-build-a-box-for-woocommerce' ),
				'cards' => array(),
				'on'    => 0,
				'total' => 0,
			),
			'premium'   => array(
				'title' => __( 'Premium', 'u2code-build-a-box-for-woocommerce' ),
				'cards' => array(),
				'on'    => 0,
				'total' => 0,
			),
		);

		foreach ( $registry->all() as $slug => $module ) {
			$group = isset( self::MODULE_GROUPS[ $slug ] ) ? self::MODULE_GROUPS[ $slug ] : 'premium';

			$groups[ $group ]['cards'][] = array(
				'title'   => $module->getName(),
				'desc'    => $module->getDescription(),
				'id'      => $module->getOptionName(),
				'type'    => ModuleOption::TYPE,
				'default' => $module->isActiveByDefault() ? 'yes' : 'no',
				'icon'    => self::moduleIcon( $slug ),
			);
			++$groups[ $group ]['total'];
			$groups[ $group ]['on'] += $this->isOn( $module ) ? 1 : 0;
		}

		foreach ( $catalog as $slug => $info ) {
			if ( $registry->has( $slug ) ) {
				continue;
			}

			$groups['premium']['cards'][] = array(
				'title'     => $info['title'],
				'desc'      => $info['description'],
				'type'      => TeaserOption::TYPE,
				'icon'      => self::moduleIcon( $slug ),
				'is_option' => false,
			);
		}

		$fields = array(
			array(
				'title' => __( 'Modules', 'u2code-build-a-box-for-woocommerce' ),
				'desc'  => __( 'Turn off the features your store does not use. A module that is off adds nothing to your store.', 'u2code-build-a-box-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'u2code_bab_modules',
			),
		);

		foreach ( $groups as $key => $group ) {
			if ( ! $group['cards'] ) {
				continue;
			}

			$fields[] = array(
				'type'      => ModuleOption::GROUP_TYPE,
				'id'        => 'u2code_bab_module_group_' . $key,
				'is_option' => false,
				'title'     => $group['title'],
				'group'     => $key,
				'on'        => $group['on'],
				'total'     => $group['total'],
			);

			$fields = array_merge( $fields, $group['cards'] );
		}

		$fields[] = array(
			'type' => 'sectionend',
			'id'   => 'u2code_bab_modules',
		);

		return $fields;
	}

	private function isOn( AbstractModule $module ): bool {
		return 'yes' === get_option( $module->getOptionName(), $module->isActiveByDefault() ? 'yes' : 'no' );
	}

	/**
	 * A 24px icon from the WordPress icon set, by module.
	 */
	private static function moduleIcon( string $slug ): string {
		$icons = array(
			// Styles.
			'customizer'        => array( 'M12 4c-4.4 0-8 3.6-8 8v.1c0 4.1 3.2 7.5 7.2 7.9h.8c4.4 0 8-3.6 8-8s-3.6-8-8-8zm0 15V5c3.9 0 7 3.1 7 7s-3.1 7-7 7z', false ),
			// Pencil.
			'edit-in-cart'      => array( 'm19 7-3-3-8.5 8.5-1 4 4-1L19 7Zm-7 11.5H5V20h7v-1.5Z', false ),
			// Comment.
			'gift-note'         => array( 'M18 4H6c-1.1 0-2 .9-2 2v12.9c0 .6.5 1.1 1.1 1.1.3 0 .5-.1.8-.3L8.5 17H18c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm.5 11c0 .3-.2.5-.5.5H7.9l-2.4 2.4V6c0-.3.2-.5.5-.5h12c.3 0 .5.2.5.5v9z', false ),
			// Shortcode.
			'shortcode'         => array( 'M16 4.2v1.5h2.5v12.5H16v1.5h4V4.2h-4zM4.2 19.8h4v-1.5H5.8V5.8h2.5V4.2h-4l-.1 15.6zm5.1-3.1l1.4.6 4-10-1.4-.6-4 10z', false ),
			// Tag.
			'box-only-items'    => array( 'M4.75 4a.75.75 0 0 0-.75.75v7.826c0 .2.08.39.22.53l6.72 6.716a2.313 2.313 0 0 0 3.276-.001l5.61-5.611-.531-.53.532.528a2.315 2.315 0 0 0 0-3.264L13.104 4.22a.75.75 0 0 0-.53-.22H4.75ZM19 12.576a.815.815 0 0 1-.236.574l-5.61 5.611a.814.814 0 0 1-1.153 0L5.5 12.264V5.5h6.763l6.5 6.502a.816.816 0 0 1 .237.574ZM8.75 9.75a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z', false ),
			// Columns.
			'composition-rules' => array( 'M15 7.5h-5v10h5v-10Zm1.5 0v10H19a.5.5 0 0 0 .5-.5V8a.5.5 0 0 0-.5-.5h-2.5ZM6 7.5h2.5v10H6a.5.5 0 0 1-.5-.5V8a.5.5 0 0 1 .5-.5ZM6 6h13a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2Z', true ),
			// Resize.
			'box-sizes'         => array( 'M7 18h4.5v1.5h-7v-7H6V17L17 6h-4.5V4.5h7v7H18V7L7 18Z', false ),
		);

		// Anything else: a box.
		$icon = isset( $icons[ $slug ] ) ? $icons[ $slug ] : array( 'M5 5.5h14a.5.5 0 01.5.5v1.5a.5.5 0 01-.5.5H5a.5.5 0 01-.5-.5V6a.5.5 0 01.5-.5zM4 9.232A2 2 0 013 7.5V6a2 2 0 012-2h14a2 2 0 012 2v1.5a2 2 0 01-1 1.732V18a2 2 0 01-2 2H6a2 2 0 01-2-2V9.232zm1.5.268V18a.5.5 0 00.5.5h12a.5.5 0 00.5-.5V9.5h-13z', true );

		return self::icon( $icon[0], $icon[1] );
	}

	private static function icon( string $path, bool $evenOdd = true ): string {
		$rule = $evenOdd ? ' fill-rule="evenodd" clip-rule="evenodd"' : '';

		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . esc_attr( $path ) . '"' . $rule . '/></svg>';
	}
}
