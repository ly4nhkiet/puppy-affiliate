/**
 * Block puppy/card-grid — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * - Sửa tiêu đề, mô tả từng thẻ trực tiếp trên canvas.
 * - Khi block đang được chọn: mỗi thẻ có nút lên / xuống / xóa, cuối lưới có "Thêm thẻ".
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, Button } = wp.components;

	const { updateAt, removeAt, move, Choice, SectionControls, sectionStyle } = window.puppyBlockEditor;

	const MAX_ITEMS = 12;
	const pad = ( number ) => String( number ).padStart( 2, '0' );

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const TitleTag = attributes.titleLevel === 4 ? 'h4' : 'h3';

		const blockProps = useBlockProps( {
			className: 'block-section card-grid' + ( attributes.showBottomDivider ? ' card-grid--bottom-divider' : '' ),
			style: sectionStyle( attributes ),
		} );

		const listClass = [
			'card-grid__list',
			`card-grid__list--cols-${ attributes.columns }`,
			attributes.showDividers ? 'card-grid__list--dividers' : '',
		]
			.filter( Boolean )
			.join( ' ' );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				label,
				checked: !! attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const addItem = () => setItems( [ ...items, { title: '', text: '' } ] );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Bố cục', 'puppy' ) },
				el( Choice, {
					label: __( 'Số cột (desktop)', 'puppy' ),
					value: String( attributes.columns ),
					options: [
						{ label: '2', value: '2' },
						{ label: '3', value: '3' },
						{ label: '4', value: '4' },
					],
					onChange: ( value ) => setAttributes( { columns: Number( value ) } ),
				} ),
				toggle( 'showNumber', __( 'Hiện số thứ tự (01, 02…)', 'puppy' ) ),
				toggle( 'showDividers', __( 'Đường chia giữa các cột', 'puppy' ) ),
				toggle( 'showBottomDivider', __( 'Đường kẻ dưới lưới', 'puppy' ) ),
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề', 'puppy' ),
					value: String( attributes.titleLevel ),
					options: [
						{ label: 'H3', value: '3' },
						{ label: 'H4', value: '4' },
					],
					onChange: ( value ) => setAttributes( { titleLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
				el( SectionControls, { attributes, setAttributes, defaultBg: 'paper-stone' } )
			),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					{ title: __( 'Thẻ', 'puppy' ), initialOpen: false },
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm thẻ', 'puppy' ) )
				)
		);

		const list = el(
			'ol',
			{ className: listClass },
			items.map( ( item, index ) =>
				el(
					'li',
					{ key: index, className: 'card-grid__item' },
					attributes.showNumber && el( 'span', { className: 'card-grid__num', 'aria-hidden': true }, pad( index + 1 ) ),
					el( RichText, {
						tagName: TitleTag,
						className: 'card-grid__title',
						value: item.title,
						onChange: ( value ) => setItems( updateAt( items, index, { title: value } ) ),
						placeholder: __( 'Tiêu đề thẻ…', 'puppy' ),
						allowedFormats: [ 'core/italic' ],
					} ),
					el( RichText, {
						tagName: 'p',
						className: 'card-grid__text',
						value: item.text,
						onChange: ( value ) => setItems( updateAt( items, index, { text: value } ) ),
						placeholder: __( 'Mô tả…', 'puppy' ),
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					} ),
					isSelected &&
						el(
							'div',
							{ className: 'card-grid__tools' },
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
				)
			)
		);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'section',
				blockProps,
				el(
					'div',
					{ className: 'site-container' },
					el( 'div', { className: 'card-grid__inner' }, list ),
					isSelected &&
						items.length < MAX_ITEMS &&
						el(
							'div',
							{ className: 'card-grid__add' },
							el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addItem }, __( 'Thêm thẻ', 'puppy' ) )
						)
				)
			)
		);
	}

	registerBlockType( 'puppy/card-grid', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
