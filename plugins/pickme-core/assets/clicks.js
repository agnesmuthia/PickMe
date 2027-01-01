/* Mencatat klik tombol produk tanpa menunda pembaca. */
( () => {
	const { url } = window.pickmeClicks ?? {};
	if ( ! url ) {
		return;
	}
	const source = () => {
		try {
			return sessionStorage.getItem( 'pickme-asal' ) ?? '';
		} catch {
			return '';
		}
	};
	const send = ( event ) => {
		// auxclick juga terpicu oleh klik kanan, yang tidak membuka tautan.
		if ( event.type === 'auxclick' && event.button !== 1 ) {
			return;
		}
		const link = event.target.closest?.( 'a[data-pickme-offer]' );
		if ( ! link ) {
			return;
		}
		const { pickmeOffer, pickmePost, pickmePlacement } = link.dataset;
		const body = JSON.stringify( {
			offer: Number( pickmeOffer ),
			post: Number( pickmePost ) || 0,
			placement: pickmePlacement ?? '',
			source: source(),
		} );
		const data = new Blob( [ body ], { type: 'application/json' } );
		if ( ! navigator.sendBeacon?.( url, data ) ) {
			fetch( url, { method: 'POST', body: data, keepalive: true } ).catch( () => {} );
		}
	};
	document.addEventListener( 'click', send );
	document.addEventListener( 'auxclick', send );
} )();
