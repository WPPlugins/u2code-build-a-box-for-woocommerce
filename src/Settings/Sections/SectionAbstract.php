<?php
namespace U2Code\BuildABox\Settings\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * One section of the settings tab.
 */
abstract class SectionAbstract {

	/**
	 * Section slug; '' for the first section.
	 */
	abstract public function getSlug(): string;

	abstract public function getName(): string;

	/**
	 * WooCommerce settings fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	abstract public function getSettings(): array;
}
