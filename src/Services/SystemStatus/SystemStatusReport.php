<?php
namespace U2Code\BuildABox\Services\SystemStatus;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Core\Options;
use U2Code\BuildABox\Core\ServiceContainer;
use U2Code\BuildABox\Modules\Modules;

/**
 * One table in WooCommerce → Status. Labels stay in English on purpose (support reads them).
 */
class SystemStatusReport {

	public function __construct() {
		add_action( 'woocommerce_system_status_report', array( $this, 'render' ) );
	}

	/**
	 * Report rows: label => value.
	 *
	 * @return array<string, string>
	 */
	public function rows(): array {
		$off = array();

		foreach ( ServiceContainer::instance()->get( Modules::class )->all() as $module ) {
			if ( ! $module->isEnabled() ) {
				$off[] = $module->getSlug();
			}
		}

		/**
		 * Edition label for the status report.
		 *
		 * @param string $edition
		 */
		$edition = (string) apply_filters( 'u2code_bab/edition', 'free' );

		return array(
			'Version'                  => sprintf( '%s (installed with %s)', U2CODE_BAB_VERSION, (string) get_option( Options::INSTALLED_VERSION, U2CODE_BAB_VERSION ) ),
			'Edition'                  => $edition,
			'Database version'         => (string) get_option( Options::DB_VERSION, '' ),
			'Modules off'              => $off ? implode( '; ', $off ) : 'none',
			'Delete data on uninstall' => 'yes' === get_option( Options::DELETE_DATA ) ? 'yes' : 'no',
		);
	}

	public function render(): void {
		?>
		<table class="wc_status_table widefat" cellspacing="0">
			<thead>
				<tr>
					<th colspan="3" data-export-label="U2Code Build a Box"><h2>U2Code Build a Box</h2></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $this->rows() as $label => $value ) : ?>
					<tr>
						<td data-export-label="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $label ); ?>:</td>
						<td class="help">&nbsp;</td>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
