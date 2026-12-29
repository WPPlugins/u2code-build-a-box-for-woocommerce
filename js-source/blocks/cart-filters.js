/**
 * Boxes in the Cart, Checkout and Mini-Cart blocks: row classes, no remove link on items inside a box, and no
 * notices about items that change or leave with their box. Data comes from the "u2code_bab" Store API extension.
 */
import { addFilter } from '@wordpress/hooks';

const boxData = ( extensions ) => ( extensions && extensions.u2code_bab ) || {};
const isItemInBox = ( cartItem ) => !! cartItem && boxData( cartItem.extensions ).role === 'item';

const checkout = window.wc && window.wc.blocksCheckout;

if ( checkout && checkout.registerCheckoutFilters ) {
	checkout.registerCheckoutFilters( 'u2code_bab', {
		cartItemClass: ( value, extensions ) => {
			const data = boxData( extensions );

			if ( data.role === 'box' ) {
				return `${ value } u2code-bab-cart-box`;
			}

			if ( data.role === 'item' ) {
				return `${ value } u2code-bab-cart-item${ data.price_hidden ? ' u2code-bab-price-hidden' : '' }`;
			}

			return value;
		},
		showRemoveItemLink: ( value, extensions ) => ( boxData( extensions ).role === 'item' ? false : value ),
	} );
}

// The shopper changed or removed the box; its items follow it, and only the box is worth announcing.
addFilter( 'woocommerce_show_cart_item_removed_notice', 'u2code-bab/items-in-box', ( show, cartItem ) => ( isItemInBox( cartItem ) ? false : show ) );
addFilter( 'woocommerce_show_cart_item_quantity_changed_notice', 'u2code-bab/items-in-box', ( show, cartItem ) => ( isItemInBox( cartItem ) ? false : show ) );
