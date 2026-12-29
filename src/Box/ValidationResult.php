<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

/**
 * Outcome of validating a box configuration: the normalised configuration and any errors.
 */
final class ValidationResult {

	/**
	 * Item ID => quantity per box, zeros removed.
	 *
	 * @var array<int, int>
	 */
	public $config;

	/**
	 * Error code => list of messages.
	 *
	 * @var array<string, string[]>
	 */
	public $errors = array();

	public function __construct( array $config ) {
		$this->config = $config;
	}

	public function add( string $code, string $message ): void {
		$this->errors[ $code ][] = $message;
	}

	public function isValid(): bool {
		return ! $this->errors;
	}

	/**
	 * Every message, flat.
	 *
	 * @return string[]
	 */
	public function messages(): array {
		return $this->errors ? array_merge( ...array_values( $this->errors ) ) : array();
	}

	public function count(): int {
		return (int) array_sum( $this->config );
	}
}
