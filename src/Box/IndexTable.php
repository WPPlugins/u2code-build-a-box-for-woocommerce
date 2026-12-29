<?php
namespace U2Code\BuildABox\Box;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * Reverse lookup of box contents: which boxes contain a product, a variation or a term.
 * Every query goes through ready(), so nothing touches the table before it exists.
 */
class IndexTable {

	const NAME = 'u2code_bab_box_items';

	public static function name(): string {
		global $wpdb;

		return $wpdb->prefix . self::NAME;
	}

	public static function create(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::name();
		$collate = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				box_id bigint(20) unsigned NOT NULL,
				object_type varchar(20) NOT NULL,
				object_id bigint(20) unsigned NOT NULL,
				taxonomy varchar(32) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY object_lookup (object_type,object_id),
				KEY box_id (box_id)
			) {$collate};"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check right after dbDelta.
		$exists = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		update_option( Options::INDEX_READY, $exists ? 'yes' : 'no', true );
	}

	public static function ready(): bool {
		return 'yes' === get_option( Options::INDEX_READY );
	}

	/**
	 * Index rows for a box: its hand-picked items or its terms, never both.
	 *
	 * @return array<int, array{object_type: string, object_id: int, taxonomy: string}>
	 */
	public static function rowsFor( BoxProduct $box ): array {
		$rows = array();

		if ( BoxProduct::SOURCE_TERMS === $box->get_source( 'edit' ) ) {
			foreach ( $box->get_terms( 'edit' ) as $term ) {
				$rows[] = array(
					'object_type' => 'term',
					'object_id'   => (int) $term['term_id'],
					'taxonomy'    => (string) $term['taxonomy'],
				);
			}
		} else {
			foreach ( $box->get_items( 'edit' ) as $item ) {
				$rows[] = array(
					'object_type' => 'product',
					'object_id'   => (int) $item['id'],
					'taxonomy'    => '',
				);
			}
		}

		return $rows;
	}

	public static function replaceForBox( BoxProduct $box ): void {
		global $wpdb;

		if ( ! self::ready() ) {
			return;
		}

		self::deleteBox( $box->get_id() );

		foreach ( self::rowsFor( $box ) as $row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- own table.
			$wpdb->insert(
				self::name(),
				array(
					'box_id'      => $box->get_id(),
					'object_type' => $row['object_type'],
					'object_id'   => $row['object_id'],
					'taxonomy'    => $row['taxonomy'],
				),
				array( '%d', '%s', '%d', '%s' )
			);
		}
	}

	public static function deleteBox( int $boxId ): void {
		global $wpdb;

		if ( ! self::ready() ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		$wpdb->delete( self::name(), array( 'box_id' => $boxId ), array( '%d' ) );
	}

	/**
	 * Box IDs that contain any of the products (or their parents) or terms.
	 *
	 * @param int[] $productIds Products and variations.
	 * @param int[] $termIds    Terms.
	 *
	 * @return int[]
	 */
	public static function boxesContaining( array $productIds, array $termIds = array() ): array {
		global $wpdb;

		$productIds = array_values( array_filter( array_map( 'absint', $productIds ) ) );
		$termIds    = array_values( array_filter( array_map( 'absint', $termIds ) ) );

		if ( ! self::ready() || ( ! $productIds && ! $termIds ) ) {
			return array();
		}

		// An empty list still needs a placeholder: ID 0 never matches.
		$productIds = $productIds ? $productIds : array( 0 );
		$termIds    = $termIds ? $termIds : array( 0 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- own table, current values needed.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT box_id FROM {$wpdb->prefix}u2code_bab_box_items WHERE ( object_type = 'product' AND object_id IN (" . implode( ',', array_fill( 0, count( $productIds ), '%d' ) ) . ") ) OR ( object_type = 'term' AND object_id IN (" . implode( ',', array_fill( 0, count( $termIds ), '%d' ) ) . ') )',
				array_merge( $productIds, $termIds )
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	public static function drop(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- opt-in uninstall of the plugin's own table.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}u2code_bab_box_items" );

		delete_option( Options::INDEX_READY );
	}
}
