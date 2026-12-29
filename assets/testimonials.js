/* Tabs for [acorn_testimonials]: click, or arrow keys / Home / End while a tab has focus. */
( function () {
	document.querySelectorAll( '[data-acorn-testimonials]' ).forEach( function ( root ) {
		var tabs = Array.prototype.slice.call( root.querySelectorAll( '[role="tab"]' ) );
		var panels = Array.prototype.slice.call( root.querySelectorAll( '[role="tabpanel"]' ) );

		function select( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				var on = i === index;
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on ? 0 : -1;
				panels[ i ].classList.toggle( 'is-active', on );
			} );
			// Bring a tab that's cut off by the scrolling row into view, without moving the page.
			var row = tabs[ index ].parentNode;
			row.scrollLeft = tabs[ index ].offsetLeft - ( row.clientWidth - tabs[ index ].offsetWidth ) / 2;
			if ( focus ) {
				tabs[ index ].focus( { preventScroll: true } );
			}
		}

		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				select( i, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				var last = tabs.length - 1;
				var to = { ArrowRight: i === last ? 0 : i + 1, ArrowLeft: i === 0 ? last : i - 1, Home: 0, End: last }[ e.key ];
				if ( to !== undefined ) {
					e.preventDefault();
					select( to, true );
				}
			} );
		} );
	} );
} )();
