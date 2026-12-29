<?php
namespace U2Code\BuildABox\Core;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Box\IndexTable;
use U2Code\BuildABox\Product\BoxDataStore;
use U2Code\BuildABox\Product\BoxOnlyMeta;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * Runs from Freemius' after_uninstall hook. Deletes nothing unless the merchant opted in, because the hook also
 * fires when the free copy is deleted while moving to the premium build, which reads the same data.
 * Deletes only named options: no pattern queries.
 */
final class Uninstaller {

	public static function run(): void {
		if ( 'yes' !== get_option( Options::DELETE_DATA ) ) {
			return;
		}

		IndexTable::drop();

		foreach ( BoxProduct::boxProps() as $prop ) {
			delete_post_meta_by_key( BoxDataStore::META_PREFIX . $prop );
		}

		delete_post_meta_by_key( BoxOnlyMeta::KEY );

		// Settings the premium modules keep on boxes (named here so the free edition's uninstall removes them too).
		delete_post_meta_by_key( '_u2code_bab_sections' );
		delete_post_meta_by_key( '_u2code_bab_sizes' );

		foreach ( Options::all() as $name ) {
			delete_option( $name );
		}
	}
}
