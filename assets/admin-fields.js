/**
 * Acorn Customizations: PDF and image field media picker (admin only).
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
				library: { type: wrap.dataset.type || 'application/pdf' },
				multiple: false,
			} );

			wrap.acornFrame.on( 'select', function () {
				var file = wrap.acornFrame.state().get( 'selection' ).first().toJSON();
				var link = document.createElement( wrap.dataset.type === 'image' ? 'img' : 'a' );
				if ( wrap.dataset.type === 'image' ) {
					link.src = file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url;
					link.alt = '';
					link.style.cssText = 'max-width:100%;height:auto';
				} else {
					link.href = file.url;
					link.target = '_blank';
					link.textContent = file.filename;
				}

				input.value = file.id;
				name.replaceChildren( link );
				removeBtn.hidden = false;
			} );
		}

		wrap.acornFrame.open();
	} );
} )();
