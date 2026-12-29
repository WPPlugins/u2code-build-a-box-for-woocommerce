/**
 * U2Code Build a Box: the U2Code plugins gallery (Integrations screen, Getting started).
 * Arrows move it a page at a time; it moves on by itself every few seconds until the visitor touches it, and not at
 * all when they prefer reduced motion. The arrows hide when every plugin fits.
 */
( function () {
	document.querySelectorAll( '[data-u2code-bab-slider]' ).forEach( function ( root ) {
		var track = root.querySelector( '[data-u2code-bab-slider-track]' );
		var prev = root.querySelector( '[data-u2code-bab-slider-prev]' );
		var next = root.querySelector( '[data-u2code-bab-slider-next]' );

		if ( ! track || ! prev || ! next ) {
			return;
		}

		var rtl = 'rtl' === window.getComputedStyle( track ).direction ? -1 : 1;
		var stopped = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var paused = false;
		var timer = null;

		var step = function () {
			var gap = parseFloat( window.getComputedStyle( track ).columnGap ) || 0;

			return track.clientWidth + gap;
		};

		var update = function () {
			var max = track.scrollWidth - track.clientWidth;
			var position = Math.abs( track.scrollLeft );

			root.classList.toggle( 'is-static', max <= 2 );
			prev.disabled = position <= 2;
			next.disabled = position >= max - 2;
		};

		var stop = function () {
			stopped = true;
			window.clearInterval( timer );
		};

		var advance = function () {
			if ( paused || document.hidden || root.classList.contains( 'is-static' ) ) {
				return;
			}

			if ( Math.abs( track.scrollLeft ) >= track.scrollWidth - track.clientWidth - 2 ) {
				track.scrollTo( { left: 0 } );
			} else {
				track.scrollBy( { left: step() * rtl } );
			}
		};

		prev.addEventListener( 'click', function () {
			stop();
			track.scrollBy( { left: -step() * rtl } );
		} );
		next.addEventListener( 'click', function () {
			stop();
			track.scrollBy( { left: step() * rtl } );
		} );
		track.addEventListener( 'scroll', function () {
			window.requestAnimationFrame( update );
		}, { passive: true } );
		[ 'wheel', 'touchstart', 'pointerdown', 'keydown' ].forEach( function ( type ) {
			track.addEventListener( type, stop, { passive: true } );
		} );
		root.addEventListener( 'mouseenter', function () {
			paused = true;
		} );
		root.addEventListener( 'mouseleave', function () {
			paused = false;
		} );
		root.addEventListener( 'focusin', function () {
			paused = true;
		} );
		root.addEventListener( 'focusout', function () {
			paused = false;
		} );
		window.addEventListener( 'resize', update );

		update();

		if ( ! stopped ) {
			timer = window.setInterval( advance, 5000 );
		}
	} );
}() );
