<?php
namespace U2Code\BuildABox\Frontend;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Product\BoxProduct;

/**
 * How the builder looks: one place that reads the layout options, with defaults and allowed values.
 *
 * Options are stored as u2code_bab_layout_<key> by the customizer module; with the module off, the defaults apply. A box can
 * override the layout and desktop columns on its own product tab.
 */
class LayoutSettings {

	const PREFIX = 'u2code_bab_layout_';

	/**
	 * Whether stored options apply; the customizer module turns this on. Off: the defaults.
	 *
	 * @var bool
	 */
	private static $useStored = false;

	public static function useStoredOptions( bool $use ): void {
		self::$useStored = $use;
	}

	/**
	 * Key => array( default, allowed values or a callable sanitiser ).
	 *
	 * @return array<string, array{0: mixed, 1: mixed}>
	 */
	public static function schema(): array {
		return array(
			'layout'            => array( 'grid', array( 'grid', 'list' ) ),
			'position'          => array( 'summary', array( 'summary', 'wide' ) ),
			'columns'           => array( 4, array( 2, 3, 4, 5, 6 ) ),
			'columns_phone'     => array( 2, array( 1, 2 ) ),
			'image_ratio'       => array( 'square', array( 'square', 'portrait', 'landscape', 'none' ) ),
			'short_description' => array( 'hide', array( 'show', 'hide' ) ),
			'item_prices'       => array( 'show', array( 'show', 'hide' ) ),
			'control'           => array( 'stepper', array( 'stepper', 'tap' ) ),
			'counter'           => array( 'bar', array( 'text', 'bar', 'slots' ) ),
			'phone_summary'     => array( 'sticky', array( 'sticky', 'static' ) ),
			'accent_color'      => array( '', 'sanitize_hex_color' ),
			'button_color'      => array( '', 'sanitize_hex_color' ),
			'out_of_stock'      => array( 'disabled', array( 'disabled', 'hide' ) ),
			'label_selected'    => array( '', 'sanitize_text_field' ),
			'label_remaining'   => array( '', 'sanitize_text_field' ),
			'label_full'        => array( '', 'sanitize_text_field' ),
			'label_add'         => array( '', 'sanitize_text_field' ),
		);
	}

	/**
	 * Default wording of the label templates. Empty options fall back to these, so translations apply.
	 *
	 * @return array<string, string>
	 */
	public static function defaultLabels(): array {
		return array(
			/* translators: {selected} and {size} are placeholders; keep them as they are. */
			'label_selected'  => __( '{selected} of {size} selected', 'u2code-build-a-box-for-woocommerce' ),
			/* translators: {remaining} is a placeholder; keep it as it is. */
			'label_remaining' => __( 'Choose {remaining} more', 'u2code-build-a-box-for-woocommerce' ),
			'label_full'      => __( 'Your box is full', 'u2code-build-a-box-for-woocommerce' ),
			'label_add'       => __( 'Add box to cart', 'u2code-build-a-box-for-woocommerce' ),
		);
	}

	/**
	 * A value, sanitised against the schema. Unknown keys return null.
	 *
	 * @param string $key   Key without the prefix.
	 * @param mixed  $value Raw value.
	 *
	 * @return mixed
	 */
	public static function sanitize( string $key, $value ) {
		$schema = self::schema();

		if ( ! isset( $schema[ $key ] ) ) {
			return null;
		}

		list( $default, $rule ) = $schema[ $key ];

		if ( is_array( $rule ) ) {
			foreach ( $rule as $allowed ) {
				if ( (string) $allowed === (string) $value ) {
					return $allowed;
				}
			}

			return $default;
		}

		$clean = call_user_func( $rule, is_scalar( $value ) ? (string) $value : '' );

		return null === $clean ? $default : $clean;
	}

	/**
	 * All values for a box: the customizer's options (or the given unsaved values), then the box's own layout
	 * and columns.
	 *
	 * @param BoxProduct|null $box     Box, or null for the store defaults.
	 * @param array|null      $unsaved Values to use instead of the stored options (the customizer preview).
	 *
	 * @return array<string, mixed>
	 */
	public static function forBox( ?BoxProduct $box = null, ?array $unsaved = null ): array {
		$values = array();

		foreach ( self::schema() as $key => $entry ) {
			if ( null !== $unsaved ) {
				$raw = array_key_exists( $key, $unsaved ) ? $unsaved[ $key ] : $entry[0];
			} else {
				$raw = self::$useStored ? get_option( self::PREFIX . $key, $entry[0] ) : $entry[0];
			}

			$values[ $key ] = self::sanitize( $key, $raw );
		}

		foreach ( self::defaultLabels() as $key => $label ) {
			if ( '' === $values[ $key ] ) {
				$values[ $key ] = $label;
			}
		}

		if ( $box ) {
			if ( in_array( $box->get_layout(), array( 'grid', 'list' ), true ) ) {
				$values['layout'] = $box->get_layout();
			}

			if ( $box->get_columns() >= 2 && $box->get_columns() <= 6 ) {
				$values['columns'] = $box->get_columns();
			}

			if ( ! $box->isPricedPerItem() ) {
				$values['item_prices'] = 'hide';
			}
		}

		/**
		 * Builder layout for a box, after options and the box's own overrides.
		 *
		 * @param array           $values Layout values.
		 * @param BoxProduct|null $box    Box.
		 */
		return (array) apply_filters( 'u2code_bab/layout/values', $values, $box );
	}

	/**
	 * Option names, for the uninstaller and the customizer.
	 *
	 * @return string[]
	 */
	public static function optionNames(): array {
		return array_map(
			function ( $key ) {
				return self::PREFIX . $key;
			},
			array_keys( self::schema() )
		);
	}
}
