<?php
namespace U2Code\BuildABox\Settings\CustomOptions;

defined( 'ABSPATH' ) || exit;

/**
 * A collapsible card around a group of settings, in the layout customizer's look.
 *
 * Two field types wrap the group: OPEN_TYPE (title, desc, id, open) and CLOSE_TYPE. The card is a native <details>
 * element, so it needs no script and keeps the fields inside it in the settings form. Put the pair outside any
 * title/sectionend pair: the rows inside are not table rows.
 */
class CollapsibleCardOption {

	const OPEN_TYPE = 'u2code_bab_card_open';

	const CLOSE_TYPE = 'u2code_bab_card_close';

	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::OPEN_TYPE, array( $this, 'renderOpen' ) );
		add_action( 'woocommerce_admin_field_' . self::CLOSE_TYPE, array( $this, 'renderClose' ) );
	}

	/**
	 * Card head and the start of its body.
	 *
	 * @param array $field Field definition.
	 */
	public function renderOpen( $field ): void {
		$id    = isset( $field['id'] ) ? (string) $field['id'] : '';
		$title = isset( $field['title'] ) ? (string) $field['title'] : '';
		$desc  = isset( $field['desc'] ) ? (string) $field['desc'] : '';
		$open  = ! empty( $field['open'] );
		?>
		<details class="u2code-bab-settings-card" id="<?php echo esc_attr( $id ); ?>" <?php echo $open ? 'open' : ''; ?>>
			<summary class="u2code-bab-settings-card__head">
				<span class="u2code-bab-settings-card__heading">
					<span class="u2code-bab-settings-card__title"><?php echo esc_html( $title ); ?></span>
					<?php if ( $desc ) : ?>
						<span class="u2code-bab-settings-card__hint"><?php echo esc_html( $desc ); ?></span>
					<?php endif; ?>
				</span>
				<span class="u2code-bab-settings-card__chevron" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M7.4 9.2 12 13.7l4.6-4.5 1.4 1.4-6 6-6-6z" fill="currentColor"/></svg>
				</span>
			</summary>
			<div class="u2code-bab-settings-card__body">
		<?php
	}

	/**
	 * End of the card.
	 *
	 * @param array $field Field definition.
	 */
	public function renderClose( $field ): void {
		?>
			</div>
		</details>
		<?php
	}
}
