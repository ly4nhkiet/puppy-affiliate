/**
 * Block puppy/testimonials — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview phải khớp class.
 *
 * - Canvas: sửa tên, dòng phụ, trích dẫn; chọn ảnh ở ô ảnh; khi chọn block có nút ← → / Xóa / Thêm thẻ.
 * - Sidebar: số cột, ẩn / hiện ảnh và dòng phụ, danh sách thẻ.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, Button } = wp.components;

	const { Choice, ImagePicker, RichListPanel, updateAt, removeAt, move } = window.puppyBlockEditor;

	const MAX_ITEMS = 9;
	const NEW_ITEM = { name: '', meta: '', quote: '', imageId: 0, imageUrl: '', imageAlt: '' };

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const items = Array.isArray( a.items ) ? a.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const cols = [ 1, 2, 3 ].includes( a.columns ) ? a.columns : 2;
		const blockProps = useBlockProps( { className: `testimonials testimonials--cols-${ cols }` } );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				label,
				checked: !! a[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt', 'puppy' ) },
				el( Choice, {
					label: __( 'Số cột (desktop)', 'puppy' ),
					value: String( cols ),
					options: [ '1', '2', '3' ].map( ( value ) => ( { label: value, value } ) ),
					onChange: ( value ) => setAttributes( { columns: Number( value ) } ),
				} ),
				toggle( 'showImage', __( 'Ảnh', 'puppy' ) ),
				toggle( 'showMeta', __( 'Dòng phụ dưới tên', 'puppy' ) )
			),
			el( RichListPanel, {
				title: __( 'Thẻ', 'puppy' ),
				items,
				onChange: setItems,
				max: MAX_ITEMS,
				getLabel: ( item ) => item.name || item.quote,
				newItem: NEW_ITEM,
				addLabel: __( 'Thêm thẻ', 'puppy' ),
			} )
		);

		const card = ( item, index ) =>
			el(
				'figure',
				{ key: index, className: 'testimonial' },
				el(
					'figcaption',
					{ className: 'testimonial__person' },
					a.showImage &&
						el( ImagePicker, {
							item,
							isSelected,
							imgClassName: 'testimonial__avatar',
							placeholderClassName: 'testimonial__pick',
							label: __( 'Ảnh', 'puppy' ),
							onChange: ( patch ) => setItems( updateAt( items, index, patch ) ),
						} ),
					el(
						'span',
						{ className: 'testimonial__who' },
						el( RichText, {
							tagName: 'span',
							className: 'testimonial__name',
							value: item.name,
							onChange: ( value ) => setItems( updateAt( items, index, { name: value } ) ),
							placeholder: __( 'Tên…', 'puppy' ),
							allowedFormats: [],
						} ),
						a.showMeta &&
							el( RichText, {
								tagName: 'span',
								className: 'testimonial__meta',
								value: item.meta,
								onChange: ( value ) => setItems( updateAt( items, index, { meta: value } ) ),
								placeholder: __( 'Dòng phụ…', 'puppy' ),
								allowedFormats: [],
							} )
					)
				),
				el(
					'blockquote',
					{ className: 'testimonial__quote' },
					el( RichText, {
						tagName: 'p',
						value: item.quote,
						onChange: ( value ) => setItems( updateAt( items, index, { quote: value } ) ),
						placeholder: __( 'Trích dẫn (không cần gõ dấu ngoặc kép)…', 'puppy' ),
						allowedFormats: [ 'core/bold', 'core/italic' ],
					} )
				),
				isSelected &&
					el(
						'div',
						{ style: { display: 'flex', gap: 2, marginTop: 12 } },
						el( Button, {
							icon: 'arrow-left-alt2',
							size: 'small',
							label: __( 'Lên trước', 'puppy' ),
							disabled: index === 0,
							onClick: () => setItems( move( items, index, index - 1 ) ),
						} ),
						el( Button, {
							icon: 'arrow-right-alt2',
							size: 'small',
							label: __( 'Ra sau', 'puppy' ),
							disabled: index === items.length - 1,
							onClick: () => setItems( move( items, index, index + 1 ) ),
						} ),
						el( Button, {
							icon: 'trash',
							size: 'small',
							isDestructive: true,
							label: __( 'Xóa thẻ', 'puppy' ),
							onClick: () => setItems( removeAt( items, index ) ),
						} )
					)
			);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				items.map( card ),
				isSelected &&
					items.length < MAX_ITEMS &&
					el(
						'div',
						null,
						el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: () => setItems( [ ...items, { ...NEW_ITEM } ] ) }, __( 'Thêm thẻ', 'puppy' ) )
					)
			)
		);
	}

	registerBlockType( 'puppy/testimonials', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
