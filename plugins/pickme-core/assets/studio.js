/* Panel PickMe SEO di editor artikel. Perhitungannya ada di server, sama dengan Pemantau SEO. */
( ( { plugins, editor, element, components, data, apiFetch, blocks, blockEditor, domReady }, { rankMath, open } ) => {
	const { createElement: el, Fragment, useState, useEffect, useRef } = element;
	const { PluginSidebar, PluginSidebarMoreMenuItem, store: editorStore } = editor;
	const { PanelBody, TextControl, TextareaControl, Button, Spinner } = components;
	const NAME = 'pickme-seo';
	const LEVELS = [ 'high', 'mid', 'low' ];
	const LEVEL_LABEL = { high: 'Penting', mid: 'Perlu', low: 'Saran' };
	const tone = ( score ) => ( score >= 80 ? 'good' : score >= 60 ? 'fair' : 'poor' );

	const Score = ( { value, label } ) => el( 'div', { className: 'pickme-seo__score' },
		el( 'strong', { className: value === null ? 'is-none' : `is-${ tone( value ) }` }, value ?? '-' ), label
	);

	const Counter = ( { text, min, max } ) => {
		const length = [ ...text ].length;
		const hint = ! length ? 'Masih kosong' : length < min ? 'Terlalu pendek' : length > max ? 'Bisa terpotong' : 'Panjangnya pas';
		return el( 'span', { className: length >= min && length <= max ? 'pickme-seo__ok' : '' }, `${ length } huruf. ${ hint }.` );
	};

	const Panel = () => {
		const post = data.useSelect( ( select ) => {
			const get = select( editorStore ).getEditedPostAttribute;
			return {
				id: select( editorStore ).getCurrentPostId(),
				post_title: get( 'title' ) ?? '',
				excerpt: get( 'excerpt' ) ?? '',
				slug: get( 'slug' ) ?? '',
				formats: get( 'pickme_format' ) ?? [],
				categories: get( 'pickme_category' ) ?? [],
				seo: get( 'pickme_seo' ) ?? {},
				// Dipakai sebagai tanda isi berubah. Teksnya baru dirangkai saat akan diperiksa.
				edits: select( blockEditor.store ).getBlocks(),
			};
		}, [] );
		const { editPost } = data.useDispatch( editorStore );
		const { insertBlocks } = data.useDispatch( blockEditor.store );
		const [ result, setResult ] = useState( null );
		const [ failed, setFailed ] = useState( false );
		const last = useRef( 0 );
		const { edits, seo, ...rest } = post;
		const set = ( key ) => ( value ) => editPost( { pickme_seo: { ...seo, [ key ]: value } } );

		useEffect( () => {
			const timer = setTimeout( async () => {
				const turn = ++last.current;
				try {
					const found = await apiFetch( {
						path: '/pickme/v1/analyze',
						method: 'POST',
						data: { ...rest, ...seo, content: data.select( editorStore ).getEditedPostContent() },
					} );
					if ( turn === last.current ) {
						setResult( found );
						setFailed( false );
					}
				} catch {
					if ( turn === last.current ) {
						setFailed( true );
					}
				}
			}, result ? 1200 : 100 );
			return () => clearTimeout( timer );
		}, [ edits, JSON.stringify( rest ), JSON.stringify( seo ) ] );

		const problems = ( result?.checks ?? [] )
			.flatMap( ( check ) => check.problems.map( ( problem ) => ( { ...problem, label: check.label } ) ) )
			.sort( ( a, b ) => LEVELS.indexOf( a.level ) - LEVELS.indexOf( b.level ) );
		const description = seo.description || '';
		const addLink = ( { title, url } ) => {
			const link = document.createElement( 'a' );
			link.href = url;
			link.textContent = title;
			insertBlocks( blocks.createBlock( 'core/paragraph', { content: `Baca juga: ${ link.outerHTML }` } ) );
		};

		return el( Fragment, null,
			el( PanelBody, null,
				failed && el( 'p', { role: 'alert' }, 'Pemeriksaan gagal. Simpan draft, lalu muat ulang halaman ini.' ),
				! result && ! failed && el( Spinner ),
				result && el( Fragment, null,
					el( 'div', { className: 'pickme-seo__scores' },
						el( Score, { value: result.score, label: 'Skor' } ),
						el( Score, { value: result.technical, label: 'Teknis' } ),
						el( Score, { value: result.editorial, label: 'Tulisan' } )
					),
					el( 'p', null, result.score === null ? 'Tulis minimal 100 kata untuk melihat skor.' : `${ result.words } kata, sekitar ${ result.minutes } menit membaca.` ),
					el( 'p', { className: 'pickme-seo__note' }, 'Dihitung dengan pedoman PickMe, bukan skor Google.' )
				)
			),
			el( PanelBody, { title: 'Kata kunci dan tampilan di Google' },
				rankMath && el( 'p', null, 'Rank Math aktif. Ubah bagian ini di kotak Rank Math.' ),
				el( TextControl, { className: 'pickme-seo__field', label: 'Kata kunci utama', value: seo.keyword ?? '', onChange: set( 'keyword' ), disabled: rankMath, __next40pxDefaultSize: true } ),
				el( TextControl, { className: 'pickme-seo__field', label: 'Kata kunci pendukung', help: 'Pisahkan dengan koma.', value: seo.keywords ?? '', onChange: set( 'keywords' ), disabled: rankMath, __next40pxDefaultSize: true } ),
				el( TextControl, { className: 'pickme-seo__field', label: 'Judul SEO', placeholder: post.post_title, help: el( Counter, { text: seo.title || post.post_title, min: 30, max: 65 } ), value: seo.title ?? '', onChange: set( 'title' ), disabled: rankMath, __next40pxDefaultSize: true } ),
				el( TextareaControl, { className: 'pickme-seo__field', label: 'Meta description', help: el( Counter, { text: description, min: 90, max: 165 } ), value: description, onChange: set( 'description' ), disabled: rankMath } )
			),
			result && el( PanelBody, { title: `Yang perlu diperbaiki (${ problems.length })` },
				problems.length
					? el( 'ul', { className: 'pickme-seo__list' }, ...problems.map( ( { level, label, text }, i ) => el( 'li', { key: i, className: `is-${ level }` }, el( 'strong', null, `${ LEVEL_LABEL[ level ] }: ${ label }` ), text ) ) )
					: el( 'p', null, 'Tidak ada. Bagus!' )
			),
			result && el( PanelBody, { title: 'Saran tautan di dalam situs' },
				result.links.length
					? el( 'ul', { className: 'pickme-seo__links' }, ...result.links.map( ( item ) => el( 'li', { key: item.url }, el( 'span', null, `${ item.title } (${ item.type })` ), el( Button, { variant: 'secondary', size: 'compact', onClick: () => addLink( item ) }, 'Sisipkan' ) ) ) )
					: el( 'p', null, 'Belum ada artikel atau produk lain yang cocok.' )
			),
			result && el( PanelBody, { title: 'Rincian penilaian', initialOpen: false },
				el( 'ul', { className: 'pickme-seo__checks' }, ...result.checks.map( ( { key, label, score, note } ) => el( 'li', { key },
					el( 'span', null, label, note && el( 'small', null, note ) ),
					el( 'strong', { className: score === null ? 'is-none' : `is-${ tone( score ) }` }, score ?? '-' )
				) ) )
			)
		);
	};

	plugins.registerPlugin( NAME, {
		icon: 'yes-alt',
		render: () => el( Fragment, null,
			el( PluginSidebarMoreMenuItem, { target: NAME }, 'PickMe SEO' ),
			el( PluginSidebar, { name: NAME, title: 'PickMe SEO' }, el( Panel ) )
		),
	} );

	if ( open ) {
		domReady( () => setTimeout( () => data.dispatch( 'core/interface' )?.enableComplementaryArea( 'core', `${ NAME }/${ NAME }` ), 600 ) );
	}
} )( window.wp, window.pickmeStudio );
