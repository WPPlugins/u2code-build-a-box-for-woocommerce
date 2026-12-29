<?php
namespace U2Code\BuildABox\Core;

defined( 'ABSPATH' ) || exit;

use RuntimeException;

/**
 * A minimal service registry, keyed by class name.
 */
final class ServiceContainer {

	/**
	 * Singleton.
	 *
	 * @var ServiceContainer|null
	 */
	private static $instance = null;

	/**
	 * Registered services.
	 *
	 * @var array<string, object>
	 */
	private $services = array();

	private function __construct() {}

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function add( string $id, $service ): void {
		$this->services[ $id ] = $service;
	}

	public function has( string $id ): bool {
		return isset( $this->services[ $id ] );
	}

	/**
	 * Fetch a registered service.
	 *
	 * @param string $id Class name or id.
	 *
	 * @return mixed
	 * @throws RuntimeException When the service is not registered.
	 */
	public function get( string $id ) {
		if ( ! isset( $this->services[ $id ] ) ) {
			throw new RuntimeException( 'Unknown service: ' . esc_html( $id ) );
		}

		return $this->services[ $id ];
	}

	/**
	 * Tests only: forget every service.
	 */
	public static function reset(): void {
		self::$instance = null;
	}
}
