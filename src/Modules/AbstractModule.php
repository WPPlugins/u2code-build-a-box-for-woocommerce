<?php
namespace U2Code\BuildABox\Modules;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;

/**
 * A switchable feature. A module that is off is constructed but never run, so it adds no hooks.
 */
abstract class AbstractModule {

	abstract public function getSlug(): string;

	abstract public function getName(): string;

	abstract public function getDescription(): string;

	abstract public function run(): void;

	public function isActiveByDefault(): bool {
		return true;
	}

	public function getOptionName(): string {
		return Options::moduleOption( $this->getSlug() );
	}

	public function isEnabled(): bool {
		return 'yes' === get_option( $this->getOptionName(), $this->isActiveByDefault() ? 'yes' : 'no' );
	}
}
