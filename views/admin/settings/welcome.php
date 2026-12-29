<?php
/**
 * Welcome card on the settings tab, until Getting started is done or the card is dismissed.
 *
 * @var array $args {
 *     @type string $logo_url            Plugin logo.
 *     @type string $getting_started_url Getting started page.
 *     @type string $new_box_url         New product screen with the Box type chosen.
 *     @type string $dismiss_url         Nonce link that hides the card.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="u2code-bab-welcome">
	<img class="u2code-bab-welcome__logo" src="<?php echo esc_url( $args['logo_url'] ); ?>" width="100" height="100" alt="">
	<div class="u2code-bab-welcome__body">
		<p class="u2code-bab-welcome__title">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: plugin name */
					__( 'Thanks for installing %s!', 'u2code-build-a-box-for-woocommerce' ),
					'<b>' . esc_html__( 'Build a Box', 'u2code-build-a-box-for-woocommerce' ) . '</b>'
				),
				array( 'b' => array() )
			);
			?>
		</p>
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to a new box product */
					__( 'Create %s, pick the items shoppers can choose from and set how many go in the box.', 'u2code-build-a-box-for-woocommerce' ),
					'<a href="' . esc_url( $args['new_box_url'] ) . '"><b>' . esc_html__( 'a box product', 'u2code-build-a-box-for-woocommerce' ) . '</b></a>'
				),
				array(
					'a' => array( 'href' => true ),
					'b' => array(),
				)
			);
			?>
		</p>
		<p class="u2code-bab-welcome__actions">
			<a class="button button-primary" href="<?php echo esc_url( $args['getting_started_url'] ); ?>"><?php esc_html_e( 'Getting started', 'u2code-build-a-box-for-woocommerce' ); ?></a>
		</p>
	</div>
	<a class="u2code-bab-welcome__dismiss" href="<?php echo esc_url( $args['dismiss_url'] ); ?>">
		<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m13.06 12 6.47-6.47-1.06-1.06L12 10.94 5.53 4.47 4.47 5.53 10.94 12l-6.47 6.47 1.06 1.06L12 13.06l6.47 6.47 1.06-1.06L13.06 12Z" fill="currentColor"/></svg>
		<span class="screen-reader-text"><?php esc_html_e( 'Dismiss', 'u2code-build-a-box-for-woocommerce' ); ?></span>
	</a>
</div>
