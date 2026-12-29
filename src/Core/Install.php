<?php
namespace U2Code\BuildABox\Core;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\IndexTable;

/**
 * Activation and schema upgrades. Prints nothing and never queries a table before creating it.
 */
final class Install {

	const DB_VERSION = '2';

	public static function activate(): void {
		self::install();
		update_option( Options::SHOW_ACTIVATION_NOTICE, 'yes', false );
	}

	public static function maybeUpgrade(): void {
		if ( get_option( Options::DB_VERSION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	private static function install(): void {
		IndexTable::create();
		add_option( Options::INSTALLED_VERSION, U2CODE_BAB_VERSION, '', false );
		add_option( Options::ACTIVATED_AT, time(), '', false );
		update_option( Options::DB_VERSION, self::DB_VERSION, false );
	}
}
