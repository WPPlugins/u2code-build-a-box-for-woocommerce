/**
 * U2Code Build a Box: the WooCommerce → Settings → Build a Box tab.
 * - a click anywhere on a module or integration card flips its switch;
 * - Modules: the "N of M on" count, the counts per group, grey cards for modules that are off and a note on
 *   switches that are not saved yet;
 * - Utilities: one tab at a time (without this script every tab shows);
 * - Items in a fixed-price box: the label field shows for "A label", and the cart preview follows what is typed.
 * (The U2Code plugins gallery has its own script: slider.js.)
 */
( function ( $ ) {
	'use strict';

	var i18n = window.u2codeBabSettings || {};

	// Cards: the whole card is the switch's target; links, labels, inputs, buttons and the settings rows keep their own.
	$( document ).on( 'click', '.u2code-bab-module-card__wrapper, .u2code-bab-integration__wrapper', function ( event ) {
		if ( $( event.target ).closest( 'a, label, input, button, .u2code-bab-integration__settings' ).length ) {
			return;
		}

		var $switch = $( this ).find( '.u2code-bab-module-card__checkbox input[type="checkbox"], .u2code-bab-integration__checkbox input[type="checkbox"]' ).first();

		if ( $switch.length ) {
			$switch.prop( 'checked', ! $switch.prop( 'checked' ) ).trigger( 'change' );
		}
	} );

	// Items in a fixed-price box: a label or nothing, previewed as typed.
	$( '[data-u2code-bab-included]' ).each( function () {
		var $row = $( this );
		var $input = $row.find( '.u2code-bab-included-label__input' );
		var $values = $row.find( '[data-u2code-bab-included-value]' );

		var update = function () {
			var none = 'none' === $row.find( 'input[type="radio"]:checked' ).val();
			var label = $.trim( $input.val() ) || $values.first().data( 'default' ) || '';

			$input.prop( 'hidden', none );
			$values.text( none ? '' : label );
		};

		$row.on( 'change input', 'input', update );
		update();
	} );

	// Modules.
	var $modules = $( '[data-u2code-bab-module]' );

	if ( $modules.length ) {
		// WooCommerce prints the "Modules" heading; the count goes next to it.
		$modules.first().closest( 'table' ).prevAll( 'h2' ).first()
			.append( ' ', $( '<span class="u2code-bab-modules-count" data-u2code-bab-modules-count aria-live="polite"></span>' ) );

		var updateModules = function () {
			var on = 0;

			$modules.each( function () {
				var $module = $( this );
				var $switch = $module.find( '[data-u2code-bab-module-switch]' );
				var checked = $switch.is( ':checked' );

				on += checked ? 1 : 0;
				$module.toggleClass( 'is-off', ! checked );
				$module.find( '.u2code-bab-module-card__pending' ).prop( 'hidden', String( checked ? 1 : 0 ) === String( $switch.data( 'u2code-bab-module-initial' ) ) );
			} );

			$( '[data-u2code-bab-modules-count]' ).text( ( i18n.modulesCount || '%1$d of %2$d on' ).replace( '%1$d', on ).replace( '%2$d', $modules.length ) );

			$( '[data-u2code-bab-module-group]' ).each( function () {
				var $group = $( this );
				var $groupModules = $group.nextUntil( '[data-u2code-bab-module-group]', '[data-u2code-bab-module]' );

				$group.find( '[data-u2code-bab-module-group-count]' ).text( $groupModules.find( '[data-u2code-bab-module-switch]:checked' ).length + ' / ' + $groupModules.length );
			} );
		};

		$( document ).on( 'change', '[data-u2code-bab-module-switch]', updateModules );
		updateModules();
	}

	// Utilities tabs.
	$( '[data-u2code-bab-tabs]' ).each( function () {
		var $root = $( this );
		var $tabs = $root.find( '[data-u2code-bab-tab]' );

		var select = function ( $tab, focus ) {
			var slug = $tab.data( 'u2code-bab-tab' );

			$tabs.removeClass( 'is-active' ).attr( { 'aria-selected': 'false', tabindex: '-1' } );
			$tab.addClass( 'is-active' ).attr( { 'aria-selected': 'true', tabindex: '0' } );
			$root.find( '[data-u2code-bab-tab-panel]' ).each( function () {
				$( this ).toggleClass( 'is-active', $( this ).data( 'u2code-bab-tab-panel' ) === slug );
			} );

			if ( focus ) {
				$tab.trigger( 'focus' );
			}
		};

		$tabs.on( 'click', function () {
			select( $( this ), false );
		} );

		$tabs.on( 'keydown', function ( event ) {
			var index = $tabs.index( this );
			var next = null;

			if ( 'ArrowRight' === event.key ) {
				next = $tabs.eq( ( index + 1 ) % $tabs.length );
			} else if ( 'ArrowLeft' === event.key ) {
				next = $tabs.eq( ( index - 1 + $tabs.length ) % $tabs.length );
			}

			if ( next ) {
				event.preventDefault();
				select( next, true );
			}
		} );

		select( $tabs.filter( '.is-active' ).first().length ? $tabs.filter( '.is-active' ).first() : $tabs.first(), false );
		$root.addClass( 'is-ready' );
	} );
}( jQuery ) );
