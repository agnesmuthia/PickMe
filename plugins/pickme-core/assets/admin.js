/* Baris berulang, pemilih gambar kategori, dan kalkulator komisi. */
( () => {
	let next = Date.now();

	document.addEventListener( 'click', ( event ) => {
		const add = event.target.closest( '[data-pickme-add]' );
		if ( add ) {
			const box = add.closest( '[data-pickme-rows]' );
			const body = box.querySelector( '[data-pickme-body]' ) ?? box.querySelector( 'tbody' );
			body.insertAdjacentHTML( 'beforeend', box.querySelector( 'template' ).innerHTML.replaceAll( '__i__', String( next++ ) ) );
			body.lastElementChild.querySelector( 'input:not([type=hidden])' )?.focus();
			return;
		}
		event.target.closest( '[data-pickme-remove]' )?.closest( 'tr' )?.remove();

		const box = event.target.closest( '[data-pickme-image]' );
		if ( ! box ) {
			return;
		}
		const show = ( id, url ) => {
			box.querySelector( 'input' ).value = id;
			const img = box.querySelector( 'img' );
			img.src = url;
			img.hidden = ! url;
			box.querySelector( '[data-pickme-clear]' ).hidden = ! url;
		};
		if ( event.target.closest( '[data-pickme-clear]' ) ) {
			show( '', '' );
		} else if ( event.target.closest( '[data-pickme-choose]' ) ) {
			const frame = window.wp.media( { title: 'Gambar kategori', multiple: false, library: { type: 'image' } } );
			frame.on( 'select', () => {
				const { id, url, sizes } = frame.state().get( 'selection' ).first().toJSON();
				show( id, sizes?.thumbnail?.url ?? url );
			} );
			frame.open();
		}
	} );

	// Perkiraan komisi langsung di formulir produk. Rumusnya sama dengan Commission.php.
	const digits = ( text ) => Number( text.replace( /[^\d]/g, '' ) );
	const percent = ( text ) => Number( text.replace( '%', '' ).replace( ',', '.' ).trim() ) || 0;
	const rupiah = ( value ) => `Rp${ value.toLocaleString( 'id-ID' ) }`;
	const share = ( price, rate ) => Math.floor( Number( ( ( price * rate ) / 100 ).toFixed( 4 ) ) );

	const estimate = ( offer ) => {
		const read = ( key ) => offer.querySelector( `[name$="[${ key }]"]` )?.value ?? '';
		const line = offer.querySelector( '[data-pickme-estimate]' );
		const price = digits( read( 'price' ) );
		const base = percent( read( 'base_rate' ) );
		const xtra = percent( read( 'xtra_rate' ) );
		line.hidden = ! price || ! ( base || xtra );
		if ( line.hidden ) {
			return;
		}
		const cap = read( 'commission_cap' ) ? digits( read( 'commission_cap' ) ) : Number( offer.closest( '[data-pickme-cap]' ).dataset.pickmeCap );
		const raw = share( price, base );
		const unpaid = read( 'store_type' ) === 'regular';
		line.querySelector( 'strong' ).textContent = rupiah( unpaid ? 0 : Math.min( raw, cap ) + share( price, xtra ) );
		line.querySelector( 'span' ).textContent = unpaid ? '(toko biasa tidak memberi komisi)' : raw > cap ? '(komisi dasar terkena batas)' : '';
	};
	document.querySelectorAll( '.pickme-offer' ).forEach( estimate );
	document.addEventListener( 'input', ( event ) => {
		const offer = event.target.closest( '.pickme-offer' );
		if ( offer ) {
			estimate( offer );
		}
	} );
} )();
