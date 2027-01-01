/* Tombol salin tautan. */
document.addEventListener( 'click', async ( { target } ) => {
	const button = target.closest?.( '[data-pickme-copy]' );
	if ( ! button ) {
		return;
	}
	const status = button.closest( '.pickme-share' ).querySelector( '[role=status]' );
	try {
		await navigator.clipboard.writeText( button.dataset.pickmeCopy );
		status.textContent = 'Tautan disalin.';
	} catch {
		status.textContent = button.dataset.pickmeCopy;
	}
} );
