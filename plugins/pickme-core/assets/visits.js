/* Mencatat asal kunjungan sekali per tab, tanpa cookie dan tanpa identitas. */
( () => {
	const { url, home, post } = window.pickmeVisits ?? {};
	if ( ! url || navigator.webdriver ) {
		return;
	}
	const KEY = 'pickme-asal';
	try {
		if ( sessionStorage.getItem( KEY ) ) {
			return;
		}
		// Tab baru yang dibuka dari halaman PickMe sendiri bukan kunjungan baru.
		const inside = document.referrer.startsWith( home );
		const names = [ 'whatsapp', 'instagram', 'tiktok', 'facebook', 'pinterest', 'google', 'email' ];
		const hosts = [
			[ /(^|\.)google\.[a-z.]+$/, 'google' ],
			[ /(^|\.)(bing|yahoo|duckduckgo|ecosia|yandex)\.[a-z.]+$/, 'search' ],
			[ /(^|\.)(whatsapp\.com|wa\.me)$/, 'whatsapp' ],
			[ /(^|\.)instagram\.com$/, 'instagram' ],
			[ /(^|\.)tiktok\.com$/, 'tiktok' ],
			[ /(^|\.)(facebook\.com|fb\.com|fb\.me)$/, 'facebook' ],
			[ /(^|\.)pinterest\.[a-z.]+$/, 'pinterest' ],
		];
		const find = () => {
			const utm = new URLSearchParams( location.search ).get( 'utm_source' )?.toLowerCase();
			if ( utm ) {
				return names.includes( utm ) ? utm : 'other';
			}
			if ( inside || ! document.referrer ) {
				return 'direct';
			}
			const host = new URL( document.referrer ).hostname;
			return hosts.find( ( [ pattern ] ) => pattern.test( host ) )?.[ 1 ] ?? 'other';
		};
		const source = find();
		sessionStorage.setItem( KEY, source );
		if ( ! inside ) {
			navigator.sendBeacon?.( url, new Blob( [ JSON.stringify( { source, post } ) ], { type: 'application/json' } ) );
		}
	} catch {
		// Penyimpanan browser dimatikan. Kunjungan ini tidak dihitung daripada dihitung berulang.
	}
} )();
