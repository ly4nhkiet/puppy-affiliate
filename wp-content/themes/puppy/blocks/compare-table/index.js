/**
 * Block puppy/compare-table — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (<table>); preview ở đây dùng cùng class.
 *
 * - Canvas: sửa nhãn cột tiêu chí, tên / badge từng cột, nhãn + giá trị từng ô, text button, ghi chú; chọn ảnh cột.
 *   Khi chọn block: nút ← → / Xóa cột, ↑ ↓ / Xóa hàng, "Thêm cột" (tối đa 4), "Thêm hàng".
 * - Sidebar: mỗi cột — nổi bật, màu badge, link + loại button, tab mới, sponsored, link ghi chú.
 * Giá trị hàng lưu theo thứ tự cột (rows[].values[i] ↔ columns[i]); thêm / xóa / đổi chỗ cột cập nhật cả values.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, TextControl, Button } = wp.components;

	const { ImagePicker, updateAt, removeAt, move } = window.puppyBlockEditor;

	const MAX_COLUMNS = 4;
	const MAX_ROWS = 15;
	const NEW_COLUMN = {
		title: '',
		badge: '',
		badgeVariant: 'plain',
		highlight: false,
		imageId: 0,
		imageUrl: '',
		imageAlt: '',
		buttonText: 'Check Price & Site',
		buttonUrl: '#',
		buttonVariant: 'secondary',
		buttonNewTab: true,
		buttonSponsored: true,
		noteText: '',
		noteUrl: '',
	};
	const BADGE_CLASS = { green: 'badge', amber: 'badge badge-highlight', neutral: 'badge badge-neutral' };
	const plain = ( value ) => String( value || '' ).replace( /<[^>]*>/g, '' ).trim();

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const columns = Array.isArray( a.columns ) ? a.columns : [];
		const rows = Array.isArray( a.rows ) ? a.rows : [];
		const setColumns = ( value ) => setAttributes( { columns: value } );
		const setRows = ( value ) => setAttributes( { rows: value } );
		const blockProps = useBlockProps( { className: 'compare-table' } );
		const hl = ( column ) => ( column.highlight ? 'is-highlight' : undefined );

		const valuesOf = ( row ) => ( Array.isArray( row.values ) ? row.values : [] );

		// Thao tác cột: cập nhật cả values của mọi hàng để giữ đúng cột.
		const addColumn = () => {
			setAttributes( {
				columns: [ ...columns, { ...NEW_COLUMN } ],
				rows: rows.map( ( row ) => ( { ...row, values: [ ...valuesOf( row ), '' ] } ) ),
			} );
		};
		const removeColumn = ( index ) => {
			setAttributes( {
				columns: removeAt( columns, index ),
				rows: rows.map( ( row ) => ( { ...row, values: removeAt( valuesOf( row ), index ) } ) ),
			} );
		};
		const moveColumn = ( from, to ) => {
			setAttributes( {
				columns: move( columns, from, to ),
				rows: rows.map( ( row ) => {
					const values = columns.map( ( _, i ) => valuesOf( row )[ i ] || '' );
					return { ...row, values: move( values, from, to ) };
				} ),
			} );
		};
		const setValue = ( rowIndex, colIndex, value ) => {
			const values = columns.map( ( _, i ) => valuesOf( rows[ rowIndex ] )[ i ] || '' );
			values[ colIndex ] = value;
			setRows( updateAt( rows, rowIndex, { values } ) );
		};

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				label,
				checked: !! a[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const columnPanel = ( column, index ) => {
			const set = ( patch ) => setColumns( updateAt( columns, index, patch ) );
			const colToggle = ( key, label ) =>
				el( ToggleControl, {
					label,
					checked: !! column[ key ],
					onChange: ( value ) => set( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
				} );

			return el(
				PanelBody,
				{
					key: index,
					/* translators: 1: số thứ tự cột, 2: tên cột. */
					title: sprintf( __( 'Cột %1$d: %2$s', 'puppy' ), index + 1, plain( column.title ) || __( '(chưa có tên)', 'puppy' ) ),
					initialOpen: false,
				},
				colToggle( 'highlight', __( 'Cột nổi bật (nền xanh nhạt)', 'puppy' ) ),
				el( SelectControl, {
					label: __( 'Kiểu badge', 'puppy' ),
					value: column.badgeVariant || 'plain',
					options: [
						{ label: __( 'Chữ thường', 'puppy' ), value: 'plain' },
						{ label: __( 'Badge xanh', 'puppy' ), value: 'green' },
						{ label: __( 'Badge amber', 'puppy' ), value: 'amber' },
						{ label: __( 'Badge viền', 'puppy' ), value: 'neutral' },
					],
					onChange: ( value ) => set( { badgeVariant: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Alt ảnh', 'puppy' ),
					value: column.imageAlt || '',
					onChange: ( value ) => set( { imageAlt: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Link button (URL)', 'puppy' ),
					type: 'url',
					value: column.buttonUrl || '',
					onChange: ( value ) => set( { buttonUrl: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Loại button', 'puppy' ),
					value: column.buttonVariant === 'secondary' ? 'secondary' : 'primary',
					options: [
						{ label: __( 'Primary — nền xanh', 'puppy' ), value: 'primary' },
						{ label: __( 'Viền, nền trắng', 'puppy' ), value: 'secondary' },
					],
					onChange: ( value ) => set( { buttonVariant: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				colToggle( 'buttonNewTab', __( 'Mở tab mới', 'puppy' ) ),
				colToggle( 'buttonSponsored', __( 'Link affiliate (rel="sponsored")', 'puppy' ) ),
				el( TextControl, {
					label: __( 'Link ghi chú dưới button (URL, trống = chữ thường)', 'puppy' ),
					type: 'url',
					value: column.noteUrl || '',
					onChange: ( value ) => set( { noteUrl: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			);
		};

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt', 'puppy' ) },
				el( TextControl, {
					label: __( 'Tên bảng (cho trình đọc màn hình)', 'puppy' ),
					value: a.caption || '',
					onChange: ( value ) => setAttributes( { caption: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				toggle( 'showImages', __( 'Ảnh đầu cột', 'puppy' ) ),
				toggle( 'showActions', __( 'Hàng button cuối bảng', 'puppy' ) )
			),
			columns.map( columnPanel )
		);

		const tools = ( buttons ) => isSelected && el( 'div', { className: 'compare-table__tools' }, buttons );
		const iconButton = ( icon, label, onClick, disabled, destructive ) =>
			el( Button, { key: label, icon, size: 'small', label, onClick, disabled, isDestructive: destructive } );

		const head = el(
			'thead',
			null,
			el(
				'tr',
				null,
				el(
					'th',
					{ className: 'compare-table__corner' },
					el( RichText, {
						tagName: 'span',
						value: a.featureLabel,
						onChange: ( value ) => setAttributes( { featureLabel: value } ),
						placeholder: __( 'Tiêu chí', 'puppy' ),
						allowedFormats: [],
					} )
				),
				columns.map( ( column, index ) =>
					el(
						'th',
						{ key: index, className: 'compare-table__head' + ( column.highlight ? ' is-highlight' : '' ) },
						a.showImages &&
							el( ImagePicker, {
								item: column,
								isSelected,
								imgClassName: 'compare-table__image',
								placeholderClassName: 'compare-table__pick',
								onChange: ( patch ) => setColumns( updateAt( columns, index, patch ) ),
							} ),
						el(
							'span',
							{ className: ( BADGE_CLASS[ column.badgeVariant ] || 'compare-table__tag' ) + ' compare-table__badge' },
							el( RichText, {
								tagName: 'span',
								value: column.badge,
								onChange: ( value ) => setColumns( updateAt( columns, index, { badge: value } ) ),
								placeholder: __( 'Badge…', 'puppy' ),
								allowedFormats: [],
							} )
						),
						el( RichText, {
							tagName: 'span',
							className: 'compare-table__name',
							value: column.title,
							onChange: ( value ) => setColumns( updateAt( columns, index, { title: value } ) ),
							placeholder: __( 'Tên…', 'puppy' ),
							allowedFormats: [],
						} ),
						tools( [
							iconButton( 'arrow-left-alt2', __( 'Cột sang trái', 'puppy' ), () => moveColumn( index, index - 1 ), index === 0 ),
							iconButton( 'arrow-right-alt2', __( 'Cột sang phải', 'puppy' ), () => moveColumn( index, index + 1 ), index === columns.length - 1 ),
							iconButton( 'trash', __( 'Xóa cột', 'puppy' ), () => removeColumn( index ), columns.length <= 1, true ),
						] )
					)
				)
			)
		);

		const body = el(
			'tbody',
			null,
			rows.map( ( row, rowIndex ) =>
				el(
					'tr',
					{ key: rowIndex },
					el(
						'th',
						null,
						el( RichText, {
							tagName: 'span',
							value: row.label,
							onChange: ( value ) => setRows( updateAt( rows, rowIndex, { label: value } ) ),
							placeholder: __( 'Tiêu chí…', 'puppy' ),
							allowedFormats: [],
						} ),
						tools( [
							iconButton( 'arrow-up-alt2', __( 'Hàng lên', 'puppy' ), () => setRows( move( rows, rowIndex, rowIndex - 1 ) ), rowIndex === 0 ),
							iconButton( 'arrow-down-alt2', __( 'Hàng xuống', 'puppy' ), () => setRows( move( rows, rowIndex, rowIndex + 1 ) ), rowIndex === rows.length - 1 ),
							iconButton( 'trash', __( 'Xóa hàng', 'puppy' ), () => setRows( removeAt( rows, rowIndex ) ), false, true ),
						] )
					),
					columns.map( ( column, colIndex ) =>
						el(
							'td',
							{ key: colIndex, className: hl( column ) },
							el( RichText, {
								tagName: 'span',
								value: valuesOf( row )[ colIndex ] || '',
								onChange: ( value ) => setValue( rowIndex, colIndex, value ),
								placeholder: '—',
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} )
						)
					)
				)
			),
			a.showActions &&
				el(
					'tr',
					{ className: 'compare-table__actions' },
					el(
						'th',
						null,
						el( RichText, {
							tagName: 'span',
							value: a.actionLabel,
							onChange: ( value ) => setAttributes( { actionLabel: value } ),
							placeholder: __( 'Nhãn hàng button…', 'puppy' ),
							allowedFormats: [],
						} )
					),
					columns.map( ( column, index ) =>
						el(
							'td',
							{ key: index, className: hl( column ) },
							el(
								'span',
								{ className: 'btn btn-sm ' + ( column.buttonVariant === 'secondary' ? 'btn-secondary btn-filled' : 'btn-primary' ) },
								el( RichText, {
									tagName: 'span',
									value: column.buttonText,
									onChange: ( value ) => setColumns( updateAt( columns, index, { buttonText: value } ) ),
									placeholder: __( 'Text button…', 'puppy' ),
									allowedFormats: [],
								} )
							),
							el( RichText, {
								tagName: 'span',
								className: 'compare-table__note' + ( column.noteUrl ? ' compare-table__note--link' : '' ),
								value: column.noteText,
								onChange: ( value ) => setColumns( updateAt( columns, index, { noteText: value } ) ),
								placeholder: __( 'Ghi chú…', 'puppy' ),
								allowedFormats: [],
							} )
						)
					)
				)
		);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				el(
					'div',
					{ className: 'compare-table__scroll' },
					el( 'table', { className: `compare-table__table compare-table__table--cols-${ columns.length }` }, head, body )
				),
				isSelected &&
					el(
						'div',
						{ className: 'compare-table__add' },
						columns.length < MAX_COLUMNS &&
							el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addColumn }, __( 'Thêm cột', 'puppy' ) ),
						rows.length < MAX_ROWS &&
							el(
								Button,
								{
									variant: 'secondary',
									size: 'small',
									icon: 'plus',
									onClick: () => setRows( [ ...rows, { label: '', values: columns.map( () => '' ) } ] ),
								},
								__( 'Thêm hàng', 'puppy' )
							)
					)
			)
		);
	}

	registerBlockType( 'puppy/compare-table', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
