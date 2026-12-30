/* Slider for [acorn_testimonials]: rotates by itself, plus dots and swipe.
 * It waits while the mouse or keyboard focus is on it and while it's off screen. Picking a slide restarts
 * its time. Visitors who ask for reduced motion get no rotation and no sliding. */
( function () {
	var still = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	document.querySelectorAll( '[data-acorn-testimonials]' ).forEach( function ( root ) {
		var frame = root.querySelector( '.acorn-testimonials__panels' );
		var slides = Array.prototype.slice.call( root.querySelectorAll( '.acorn-testimonials__panel' ) );
		var nav = root.querySelector( '.acorn-testimonials__dots' );
		var dots = Array.prototype.slice.call( root.querySelectorAll( '.acorn-testimonials__dot' ) );
		var wait = ( parseInt( root.getAttribute( 'data-acorn-testimonials' ), 10 ) || 0 ) * 1000;
		var current = 0, timer = null, hover = false, focus = false, onScreen = false, startX = 0, startY = 0;

		// direction: 1 = the new slide comes in from the right, -1 = from the left.
		function show( index, direction ) {
			if ( index === current ) {
				return;
			}
			var from = slides[ current ], to = slides[ index ];
			current = index;
			slides.forEach( function ( slide, i ) {
				slide.getAnimations && slide.getAnimations().forEach( function ( a ) { a.cancel(); } );
				slide.classList.toggle( 'is-active', i === index );
			} );
			dots.forEach( function ( dot, i ) {
				if ( i === index ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
			if ( ! still.matches && to.animate ) {
				var how = { duration: 650, easing: 'cubic-bezier(0.25, 0.8, 0.25, 1)' };
				to.animate( [ { transform: 'translateX(' + 100 * direction + '%)' }, { transform: 'none' } ], how );
				from.animate( [ { transform: 'none', visibility: 'visible' }, { transform: 'translateX(' + -100 * direction + '%)', visibility: 'visible' } ], how );
			}
		}

		function step( direction ) {
			show( ( current + direction + slides.length ) % slides.length, direction );
		}

		function schedule() {
			clearTimeout( timer );
			if ( wait && ! hover && ! focus && onScreen && ! document.hidden && ! still.matches ) {
				timer = setTimeout( function () {
					step( 1 );
					schedule();
				}, wait );
			}
		}

		dots.forEach( function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				show( i, i > current ? 1 : -1 );
				schedule();
			} );
		} );

		frame.addEventListener( 'pointerenter', function ( e ) {
			hover = e.pointerType === 'mouse';
			schedule();
		} );
		frame.addEventListener( 'pointerleave', function () {
			hover = false;
			schedule();
		} );
		frame.addEventListener( 'focusin', function ( e ) {
			focus = e.target.matches( ':focus-visible' ); // keyboard only: a clicked dot keeps focus too
			schedule();
		} );
		frame.addEventListener( 'focusout', function () {
			focus = false;
			schedule();
		} );

		frame.addEventListener( 'touchstart', function ( e ) {
			startX = e.touches[ 0 ].clientX;
			startY = e.touches[ 0 ].clientY;
		}, { passive: true } );
		frame.addEventListener( 'touchend', function ( e ) {
			var x = e.changedTouches[ 0 ].clientX - startX, y = e.changedTouches[ 0 ].clientY - startY;
			if ( Math.abs( x ) > 40 && Math.abs( x ) > Math.abs( y ) * 1.5 ) {
				step( x < 0 ? 1 : -1 );
				schedule();
			}
		}, { passive: true } );

		document.addEventListener( 'visibilitychange', schedule );
		still.addEventListener && still.addEventListener( 'change', schedule );
		new IntersectionObserver( function ( entries ) {
			onScreen = entries[ entries.length - 1 ].isIntersecting;
			schedule();
		}, { threshold: 0.4 } ).observe( frame );

		nav.hidden = false;
	} );
} )();
