<?php
/**
 * The plugin bar above the section links: name, edition, setup progress, Upgrade and Contact us.
 *
 * @var array $args {
 *     @type string $edition     free or premium.
 *     @type string $upgrade_url Upgrade page, or empty.
 *     @type string $contact_url Contact page.
 *     @type string $setup_url   Getting started page while setup is not done, or empty.
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_premium = 'premium' === $args['edition'];
?>
<div class="u2code-bab-bar">
	<div class="u2code-bab-bar__text">
		<div class="u2code-bab-bar__inner">
			<span class="u2code-bab-bar__name"><?php esc_html_e( 'Build a Box', 'u2code-build-a-box-for-woocommerce' ); ?></span>
			<span class="u2code-bab-tag <?php echo $u2code_bab_premium ? 'u2code-bab-tag--premium' : 'u2code-bab-tag--free'; ?>">
				<?php echo $u2code_bab_premium ? esc_html__( 'Premium', 'u2code-build-a-box-for-woocommerce' ) : esc_html__( 'Free', 'u2code-build-a-box-for-woocommerce' ); ?>
			</span>
			<?php if ( $args['setup_url'] ) : ?>
				<a class="u2code-bab-setup" href="<?php echo esc_url( $args['setup_url'] ); ?>">
					<span class="u2code-bab-setup__ring" aria-hidden="true">
						<svg viewBox="0 0 36 36" focusable="false"><circle class="u2code-bab-setup__track" cx="18" cy="18" r="15.915"></circle></svg>
					</span>
					<span><?php esc_html_e( 'Getting started', 'u2code-build-a-box-for-woocommerce' ); ?></span>
					<span class="u2code-bab-setup__sep" aria-hidden="true">&middot;</span>
					<span class="u2code-bab-setup__link"><?php esc_html_e( 'Continue', 'u2code-build-a-box-for-woocommerce' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
	<div class="u2code-bab-bar__buttons">
		<div class="u2code-bab-bar__inner">
			<?php if ( $args['upgrade_url'] ) : ?>
				<a class="u2code-bab-button u2code-bab-button--accent" href="<?php echo esc_url( $args['upgrade_url'] ); ?>">
					<svg class="u2code-bab-button__icon u2code-bab-button__icon--fill" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
					<?php esc_html_e( 'Upgrade to premium', 'u2code-build-a-box-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
			<a class="u2code-bab-button u2code-bab-button--default" href="<?php echo esc_url( $args['contact_url'] ); ?>" target="_blank" rel="noopener">
				<svg class="u2code-bab-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
				<?php esc_html_e( 'Contact us', 'u2code-build-a-box-for-woocommerce' ); ?>
			</a>
		</div>
	</div>
</div>
