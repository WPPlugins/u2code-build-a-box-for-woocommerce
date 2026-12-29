<?php
namespace U2Code\BuildABox\Integrations\Plugins;

defined( 'ABSPATH' ) || exit;

use U2Code\BuildABox\Integrations\PluginIntegrationAbstract;
use U2Code\BuildABox\Order\OrderItems;
use U2Code\BuildABox\Product\BoxProduct;

/**
 * Paperwork: invoices and other money documents list a fixed-price box once, with its contents under it, instead
 * of a row per included item at 0.00. Packing slips keep every item. Gift notes reach the gift receipt.
 */
class Paperwork extends PluginIntegrationAbstract {

	/**
	 * Documents about money, where included items at 0.00 are noise. Fulfilment documents keep them.
	 */
	const MONEY_DOCUMENTS = array( 'invoice', 'proforma', 'quote', 'receipt', 'credit_note', 'order_confirmation', 'deposit_invoice', 'balance_invoice', 'statement' );

	/**
	 * Order meta with every box's gift note, for the gift receipt (Paperwork reads order meta).
	 */
	const GIFT_NOTES_META = '_u2code_bab_gift_notes';

	public function getSlug(): string {
		return 'paperwork';
	}

	public function getTitle(): string {
		return 'Paperwork';
	}

	public function getDescription(): string {
		return __( 'Invoices list a fixed-price box once with its contents; packing slips list every item; gift notes print on the gift receipt.', 'u2code-build-a-box-for-woocommerce' );
	}

	public function getPluginFolders(): array {
		return array( 'paperwork-for-woocommerce', 'paperwork-for-woocommerce-premium', 'paperwork-invoices-documents' );
	}

	protected function isPluginLoaded(): bool {
		return defined( 'PAPERWORK_PRODUCTION' );
	}

	public function getGroup(): string {
		return 'suite';
	}

	public function getIcon(): string {
		return 'paperwork-icon.svg';
	}

	public function run(): void {
		add_filter( 'paperwork/document/data', array( $this, 'documentData' ), 10, 3 );
		add_filter( 'paperwork/fulfilment/gift_message_keys', array( $this, 'giftMessageKeys' ) );
		// Classic checkout, and the Checkout block (which does not fire the classic action).
		add_action( 'woocommerce_checkout_order_created', array( $this, 'collectGiftNotes' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'collectGiftNotes' ) );
	}

	/**
	 * Drop the rows of items included in fixed-price boxes from money documents. The box row keeps "Contents".
	 *
	 * @param array  $data  Document data.
	 * @param mixed  $order Order, or null for samples.
	 * @param object $type  Document type.
	 *
	 * @return array
	 */
	public function documentData( $data, $order, $type ) {
		$slug = is_object( $type ) && method_exists( $type, 'getSlug' ) ? (string) $type->getSlug() : '';

		if ( ! $order instanceof \WC_Order || ! in_array( $slug, self::MONEY_DOCUMENTS, true ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
			return $data;
		}

		$included = array();

		foreach ( $order->get_items() as $itemId => $item ) {
			if ( $item instanceof \WC_Order_Item_Product && $item->get_meta( OrderItems::PARENT_KEY ) && BoxProduct::PRICING_FIXED === $item->get_meta( OrderItems::PRICING ) ) {
				$included[ (int) $itemId ] = true;
			}
		}

		if ( ! $included ) {
			return $data;
		}

		$data['items'] = array_values(
			array_filter(
				$data['items'],
				static function ( $row ) use ( $included ) {
					return ! ( is_array( $row ) && isset( $row['id'] ) && isset( $included[ (int) $row['id'] ] ) && 0.0 === (float) $row['line_total'] );
				}
			)
		);

		return $data;
	}

	/**
	 * Paperwork's gift receipt reads gift messages from order meta: add ours.
	 *
	 * @param string[] $keys Meta keys.
	 *
	 * @return string[]
	 */
	public function giftMessageKeys( $keys ) {
		$keys   = (array) $keys;
		$keys[] = self::GIFT_NOTES_META;

		return $keys;
	}

	/**
	 * Gift notes live on box lines; the gift receipt reads one message per order, so join them.
	 *
	 * @param \WC_Order $order Order.
	 */
	public function collectGiftNotes( $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$notes = array();

		foreach ( $order->get_items() as $item ) {
			$note = $item instanceof \WC_Order_Item_Product ? trim( (string) $item->get_meta( 'u2code_bab_gift_note' ) ) : '';

			if ( '' !== $note ) {
				$notes[] = $note;
			}
		}

		if ( $notes ) {
			$order->update_meta_data( self::GIFT_NOTES_META, implode( "\n\n", array_unique( $notes ) ) );
			$order->save();
		}
	}
}
