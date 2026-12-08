/**
 * Block puppy/toc — editor.
 *
 * JS thuần + global `wp` (không cần build). Frontend render bằng render.php (component toc.php);
 * preview ở đây dùng cùng class (.toc, .toc__list, .toc__link).
 *
 * - Canvas: sửa tiêu đề và text từng mục.
 * - Sidebar: anchor (id đích) của từng mục, thêm / xóa / sắp xếp, đánh số, khung.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, Button, Card, CardBody } = wp.components;

	const { Choice, updateAt, removeAt, move } = window.puppyBlockEditor;
	const MAX_ITEMS = 20;

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const items = Array.isArray( a.items ) ? a.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const blockProps = useBlockProps( { className: 'toc-block' + ( a.frame === 'plain' ? '' : ' toc-block--card' ) } );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt', 'puppy' ) },
				el( ToggleControl, {
					label: __( 'Đánh số (1. 2. 3.)', 'puppy' ),
					checked: !! a.numbered,
					onChange: ( value ) => setAttributes( { numbered: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( Choice, {
					label: __( 'Khung', 'puppy' ),
					value: a.frame === 'plain' ? 'plain' : 'card',
					options: [
						{ label: __( 'Card trắng', 'puppy' ), value: 'card' },
						{ label: __( 'Không khung', 'puppy' ), value: 'plain' },
					],
					onChange: ( value ) => setAttributes( { frame: value } ),
				} )
			),
			el(
				PanelBody,
				{ title: `${ __( 'Mục', 'puppy' ) } (${ items.length })` },
				el(
					'p',
					{ className: 'components-base-control__help' },
					__( 'Anchor = HTML anchor của block đích (chọn block → Advanced → HTML anchor), không gồm dấu #. Mục thiếu text hoặc anchor không hiện trên trang.', 'puppy' )
				),
				items.map( ( item, index ) =>
					el(
						Card,
						{ key: index, size: 'small', style: { marginBottom: 12 } },
						el(
							CardBody,
							null,
							el( TextControl, {
								label: `${ index + 1 }. ${ __( 'Text', 'puppy' ) }`,
								value: item.text || '',
								onChange: ( value ) => setItems( updateAt( items, index, { text: value } ) ),
								__next40pxDefaultSize: true,
								__nextHasNoMarginBottom: true,
							} ),
							el( TextControl, {
								label: __( 'Anchor', 'puppy' ),
								value: item.anchor || '',
								onChange: ( value ) => setItems( updateAt( items, index, { anchor: value.replace( /^#/, '' ).trim() } ) ),
								__next40pxDefaultSize: true,
								__nextHasNoMarginBottom: true,
							} ),
							el(
								'div',
								{ style: { display: 'flex', gap: 4 } },
								el( Button, {
									icon: 'arrow-up-alt2',
									size: 'small',
									label: __( 'Lên trước', 'puppy' ),
									disabled: index === 0,
									onClick: () => setItems( move( items, index, index - 1 ) ),
								} ),
								el( Button, {
									icon: 'arrow-down-alt2',
									size: 'small',
									label: __( 'Ra sau', 'puppy' ),
									disabled: index === items.length - 1,
									onClick: () => setItems( move( items, index, index + 1 ) ),
								} ),
								el(
									Button,
									{ variant: 'link', isDestructive: true, onClick: () => setItems( removeAt( items, index ) ) },
									__( 'Xóa', 'puppy' )
								)
							)
						)
					)
				),
				items.length < MAX_ITEMS &&
					el(
						Button,
						{ variant: 'secondary', icon: 'plus', onClick: () => setItems( [ ...items, { text: '', anchor: '' } ] ) },
						__( 'Thêm mục', 'puppy' )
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
					'nav',
					{ className: 'toc' },
					el(
						'h2',
						{ className: 'toc__title' },
						el( RichText, {
							tagName: 'span',
							className: 'toc__heading',
							value: a.title,
							onChange: ( value ) => setAttributes( { title: value } ),
							placeholder: __( 'On This Page', 'puppy' ),
							allowedFormats: [],
						} )
					),
					el(
						'ol',
						{ className: 'toc__list' },
						items.map( ( item, index ) =>
							el(
								'li',
								{ key: index, className: 'toc__item toc__item--depth-0' },
								el(
									'span',
									{ className: 'toc__link', 'aria-current': index === 0 ? 'location' : undefined },
									a.numbered && `${ index + 1 }. `,
									el( RichText, {
										tagName: 'span',
										value: item.text,
										onChange: ( value ) => setItems( updateAt( items, index, { text: value } ) ),
										placeholder: __( 'Tên mục…', 'puppy' ),
										allowedFormats: [],
									} ),
									! item.anchor && isSelected && el( 'em', null, ' — ' + __( 'chưa có anchor', 'puppy' ) )
								)
							)
						)
					)
				)
			)
		);
	}

	registerBlockType( 'puppy/toc', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
