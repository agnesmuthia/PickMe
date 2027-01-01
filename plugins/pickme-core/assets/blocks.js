/* Editor untuk tiga blok PickMe. Tanpa proses build. */
( ( { blocks, element, blockEditor, components, coreData, data, serverSideRender, htmlEntities } ) => {
	const { createElement: el, Fragment, useState } = element;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, ComboboxControl, Button, Placeholder, Disabled } = components;
	const ServerSideRender = serverSideRender.ServerSideRender ?? serverSideRender.default ?? serverSideRender;
	const TYPE = 'pickme_product';
	const title = ( item ) => htmlEntities.decodeEntities( item?.title?.rendered ?? '' ) || `Produk ${ item?.id }`;

	const ProductPicker = ( { label, value, exclude = [], onPick } ) => {
		const [ search, setSearch ] = useState( '' );
		const { found, selected } = data.useSelect(
			( select ) => {
				const store = select( coreData.store );
				return {
					found: store.getEntityRecords( 'postType', TYPE, { search, per_page: 20, status: 'publish', _fields: 'id,title' } ),
					selected: value ? store.getEntityRecord( 'postType', TYPE, value ) : null,
				};
			},
			[ search, value ]
		);
		const list = [ ...( found ?? [] ) ];
		if ( selected && ! list.some( ( { id } ) => id === selected.id ) ) {
			list.unshift( selected );
		}
		return el( ComboboxControl, {
			label,
			value: value || null,
			options: list.filter( ( { id } ) => ! exclude.includes( id ) ).map( ( item ) => ( { value: item.id, label: title( item ) } ) ),
			onFilterValueChange: setSearch,
			onChange: ( id ) => onPick( Number( id ) || 0 ),
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	};

	const ProductName = ( { id } ) => {
		const item = data.useSelect( ( select ) => select( coreData.store ).getEntityRecord( 'postType', TYPE, id ), [ id ] );
		return item ? title( item ) : `Produk ${ id }`;
	};

	const Preview = ( { name, attributes } ) => el( Disabled, null, el( ServerSideRender, { block: name, attributes } ) );

	blocks.registerBlockType( 'pickme/product', {
		edit: ( { name, attributes, setAttributes } ) => {
			const picker = el( ProductPicker, { label: 'Produk', value: attributes.productId, onPick: ( productId ) => setAttributes( { productId } ) } );
			return el( Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Produk' }, picker ) ),
				el( 'div', useBlockProps(), attributes.productId
					? el( Preview, { name, attributes } )
					: el( Placeholder, { label: 'Kotak produk', icon: 'products' }, picker ) )
			);
		},
		save: () => null,
	} );

	blocks.registerBlockType( 'pickme/compare', {
		edit: ( { name, attributes, setAttributes } ) => {
			const ids = attributes.productIds;
			const set = ( productIds ) => setAttributes( { productIds } );
			const controls = el( 'div', { style: { width: '100%' } },
				...ids.map( ( id ) => el( 'p', { key: id },
					el( ProductName, { id } ), ' ',
					el( Button, { variant: 'link', isDestructive: true, onClick: () => set( ids.filter( ( other ) => other !== id ) ) }, 'Hapus' )
				) ),
				ids.length < 4 && el( ProductPicker, { key: `add-${ ids.length }`, label: 'Tambah produk', value: 0, exclude: ids, onPick: ( id ) => id && set( [ ...ids, id ] ) } )
			);
			return el( Fragment, null,
				el( InspectorControls, null, el( PanelBody, { title: 'Produk yang dibandingkan' }, controls ) ),
				el( 'div', useBlockProps(), ids.length > 1
					? el( Preview, { name, attributes } )
					: el( Placeholder, { label: 'Tabel perbandingan', icon: 'columns', instructions: 'Pilih 2 sampai 4 produk.' }, controls ) )
			);
		},
		save: () => null,
	} );

	blocks.registerBlockType( 'pickme/disclosure', {
		edit: ( { name, attributes } ) => el( 'div', useBlockProps(), el( Preview, { name, attributes } ) ),
		save: () => null,
	} );
} )( window.wp );
