/**
 * Block puppy/do-dont — editor.
 *
 * JS thuần + global `wp` (không cần build). Frontend render bằng render.php; preview phải khớp class.
 * - Canvas: sửa tiêu đề + từng mục của 2 cột; khi chọn block có nút ↑ ↓ / Xóa / Thêm mục.
 * - Sidebar: ẩn / hiện từng cột, thẻ tiêu đề.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl } = wp.components;

	const { RichList, RichListPanel } = window.puppyBlockEditor;
	const TAGS = [ 'h2', 'h3', 'h4', 'p' ];

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const tag = TAGS.includes( a.titleTag ) ? a.titleTag : 'p';
		const cols = [ 'do', 'dont' ].filter( ( key ) => a[ key === 'do' ? 'showDo' : 'showDont' ] );
		const variant = [ 'proscons', 'fit' ].includes( a.variant ) ? a.variant : '';
		const blockProps = useBlockProps( {
			className: 'do-dont' + ( variant ? ` do-dont--${ variant }` : '' ) + ( cols.length === 1 ? ' do-dont--single' : '' ),
		} );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Hiển thị', 'puppy' ) },
				el( SelectControl, {
					label: __( 'Kiểu', 'puppy' ),
					value: variant || 'default',
					options: [
						{ label: __( 'Nên làm / nên tránh (✓ / icon amber)', 'puppy' ), value: 'default' },
						{ label: __( 'Ưu / nhược điểm (+ / −)', 'puppy' ), value: 'proscons' },
						{ label: __( 'Phù hợp / không phù hợp (2 hộp)', 'puppy' ), value: 'fit' },
					],
					onChange: ( value ) => setAttributes( { variant: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					label: __( 'Cột “Nên làm” (✓ xanh)', 'puppy' ),
					checked: !! a.showDo,
					onChange: ( value ) => setAttributes( { showDo: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					label: __( 'Cột “Nên tránh” (amber)', 'puppy' ),
					checked: !! a.showDont,
					onChange: ( value ) => setAttributes( { showDont: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề cột', 'puppy' ),
					help: __( 'H2 / H3 sẽ xuất hiện trong mục lục nếu cấp đó được chọn làm điểm neo.', 'puppy' ),
					value: tag,
					options: TAGS.map( ( value ) => ( { label: value.toUpperCase(), value } ) ),
					onChange: ( value ) => setAttributes( { titleTag: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			a.showDo &&
				el( RichListPanel, {
					title: __( 'Nên làm', 'puppy' ),
					items: a.doItems,
					onChange: ( value ) => setAttributes( { doItems: value } ),
					initialOpen: false,
				} ),
			a.showDont &&
				el( RichListPanel, {
					title: __( 'Nên tránh', 'puppy' ),
					items: a.dontItems,
					onChange: ( value ) => setAttributes( { dontItems: value } ),
					initialOpen: false,
				} )
		);

		const column = ( key ) =>
			el(
				'div',
				{ key, className: `do-dont__col do-dont__col--${ key }` },
				el( RichText, {
					tagName: tag,
					className: 'do-dont__title',
					value: a[ key + 'Title' ],
					onChange: ( value ) => setAttributes( { [ key + 'Title' ]: value } ),
					placeholder: __( 'Tiêu đề cột…', 'puppy' ),
					allowedFormats: [],
				} ),
				el( RichList, {
					items: a[ key + 'Items' ],
					onChange: ( value ) => setAttributes( { [ key + 'Items' ]: value } ),
					isSelected,
					className: 'do-dont__list',
					itemClassName: 'do-dont__item',
				} )
			);

		return el( Fragment, null, inspector, el( 'div', blockProps, cols.map( column ) ) );
	}

	registerBlockType( 'puppy/do-dont', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
