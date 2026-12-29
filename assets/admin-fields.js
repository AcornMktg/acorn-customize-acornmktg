/**
 * Acorn Site Customizations: PDF field media picker (admin only).
 */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var select = e.target.closest( '.acorn-pdf-select' );
		var remove = e.target.closest( '.acorn-pdf-remove' );
		if ( ! select && ! remove ) {
			return;
		}
		e.preventDefault();

		var wrap = ( select || remove ).closest( '.acorn-pdf-field' );
		var input = wrap.querySelector( '.acorn-pdf-id' );
		var name = wrap.querySelector( '.acorn-pdf-name' );
		var removeBtn = wrap.querySelector( '.acorn-pdf-remove' );

		if ( remove ) {
			input.value = '';
			name.textContent = '';
			removeBtn.hidden = true;
			return;
		}

		if ( ! wrap.acornFrame ) {
			wrap.acornFrame = wp.media( {
				title: wrap.dataset.title,
				button: { text: wrap.dataset.button },
				library: { type: 'application/pdf' },
				multiple: false,
			} );

			wrap.acornFrame.on( 'select', function () {
				var file = wrap.acornFrame.state().get( 'selection' ).first().toJSON();
				var link = document.createElement( 'a' );
				link.href = file.url;
				link.target = '_blank';
				link.textContent = file.filename;

				input.value = file.id;
				name.replaceChildren( link );
				removeBtn.hidden = false;
			} );
		}

		wrap.acornFrame.open();
	} );
} )();
