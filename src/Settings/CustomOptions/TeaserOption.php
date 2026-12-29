<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Modules\ModuleCatalogue;

/**
 * An information card for a module that is not installed: icon, title, a Premium label, description and an Upgrade
 * link. It has no input and stores nothing.
 */
class TeaserOption {

	const TYPE = 'u2code_bab_teaser';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::TYPE, array( $this, 'render' ) );
	}

	/**
	 * Render the card.
	 *
	 * @param array $field Field definition.
	 */
	public function render( $field ): void {
		$url = current_user_can( 'manage_options' ) ? ModuleCatalogue::upgradeUrl() : '';
		?>
		<tr class="u2code-bab-module-card u2code-bab-module-card--teaser">
			<td>
				<div class="u2code-bab-module-card__wrapper">
					<span class="u2code-bab-module-card__icon" aria-hidden="true">
						<?php echo wp_kses( isset( $field['icon'] ) ? (string) $field['icon'] : '', ModuleOption::iconTags() ); ?>
					</span>
					<div class="u2code-bab-module-card__description">
						<h4>
							<?php echo esc_html( isset( $field['title'] ) ? (string) $field['title'] : '' ); ?>
							<span class="u2code-bab-tag u2code-bab-tag--premium"><?php esc_html_e( 'Premium', 'u2code-build-a-box-for-woocommerce' ); ?></span>
						</h4>
						<p class="description"><?php echo esc_html( isset( $field['desc'] ) ? (string) $field['desc'] : '' ); ?></p>
						<?php if ( $url ) : ?>
							<a class="u2code-bab-module-card__link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Upgrade', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
						<?php endif; ?>
					</div>
				</div>
			</td>
		</tr>
		<?php
	}
}
