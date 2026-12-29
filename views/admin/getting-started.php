<?php
/**
 * Getting started page.
 *
 * @var array $args {
 *     @type array[] $steps   id, title, text, button, url, done, optional, disabled, skipped, skip_url, undo_url.
 *     @type bool    $marked  The setup was marked as done.
 *     @type array   $setup   done_url, undo_url.
 *     @type array[] $tips    title, text, url.
 *     @type array[] $plugins The other U2Code plugins: slug, name, text, icon, status, file, page_url, details_url,
 *                            activate_url, settings_url.
 *     @type array   $links   settings, integrations, contact, review ('' when not shown).
 * }
 */

defined( 'ABSPATH' ) || exit;

$u2code_bab_steps = $args['steps'];
$u2code_bab_next  = null;

foreach ( $u2code_bab_steps as $u2code_bab_i => $u2code_bab_step ) {
	if ( ! $u2code_bab_step['done'] && '' === $u2code_bab_step['disabled'] && null === $u2code_bab_next ) {
		$u2code_bab_next = $u2code_bab_i;
	}
}

$u2code_bab_total   = count( $u2code_bab_steps );
$u2code_bab_done    = count( array_filter( array_column( $u2code_bab_steps, 'done' ) ) );
$u2code_bab_left    = $u2code_bab_total - $u2code_bab_done;
$u2code_bab_percent = $u2code_bab_total ? (int) round( $u2code_bab_done / $u2code_bab_total * 100 ) : 0;
?>
<div class="wrap u2code-bab-gs">
	<div class="u2code-bab-gs__head">
		<div class="u2code-bab-gs__ring<?php echo $u2code_bab_left ? '' : ' u2code-bab-gs__ring--complete'; ?>">
			<svg viewBox="0 0 36 36" aria-hidden="true" focusable="false">
				<circle class="u2code-bab-gs__ring-track" cx="18" cy="18" r="15.915"></circle>
				<?php if ( $u2code_bab_percent > 0 ) : ?>
					<circle class="u2code-bab-gs__ring-bar" cx="18" cy="18" r="15.915" stroke-dasharray="<?php echo esc_attr( $u2code_bab_percent . ' 100' ); ?>"></circle>
				<?php endif; ?>
			</svg>
			<span class="u2code-bab-gs__ring-value"><?php echo esc_html( $u2code_bab_percent . '%' ); ?></span>
		</div>
		<div class="u2code-bab-gs__title">
			<h1><?php esc_html_e( 'Getting started with Build a Box', 'u2code-build-a-box-for-woocommerce' ); ?></h1>
			<p>
				<?php
				if ( $u2code_bab_left ) {
					echo esc_html(
						sprintf(
							/* translators: 1: steps done, 2: steps in total, 3: "N steps left" */
							__( '%1$d of %2$d steps done, %3$s', 'u2code-build-a-box-for-woocommerce' ),
							$u2code_bab_done,
							$u2code_bab_total,
							/* translators: %d: steps not done yet */
							sprintf( _n( '%d step left', '%d steps left', $u2code_bab_left, 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_left )
						)
					);
				} else {
					/* translators: %d: steps in total */
					echo esc_html( sprintf( __( 'All %d steps done. Your boxes are ready to sell.', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_total ) );
				}
				?>
				<?php if ( $u2code_bab_left && $args['marked'] ) : ?>
					<span class="u2code-bab-gs__muted">
						&middot; <?php esc_html_e( 'Setup marked as done', 'u2code-build-a-box-for-woocommerce' ); ?>
						&middot; <a href="<?php echo esc_url( $args['setup']['undo_url'] ); ?>"><?php esc_html_e( 'Show the steps again', 'u2code-build-a-box-for-woocommerce' ); ?></a>
					</span>
				<?php elseif ( $u2code_bab_left ) : ?>
					<span class="u2code-bab-gs__muted">
						&middot; <a href="<?php echo esc_url( $args['setup']['done_url'] ); ?>"><?php esc_html_e( 'Mark setup as done', 'u2code-build-a-box-for-woocommerce' ); ?></a>
					</span>
				<?php endif; ?>
			</p>
		</div>
		<div class="u2code-bab-gs__head-actions">
			<a class="button" href="<?php echo esc_url( $args['links']['settings'] ); ?>"><?php esc_html_e( 'Settings', 'u2code-build-a-box-for-woocommerce' ); ?></a>
			<a class="button" href="<?php echo esc_url( $args['links']['contact'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Contact us', 'u2code-build-a-box-for-woocommerce' ); ?></a>
		</div>
	</div>
	<hr class="wp-header-end">

	<div class="u2code-bab-gs__body">
		<div class="u2code-bab-gs__main">
			<div class="u2code-bab-gs__card">
				<ol class="u2code-bab-gs__steps">
					<?php foreach ( $u2code_bab_steps as $u2code_bab_i => $u2code_bab_step ) : ?>
						<?php
						$u2code_bab_class = '';
						if ( $u2code_bab_step['done'] ) {
							$u2code_bab_class = 'is-done' . ( $u2code_bab_step['skipped'] ? ' is-skipped' : '' );
						} elseif ( $u2code_bab_i === $u2code_bab_next ) {
							$u2code_bab_class = 'is-next';
						}
						?>
						<li class="u2code-bab-gs__step <?php echo esc_attr( $u2code_bab_class ); ?>">
							<span class="u2code-bab-gs__mark" aria-hidden="true">
								<?php if ( $u2code_bab_step['done'] ) : ?>
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
								<?php else : ?>
									<?php echo esc_html( (string) ( $u2code_bab_i + 1 ) ); ?>
								<?php endif; ?>
							</span>
							<div class="u2code-bab-gs__step-text">
								<h2>
									<?php echo esc_html( $u2code_bab_step['title'] ); ?>
									<?php if ( $u2code_bab_step['skipped'] ) : ?>
										<small><?php esc_html_e( 'skipped', 'u2code-build-a-box-for-woocommerce' ); ?></small>
									<?php elseif ( $u2code_bab_step['optional'] ) : ?>
										<small><?php esc_html_e( 'optional', 'u2code-build-a-box-for-woocommerce' ); ?></small>
									<?php endif; ?>
									<?php if ( $u2code_bab_step['done'] && ! $u2code_bab_step['skipped'] ) : ?>
										<span class="screen-reader-text"><?php esc_html_e( '(done)', 'u2code-build-a-box-for-woocommerce' ); ?></span>
									<?php endif; ?>
								</h2>
								<p><?php echo esc_html( $u2code_bab_step['text'] ); ?></p>
							</div>
							<div class="u2code-bab-gs__action">
								<?php if ( '' !== $u2code_bab_step['disabled'] ) : ?>
									<span class="u2code-bab-gs__muted"><?php echo esc_html( $u2code_bab_step['disabled'] ); ?></span>
								<?php elseif ( '' !== $u2code_bab_step['url'] ) : ?>
									<a class="button<?php echo $u2code_bab_i === $u2code_bab_next ? ' button-primary' : ''; ?>" href="<?php echo esc_url( $u2code_bab_step['url'] ); ?>"><?php echo esc_html( $u2code_bab_step['button'] ); ?></a>
								<?php endif; ?>
								<?php if ( $u2code_bab_step['skipped'] && ! empty( $u2code_bab_step['undo_url'] ) ) : ?>
									<a class="u2code-bab-gs__skip" href="<?php echo esc_url( $u2code_bab_step['undo_url'] ); ?>"><?php esc_html_e( 'Undo skip', 'u2code-build-a-box-for-woocommerce' ); ?></a>
								<?php elseif ( $u2code_bab_step['optional'] && ! $u2code_bab_step['done'] && ! empty( $u2code_bab_step['skip_url'] ) ) : ?>
									<a class="u2code-bab-gs__skip" href="<?php echo esc_url( $u2code_bab_step['skip_url'] ); ?>"><?php esc_html_e( 'Skip this step', 'u2code-build-a-box-for-woocommerce' ); ?></a>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>

			<?php if ( $args['plugins'] ) : ?>
				<div class="u2code-bab-gs__card u2code-bab-gs__gallery" data-u2code-bab-slider>
					<div class="u2code-bab-gs__card-head">
						<h2 id="u2code-bab-gs-plugins"><?php esc_html_e( 'Pairs with Build a Box', 'u2code-build-a-box-for-woocommerce' ); ?></h2>
						<div class="u2code-bab-gs__gallery-nav">
							<a href="<?php echo esc_url( $args['links']['integrations'] ); ?>"><?php esc_html_e( 'All integrations', 'u2code-build-a-box-for-woocommerce' ); ?></a>
							<button type="button" class="u2code-bab-gs__arrow" data-u2code-bab-slider-prev aria-label="<?php esc_attr_e( 'Previous plugins', 'u2code-build-a-box-for-woocommerce' ); ?>">
								<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M10 3L5 8l5 5"/></svg>
							</button>
							<button type="button" class="u2code-bab-gs__arrow" data-u2code-bab-slider-next aria-label="<?php esc_attr_e( 'Next plugins', 'u2code-build-a-box-for-woocommerce' ); ?>">
								<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M6 3l5 5-5 5"/></svg>
							</button>
						</div>
					</div>
					<ul class="u2code-bab-gs__plugins" data-u2code-bab-slider-track tabindex="0" aria-labelledby="u2code-bab-gs-plugins">
						<?php foreach ( $args['plugins'] as $u2code_bab_plugin ) : ?>
							<li class="u2code-bab-gs__plugin">
								<img src="<?php echo esc_url( $u2code_bab_plugin['icon'] ); ?>" width="36" height="36" alt="">
								<a class="u2code-bab-gs__plugin-name" href="<?php echo esc_url( $u2code_bab_plugin['page_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $u2code_bab_plugin['name'] ); ?></a>
								<p><?php echo esc_html( $u2code_bab_plugin['text'] ); ?></p>
								<div class="u2code-bab-gs__plugin-action">
									<?php if ( 'active' === $u2code_bab_plugin['status'] ) : ?>
										<span class="u2code-bab-gs__active">
											<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z" fill="currentColor"/></svg>
											<?php esc_html_e( 'Active', 'u2code-build-a-box-for-woocommerce' ); ?>
										</span>
										<?php if ( '' !== $u2code_bab_plugin['settings_url'] ) : ?>
											<a href="<?php echo esc_url( $u2code_bab_plugin['settings_url'] ); ?>"><?php esc_html_e( 'Settings', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
										<?php endif; ?>
									<?php elseif ( 'inactive' === $u2code_bab_plugin['status'] && '' !== $u2code_bab_plugin['activate_url'] && current_user_can( 'activate_plugin', $u2code_bab_plugin['file'] ) ) : ?>
										<a class="button" href="<?php echo esc_url( $u2code_bab_plugin['activate_url'] ); ?>"><?php esc_html_e( 'Activate', 'u2code-build-a-box-for-woocommerce' ); ?></a>
									<?php elseif ( 'not-installed' === $u2code_bab_plugin['status'] && current_user_can( 'install_plugins' ) ) : ?>
										<a class="button thickbox open-plugin-details-modal" href="<?php echo esc_url( $u2code_bab_plugin['details_url'] ); ?>"
											aria-label="<?php /* translators: %s: plugin name */ echo esc_attr( sprintf( __( 'Install %s', 'u2code-build-a-box-for-woocommerce' ), $u2code_bab_plugin['name'] ) ); ?>"
											data-title="<?php echo esc_attr( $u2code_bab_plugin['name'] ); ?>"><?php esc_html_e( 'Install and activate', 'u2code-build-a-box-for-woocommerce' ); ?></a>
									<?php else : ?>
										<a href="<?php echo esc_url( $u2code_bab_plugin['page_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more', 'u2code-build-a-box-for-woocommerce' ); ?> &rarr;</a>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>

		<div class="u2code-bab-gs__side">
			<div class="u2code-bab-gs__card">
				<div class="u2code-bab-gs__card-head">
					<h2><?php esc_html_e( 'Good to know', 'u2code-build-a-box-for-woocommerce' ); ?></h2>
				</div>
				<ul class="u2code-bab-gs__tips">
					<?php foreach ( $args['tips'] as $u2code_bab_tip ) : ?>
						<li>
							<a href="<?php echo esc_url( $u2code_bab_tip['url'] ); ?>"><?php echo esc_html( $u2code_bab_tip['title'] ); ?></a>
							<span><?php echo wp_kses( $u2code_bab_tip['text'], array( 'code' => array() ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>

	<div class="u2code-bab-gs__foot">
		<a href="<?php echo esc_url( $args['links']['settings'] ); ?>"><?php esc_html_e( 'Settings', 'u2code-build-a-box-for-woocommerce' ); ?></a>
		<a href="<?php echo esc_url( $args['links']['integrations'] ); ?>"><?php esc_html_e( 'Integrations', 'u2code-build-a-box-for-woocommerce' ); ?></a>
		<?php if ( '' !== $args['links']['review'] ) : ?>
			<a href="<?php echo esc_url( $args['links']['review'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'u2code-build-a-box-for-woocommerce' ); ?></a>
		<?php endif; ?>
	</div>
</div>
