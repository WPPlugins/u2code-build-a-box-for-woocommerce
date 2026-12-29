/**
 * Box builder on the product page.
 *
 * Progressive enhancement: the server renders number inputs that post and validate without JavaScript. This script
 * adds steppers or tap-to-add, a live counter, the running price of per-item boxes, a blocked add button with its
 * reason, reset, "Show more" for large pools and the sticky phone summary. No jQuery.
 */

const FORM = 'form.u2code-bab-form[data-u2code-bab]';

function fill( template, values ) {
	return String( template || '' ).replace( /\{(\w+)\}/g, ( match, key ) => ( key in values ? String( values[ key ] ) : match ) );
}

function formatPrice( amount, currency ) {
	const decimals = Number.isInteger( currency.decimals ) ? currency.decimals : 2;
	const fixed = Math.abs( amount ).toFixed( decimals );
	const [ whole, fraction ] = fixed.split( '.' );
	const grouped = whole.replace( /\B(?=(\d{3})+(?!\d))/g, currency.thousand );
	const number = fraction ? `${ grouped }${ currency.decimal }${ fraction }` : grouped;
	const sign = amount < 0 ? '-' : '';

	switch ( currency.position ) {
		case 'right':
			return `${ sign }${ number }${ currency.symbol }`;
		case 'left_space':
			return `${ sign }${ currency.symbol }\u00a0${ number }`;
		case 'right_space':
			return `${ sign }${ number }\u00a0${ currency.symbol }`;
		default:
			return `${ sign }${ currency.symbol }${ number }`;
	}
}

class Builder {
	constructor( form ) {
		this.form = form;
		this.config = JSON.parse( form.getAttribute( 'data-u2code-bab' ) );
		this.labels = this.config.labels || {};
		this.status = form.querySelector( '.u2code-bab-status' );
		this.count = form.querySelector( '.u2code-bab-status__count' );
		this.message = form.querySelector( '.u2code-bab-status__message' );
		this.bar = form.querySelector( '.u2code-bab-progress__bar' );
		this.slots = form.querySelector( '.u2code-bab-slots' );
		this.total = form.querySelectorAll( '.u2code-bab-total__amount' );
		this.submit = form.querySelector( 'button[type="submit"][name="add-to-cart"]' );
		this.summary = form.querySelector( '.u2code-bab-summary' );
		this.lastValid = null;

		form.classList.add( 'u2code-bab-form--js' );
		form.querySelectorAll( '[data-u2code-bab-js]' ).forEach( ( el ) => el.removeAttribute( 'hidden' ) );

		form.addEventListener( 'click', ( event ) => this.onClick( event ) );
		form.addEventListener( 'input', ( event ) => this.onInput( event ) );
		form.addEventListener( 'change', ( event ) => this.onChange( event ) );
		form.addEventListener( 'submit', ( event ) => this.onSubmit( event ) );

		this.buildSlots();
		this.floatSummary();
		this.update();
	}

	/**
	 * On phones the summary (count, total, add button) stays at the bottom of the screen while the shopper scrolls
	 * through the items, and goes back in place when the form's end comes into view. Done here rather than with CSS
	 * position: sticky, which many themes switch off without meaning to (overflow on a wrapper, as Storefront does).
	 */
	floatSummary() {
		const summary = this.summary;

		if ( ! summary || ! summary.classList.contains( 'u2code-bab-summary--sticky' ) || ! window.matchMedia ) {
			return;
		}

		const phone = window.matchMedia( '(max-width: 600px)' );
		const spacer = document.createElement( 'div' );
		spacer.className = 'u2code-bab-summary-spacer';
		spacer.hidden = true;
		summary.parentNode.insertBefore( spacer, summary );

		// A theme's own bar fixed to the bottom of phone screens (Storefront's handheld bar) stays visible above it.
		const bottomBar = () => {
			const bar = document.querySelector( '.storefront-handheld-footer-bar' );
			const style = bar ? window.getComputedStyle( bar ) : null;
			return style && style.position === 'fixed' && style.display !== 'none' ? bar.getBoundingClientRect().height : 0;
		};
		const dock = () => {
			summary.classList.remove( 'is-floating' );
			spacer.hidden = true;
		};
		let frame = 0;
		const place = () => {
			frame = 0;
			const floating = summary.classList.contains( 'is-floating' );

			if ( ! phone.matches ) {
				if ( floating ) {
					dock();
				}
				return;
			}

			const offset = bottomBar();
			const height = summary.offsetHeight;
			const limit = window.innerHeight - offset;
			const home = ( floating ? spacer : summary ).getBoundingClientRect();
			const formTop = this.form.getBoundingClientRect().top;
			const float = home.top + height > limit && formTop < limit - height;

			summary.style.setProperty( '--u2code-bab-float-bottom', `${ offset }px` );

			if ( float && ! floating ) {
				spacer.style.height = `${ height }px`;
				spacer.hidden = false;
				summary.classList.add( 'is-floating' );
			} else if ( ! float && floating ) {
				dock();
			}
		};
		const schedule = () => {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( place );
			}
		};

		window.addEventListener( 'scroll', schedule, { passive: true } );
		window.addEventListener( 'resize', schedule );
		schedule();
	}

	items() {
		return Array.from( this.form.querySelectorAll( '.u2code-bab-item' ) ).map( ( el ) => {
			const input = el.querySelector( 'input.u2code-bab-qty' );
			const max = input.getAttribute( 'max' );

			return {
				el,
				input,
				id: parseInt( el.getAttribute( 'data-item' ), 10 ) || 0,
				group: el.getAttribute( 'data-group' ) || '',
				name: el.getAttribute( 'data-name' ) || '',
				price: parseFloat( el.getAttribute( 'data-price' ) ) || 0,
				basePrice: parseFloat( el.getAttribute( 'data-base-price' ) ) || 0,
				min: parseInt( input.getAttribute( 'min' ), 10 ) || 0,
				max: max === null || max === '' ? null : parseInt( max, 10 ),
				value: input.disabled ? 0 : Math.max( 0, parseInt( input.value, 10 ) || 0 ),
				disabled: input.disabled,
			};
		} );
	}

	selected( items = this.items() ) {
		return items.reduce( ( sum, item ) => sum + item.value, 0 );
	}

	onClick( event ) {
		const step = event.target.closest( '.u2code-bab-step' );

		if ( step && this.form.contains( step ) ) {
			event.preventDefault();
			if ( step.getAttribute( 'aria-disabled' ) === 'true' ) {
				this.announce( step.getAttribute( 'data-reason' ) );
				return;
			}
			const item = this.items().find( ( entry ) => entry.el.contains( step ) );
			this.setValue( item, item.value + ( step.classList.contains( 'u2code-bab-step--plus' ) ? 1 : -1 ) );
			return;
		}

		if ( event.target.closest( '.u2code-bab-reset' ) ) {
			event.preventDefault();
			this.items().forEach( ( item ) => ! item.disabled && this.setValue( item, item.min, false ) );
			this.update();
			return;
		}

		const more = event.target.closest( '.u2code-bab-more' );

		if ( more ) {
			event.preventDefault();
			this.loadMore( more );
			return;
		}

		const proxy = event.target.closest( '.u2code-bab-summary__add' );

		if ( proxy && this.submit ) {
			event.preventDefault();
			this.submit.click();
		}
	}

	onInput( event ) {
		if ( event.target.matches( 'input.u2code-bab-qty' ) ) {
			this.update();
		}
	}

	onChange( event ) {
		if ( ! event.target.matches( 'input.u2code-bab-qty' ) ) {
			return;
		}

		const item = this.items().find( ( entry ) => entry.input === event.target );
		this.setValue( item, item.value );
	}

	onSubmit( event ) {
		const state = this.state();

		if ( ! state.valid ) {
			event.preventDefault();
			this.announce( state.message, true );
		}
	}

	/**
	 * Set an item's quantity, kept within its own limits and the room left in the box.
	 */
	setValue( item, value, refresh = true ) {
		const others = this.selected() - item.value;
		let next = Math.max( item.min, value );

		if ( item.max !== null ) {
			next = Math.min( next, item.max );
		}

		// Room left after every other item; typed values are already in item.value, so measure against the others.
		if ( this.config.max !== null ) {
			next = Math.min( next, Math.max( item.min, this.config.max - others ) );
		}

		// And room left in the item's group, when its group has a maximum.
		const group = this.groupOf( item );
		if ( group && group.max !== null ) {
			const inGroup = this.items().filter( ( entry ) => this.groupOf( entry ) === group ).reduce( ( sum, entry ) => sum + entry.value, 0 ) - item.value;
			next = Math.min( next, Math.max( item.min, group.max - inGroup ) );
		}

		item.input.value = String( next );

		if ( refresh ) {
			this.update();
		}
	}

	state( items = this.items() ) {
		const selected = this.selected( items );
		const { min, max } = this.config;
		const size = max === null ? `${ min }+` : ( min === max ? max : `${ min }\u2013${ max }` );
		const values = { selected, size, min, max: max === null ? '' : max, remaining: Math.max( 0, min - selected ), over: max === null ? 0 : Math.max( 0, selected - max ) };
		let message;
		let valid = false;

		const groups = this.groupStates( items );
		const groupOver = groups.find( ( group ) => group.max !== null && group.selected > group.max );
		const groupShort = groups.find( ( group ) => group.selected < group.min );
		const value = this.config.perItem ? this.price( items ) : 0;
		const currency = this.config.currency || {};

		if ( max !== null && selected > max ) {
			message = fill( this.labels.over, values );
		} else if ( groupOver ) {
			message = fill( this.labels.groupOver, { over: groupOver.selected - groupOver.max, group: groupOver.name } );
		} else if ( groupShort ) {
			message = fill( this.labels.groupRemaining, { remaining: groupShort.min - groupShort.selected, group: groupShort.name } );
		} else if ( selected < min ) {
			message = fill( this.labels.remaining, values );
		} else if ( this.config.valueMin && value < this.config.valueMin ) {
			message = fill( this.labels.valueBelow, { amount: formatPrice( this.config.valueMin - value, currency ) } );
		} else if ( this.config.valueMax && value > this.config.valueMax ) {
			message = fill( this.labels.valueAbove, { amount: formatPrice( value - this.config.valueMax, currency ) } );
		} else {
			valid = true;
			message = max !== null && selected === max ? fill( this.labels.full, values ) : fill( this.labels.ready, values );
		}

		return { selected, valid, message, values, groups };
	}

	/**
	 * Groups with their own limits (a module's sections): what each holds now.
	 *
	 * @param {Array} items Items.
	 * @return {Array} Each group with selected added.
	 */
	groupStates( items = this.items() ) {
		return ( this.config.groups || [] ).map( ( group ) => ( {
			...group,
			max: group.max === undefined ? null : group.max,
			selected: items.filter( ( item ) => group.items.includes( item.id ) ).reduce( ( sum, item ) => sum + item.value, 0 ),
		} ) );
	}

	groupOf( item ) {
		return ( this.config.groups || [] ).find( ( group ) => group.items.includes( item.id ) ) || null;
	}

	/**
	 * Change the builder's settings while it runs (a module script does, when the shopper picks a box size).
	 *
	 * @param {Object} changes Settings to change; labels merge with the current ones.
	 */
	configure( changes ) {
		const labels = { ...this.labels, ...( changes.labels || {} ) };
		this.config = { ...this.config, ...changes, labels };
		this.labels = labels;

		if ( this.slots ) {
			this.slots.textContent = '';
			this.buildSlots();
		}

		this.update();
	}

	update() {
		const items = this.items();
		const state = this.state( items );
		const { max } = this.config;
		const full = max !== null && state.selected >= max;

		const countText = fill( this.labels.selected, state.values );

		if ( this.count ) {
			this.count.textContent = countText;
		}
		this.form.querySelectorAll( '.u2code-bab-summary__count' ).forEach( ( el ) => ( el.textContent = countText ) );
		if ( this.message ) {
			this.message.textContent = state.message;
		}
		if ( this.bar ) {
			const target = max === null ? this.config.min : max;
			this.bar.style.width = `${ target > 0 ? Math.min( 100, ( state.selected / target ) * 100 ) : 0 }%`;
		}
		if ( this.slots ) {
			this.slots.querySelectorAll( '.u2code-bab-slot' ).forEach( ( slot, i ) => slot.classList.toggle( 'is-filled', i < state.selected ) );
		}

		// Groups filled in order: the first group not yet full is the one to fill; later ones wait.
		const waitingFor = this.config.groupsInOrder ? state.groups.find( ( group ) => group.selected < ( group.max !== null ? group.max : group.min ) ) || null : null;
		state.groups.forEach( ( group ) => {
			const size = group.max === null ? `${ group.min }+` : ( group.min === group.max ? group.max : `${ group.min }\u2013${ group.max }` );
			this.form.querySelectorAll( `.u2code-bab-group[data-group="${ group.key }"]` ).forEach( ( heading ) => {
				const count = heading.querySelector( '.u2code-bab-group__count' );
				if ( count ) {
					count.textContent = fill( this.labels.groupCount, { selected: group.selected, size } );
				}
				heading.classList.toggle( 'is-done', group.selected >= group.min && ( group.max === null || group.selected <= group.max ) && group.selected > 0 );
				heading.classList.toggle( 'is-waiting', !! waitingFor && state.groups.indexOf( group ) > state.groups.indexOf( waitingFor ) );
			} );
		} );

		items.forEach( ( item ) => {
			const plus = item.el.querySelector( '.u2code-bab-step--plus' );
			const minus = item.el.querySelector( '.u2code-bab-step--minus' );
			const atItemMax = item.max !== null && item.value >= item.max;
			const group = state.groups.find( ( entry ) => entry.items.includes( item.id ) );
			const groupFull = !! group && group.max !== null && group.selected >= group.max;
			const waiting = !! group && !! waitingFor && waitingFor.key !== group.key && state.groups.indexOf( group ) > state.groups.indexOf( waitingFor );
			let plusReason = '';
			if ( ! item.disabled ) {
				if ( atItemMax ) {
					plusReason = fill( this.labels.itemMax, { name: item.name, max: item.max } );
				} else if ( full ) {
					plusReason = this.labels.boxFull;
				} else if ( waiting ) {
					plusReason = fill( this.labels.groupFirst, { group: waitingFor.name } );
				} else if ( groupFull ) {
					plusReason = fill( this.labels.groupFull, { group: group.name } );
				}
			}
			item.el.classList.toggle( 'is-waiting', waiting );
			const minusReason = item.value <= item.min ? ( item.min > 0 ? fill( this.labels.itemMin, { name: item.name, min: item.min } ) : '' ) : '';

			this.toggleStep( plus, item.disabled || atItemMax || full || waiting || groupFull, plusReason );
			this.toggleStep( minus, item.disabled || item.value <= item.min, minusReason );
			item.el.classList.toggle( 'is-chosen', item.value > 0 );

			const badge = item.el.querySelector( '.u2code-bab-item__count' );
			if ( badge ) {
				badge.textContent = item.value > 0 ? String( item.value ) : '';
			}
		} );

		if ( this.total.length ) {
			const amount = this.price( items );
			this.total.forEach( ( el ) => ( el.textContent = formatPrice( amount, this.config.currency ) ) );
		}

		if ( this.submit ) {
			this.submit.setAttribute( 'aria-disabled', state.valid ? 'false' : 'true' );
			this.submit.classList.toggle( 'disabled', ! state.valid );
		}
		if ( this.summary ) {
			this.summary.classList.toggle( 'is-valid', state.valid );
		}

		this.lastValid = state.valid;

		// Module scripts can follow along.
		this.form.dispatchEvent( new window.CustomEvent( 'u2code-bab:change', { detail: { valid: state.valid, selected: state.selected } } ) );
	}

	toggleStep( button, disabled, reason ) {
		if ( ! button ) {
			return;
		}
		button.setAttribute( 'aria-disabled', disabled ? 'true' : 'false' );
		button.classList.toggle( 'is-disabled', disabled );
		if ( reason ) {
			button.setAttribute( 'data-reason', reason );
			button.setAttribute( 'title', reason );
		} else {
			button.removeAttribute( 'data-reason' );
			button.removeAttribute( 'title' );
		}
	}

	/**
	 * Running price of a per-item box: discounted item prices (already in data-price), less a fixed box discount,
	 * plus the box fee. The server charges the same through the cart; this is the shopper's preview of it.
	 */
	price( items ) {
		// Per line, as the cart rounds.
		const decimals = Number.isInteger( this.config.currency.decimals ) ? this.config.currency.decimals : 2;
		const factor = Math.pow( 10, decimals );
		// A fixed-price box costs its price, plus anything its items cost extra.
		if ( ! this.config.perItem ) {
			return ( this.config.price || 0 ) + items.reduce( ( total, item ) => total + Math.round( item.price * item.value * factor ) / factor, 0 );
		}

		const discount = this.config.discount || {};
		// A percentage discount applies to each item's own price (the script may have changed it, for a box size).
		const unit = ( item ) => ( discount.type === 'percent' ? Math.round( item.basePrice * ( 1 - ( discount.value || 0 ) / 100 ) * 1e6 ) / 1e6 : item.price );
		const sum = items.reduce( ( total, item ) => total + Math.round( unit( item ) * item.value * factor ) / factor, 0 );

		const off = discount.type === 'fixed' ? Math.min( sum, discount.value || 0 ) : 0;

		return Math.max( 0, sum - off ) + ( sum > 0 ? this.config.fee || 0 : 0 );
	}

	buildSlots() {
		const { max } = this.config;

		if ( ! this.slots || max === null || max > 48 ) {
			return;
		}

		for ( let i = 0; i < max; i++ ) {
			const slot = document.createElement( 'span' );
			slot.className = 'u2code-bab-slot';
			slot.setAttribute( 'aria-hidden', 'true' );
			this.slots.appendChild( slot );
		}
	}

	announce( text, focus = false ) {
		if ( ! text || ! this.message ) {
			return;
		}
		// Re-set the text so screen readers announce it again even when it did not change.
		this.message.textContent = '';
		window.requestAnimationFrame( () => {
			this.message.textContent = text;
			if ( focus && this.status ) {
				this.status.scrollIntoView( { block: 'nearest', behavior: 'smooth' } );
			}
		} );
	}

	async loadMore( button ) {
		const list = this.form.querySelector( '.u2code-bab-items' );
		const url = new URL( button.getAttribute( 'data-url' ), window.location.href );
		url.searchParams.set( 'box', button.getAttribute( 'data-box' ) );
		url.searchParams.set( 'items_page', button.getAttribute( 'data-page' ) );

		button.setAttribute( 'aria-busy', 'true' );
		button.disabled = true;

		try {
			const response = await window.fetch( url.toString(), { credentials: 'same-origin' } );
			const data = await response.json();

			if ( ! response.ok || typeof data.html !== 'string' ) {
				throw new Error( data.message || 'error' );
			}

			const template = document.createElement( 'template' );
			template.innerHTML = data.html;
			template.content.querySelectorAll( '[data-u2code-bab-js]' ).forEach( ( el ) => el.removeAttribute( 'hidden' ) );
			list.appendChild( template.content );

			if ( data.next ) {
				button.setAttribute( 'data-page', String( data.next ) );
				button.disabled = false;
			} else {
				button.remove();
			}
			this.update();
		} catch ( e ) {
			button.disabled = false;
			this.announce( this.labels.loadError );
		} finally {
			button.removeAttribute( 'aria-busy' );
		}
	}
}

function init( root = document ) {
	root.querySelectorAll( FORM ).forEach( ( form ) => {
		if ( ! form.u2codeBab ) {
			form.u2codeBab = new Builder( form );
		}
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', () => init() );
} else {
	init();
}

// Themes and quick-view plugins that inject the form later can call this.
window.u2codeBab = { init };
