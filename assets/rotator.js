/**
 * Rotators ([acorn_brand_rotator], [acorn_quote_rotator]): every N seconds, move .is-active
 * to the next [data-acorn-rotator-item]. Hard cut, no transition. Pauses while the tab is
 * hidden, while the rotator is off screen, and while the pointer or keyboard focus is on it.
 *
 * Markup: <div data-acorn-rotator data-interval="5"> … <el data-acorn-rotator-item class="is-active"> …
 */
( function () {
	'use strict';

	function init( root ) {
		var items = root.querySelectorAll( '[data-acorn-rotator-item]' );
		var count = items.length;
		if ( count < 2 ) {
			return;
		}

		var seconds = parseFloat( root.getAttribute( 'data-interval' ) ) || 5;
		var current = 0;
		var visible = true;
		var held    = false;

		function show( next ) {
			items[ current ].classList.remove( 'is-active' );
			items[ current ].setAttribute( 'aria-hidden', 'true' );
			items[ next ].classList.add( 'is-active' );
			items[ next ].removeAttribute( 'aria-hidden' );
			current = next;
		}

		function tick() {
			if ( visible && ! held && ! document.hidden ) {
				show( ( current + 1 ) % count );
			}
		}

		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				visible = entries[ 0 ].isIntersecting;
			} ).observe( root );
		}

		root.addEventListener( 'mouseenter', function () { held = true; } );
		root.addEventListener( 'mouseleave', function () { held = false; } );
		root.addEventListener( 'focusin', function () { held = true; } );
		root.addEventListener( 'focusout', function () { held = false; } );

		var timer = window.setInterval( tick, seconds * 1000 );
		root.acornRotator = { show: show, stop: function () { window.clearInterval( timer ); } };
	}

	function boot() {
		document.querySelectorAll( '[data-acorn-rotator]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
