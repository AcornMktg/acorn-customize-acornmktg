/* Theme Templates screen: compares sections with dev, and saves the "Keep my version" checkboxes. */
( function () {
	var config = window.acornThemeTemplates;
	var root = document.querySelector( '.acorn-tt' );
	if ( ! config || ! root ) return;
	var states = null;

	// What a pull would do, given how the section compares and whether it's kept
	function describe( row ) {
		var cell = row.querySelector( '.acorn-tt-state' );
		var info = states && states[ row.dataset.slug ];
		if ( ! cell || ! states ) return;
		var box = row.querySelector( '.acorn-tt-keep' );
		var kept = box && box.checked;
		var text = {
			same: 'Same as dev',
			different: 'Different from dev: a pull ' + ( kept ? 'keeps yours' : 'replaces yours' ),
			local: 'Not on dev: a pull ' + ( kept ? 'keeps it' : 'removes it' ),
			development: 'Only on dev: a pull adds it'
		};
		var state = info ? info.state : '';
		cell.textContent = text[ state ] || '\u2014';
		var differs = state === 'different' || state === 'local';
		cell.classList.toggle( 'is-kept', differs && kept );
		cell.classList.toggle( 'is-at-risk', differs && ! kept );
	}

	// A template that only exists on dev gets a row under its post type
	function addDevOnly( slug, title ) {
		var sections = root.querySelectorAll( '.acorn-tt-type' );
		for ( var i = 0; i < sections.length; i++ ) {
			var name = sections[ i ].dataset.name;
			var match = slug.replace( /_/g, '-' ).indexOf( name ) === 0 && /^(header|before-content|after-content|footer|archive)(-|$)/.exec( slug.slice( name.length ) );
			if ( ! match ) continue;
			var row = sections[ i ].querySelector( 'tbody' ).insertRow();
			row.dataset.slug = slug;
			row.className = 'acorn-tt-dev-only';
			row.insertCell().textContent = title;
			row.insertCell().textContent = ( match[ 1 ].charAt( 0 ).toUpperCase() + match[ 1 ].slice( 1 ) ).replace( '-', ' ' ).replace( 'Archive', 'Listing page' );
			row.insertCell().className = 'acorn-tt-state';
			row.insertCell();
			sections[ i ].querySelector( 'table' ).parentNode.hidden = false;
			var none = sections[ i ].querySelector( '.acorn-tt-none' );
			if ( none ) none.hidden = true;
			return;
		}
	}

	function each( selector, fn ) { Array.prototype.forEach.call( root.querySelectorAll( selector ), fn ); }

	function check() {
		var error = root.querySelector( '.acorn-tt-error' );
		var button = root.querySelector( '.acorn-tt-check' );
		error.hidden = true;
		button.disabled = true;
		states = null;
		each( '.acorn-tt-dev-only', function ( row ) { row.remove(); } );
		each( '.acorn-tt-state', function ( cell ) { cell.textContent = 'Checking\u2026'; cell.className = 'acorn-tt-state'; } );
		fetch( config.compare, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': config.restNonce } } )
			.then( function ( r ) {
				return r.json().then( function ( body ) {
					if ( ! r.ok ) throw new Error( body.message || 'Error ' + r.status );
					return body.posts;
				} );
			} )
			.then( function ( posts ) {
				states = posts;
				Object.keys( posts ).forEach( function ( slug ) {
					if ( posts[ slug ].state === 'development' && ! root.querySelector( 'tr[data-slug="' + CSS.escape( slug ) + '"]' ) ) addDevOnly( slug, posts[ slug ].title );
				} );
				each( 'tr[data-slug]', describe );
			} )
			.catch( function ( e ) {
				each( '.acorn-tt-state', function ( cell ) { cell.textContent = 'Unknown'; } );
				error.querySelector( 'p' ).textContent = 'Couldn\u2019t compare with dev. ' + e.message;
				error.hidden = false;
			} )
			.then( function () { button.disabled = false; } );
	}

	root.addEventListener( 'change', function ( e ) {
		var box = e.target;
		if ( ! box.classList.contains( 'acorn-tt-keep' ) ) return;
		var row = box.closest( 'tr' );
		box.disabled = true;
		fetch( config.ajax, {
			method: 'POST',
			credentials: 'same-origin',
			body: new URLSearchParams( { action: config.keep, _ajax_nonce: config.keepNonce, slug: row.dataset.slug, on: box.checked ? '1' : '0' } )
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( body ) { if ( ! body.success ) throw new Error( body.data ); } )
			.catch( function ( err ) {
				box.checked = ! box.checked;
				window.alert( 'That wasn\u2019t saved. ' + err.message );
			} )
			.then( function () { box.disabled = false; describe( row ); } );
	} );

	// One menu open at a time; a click elsewhere or Escape closes it
	document.addEventListener( 'click', function ( e ) {
		each( '.acorn-tt-add[open]', function ( menu ) { if ( ! menu.contains( e.target ) ) menu.open = false; } );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) each( '.acorn-tt-add[open]', function ( menu ) { menu.open = false; menu.querySelector( 'summary' ).focus(); } );
	} );

	if ( config.compare ) {
		root.querySelector( '.acorn-tt-check' ).addEventListener( 'click', check );
		check();
	}
}() );
