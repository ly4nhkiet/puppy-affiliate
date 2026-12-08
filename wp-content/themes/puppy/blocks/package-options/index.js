/**
 * Block puppy/package-options — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview phải khớp class.
 *
 * - Canvas: sửa nhãn, tên gói, từng quyền lợi (RichList), ghi chú, text button.
 *   Khi chọn block: nút ← → / Nổi bật / Xóa cho từng gói, "Thêm gói".
 * - Sidebar: thẻ tên gói, ẩn / hiện ghi chú / button, link + loại button.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, TextControl, Button } = wp.components;

	const { RichList, updateAt, removeAt, move, arrowIcon } = window.puppyBlockEditor;

	const MAX_OPTIONS = 3;
	const NEW_OPTION = { label: '', title: '', features: [ '' ], highlight: false };
	const BUTTON_CLASS = { primary: 'btn-primary', secondary: 'btn-secondary', white: 'btn-secondary btn-filled' };

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const options = Array.isArray( a.options ) ? a.options : [];
		const setOptions = ( value ) => setAttributes( { options: value } );
		const TitleTag = [ 'h3', 'h4', 'p' ].includes( a.titleTag ) ? a.titleTag : 'h3';
		const blockProps = useBlockProps( { className: 'packages' } );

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
				el( SelectControl, {
					label: __( 'Thẻ tên gói', 'puppy' ),
					value: TitleTag,
					options: [ 'h3', 'h4', 'p' ].map( ( value ) => ( { label: value.toUpperCase(), value } ) ),
					onChange: ( value ) => setAttributes( { titleTag: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				toggle( 'showNote', __( 'Ghi chú dưới các gói', 'puppy' ) ),
				toggle( 'showButton', __( 'Button', 'puppy' ) )
			),
			a.showButton &&
				el(
					PanelBody,
					{ title: __( 'Button', 'puppy' ) },
					el( TextControl, {
						label: __( 'Link (URL)', 'puppy' ),
						type: 'url',
						value: a.buttonUrl || '',
						onChange: ( value ) => setAttributes( { buttonUrl: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label: __( 'Loại', 'puppy' ),
						value: a.buttonVariant || 'primary',
						options: [
							{ label: __( 'Primary — nền xanh', 'puppy' ), value: 'primary' },
							{ label: __( 'Secondary — viền', 'puppy' ), value: 'secondary' },
							{ label: __( 'Trắng — viền, nền trắng', 'puppy' ), value: 'white' },
						],
						onChange: ( value ) => setAttributes( { buttonVariant: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					toggle( 'buttonArrow', __( 'Hiện mũi tên', 'puppy' ) ),
					toggle( 'buttonNewTab', __( 'Mở link trong tab mới', 'puppy' ) ),
					toggle( 'buttonSponsored', __( 'Link affiliate (rel="sponsored")', 'puppy' ) )
				)
		);

		const option = ( item, index ) =>
			el(
				'div',
				{ key: index, className: 'package' + ( item.highlight ? ' package--highlight' : '' ) },
				el( RichText, {
					tagName: item.highlight ? 'span' : 'p',
					className: item.highlight ? 'badge package__badge' : 'package__label',
					value: item.label,
					onChange: ( value ) => setOptions( updateAt( options, index, { label: value } ) ),
					placeholder: __( 'Nhãn gói…', 'puppy' ),
					allowedFormats: [],
				} ),
				el( RichText, {
					tagName: TitleTag,
					className: 'package__title',
					value: item.title,
					onChange: ( value ) => setOptions( updateAt( options, index, { title: value } ) ),
					placeholder: __( 'Tên gói…', 'puppy' ),
					allowedFormats: [],
				} ),
				el( RichList, {
					items: item.features,
					onChange: ( value ) => setOptions( updateAt( options, index, { features: value } ) ),
					isSelected,
					className: 'package__features',
					placeholder: __( 'Quyền lợi…', 'puppy' ),
					formats: [ 'core/bold', 'core/italic' ],
				} ),
				isSelected &&
					el(
						'div',
						{ className: 'package__tools' },
						el( Button, {
							icon: 'arrow-left-alt2',
							size: 'small',
							label: __( 'Lên trước', 'puppy' ),
							disabled: index === 0,
							onClick: () => setOptions( move( options, index, index - 1 ) ),
						} ),
						el( Button, {
							icon: 'arrow-right-alt2',
							size: 'small',
							label: __( 'Ra sau', 'puppy' ),
							disabled: index === options.length - 1,
							onClick: () => setOptions( move( options, index, index + 1 ) ),
						} ),
						el(
							Button,
							{
								size: 'small',
								variant: item.highlight ? 'primary' : 'secondary',
								onClick: () => setOptions( updateAt( options, index, { highlight: ! item.highlight } ) ),
							},
							__( 'Nổi bật', 'puppy' )
						),
						el( Button, {
							icon: 'trash',
							size: 'small',
							isDestructive: true,
							label: __( 'Xóa gói', 'puppy' ),
							onClick: () => setOptions( removeAt( options, index ) ),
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
				el( 'div', { className: `packages__grid packages__grid--${ Math.min( 3, Math.max( 1, options.length ) ) }` }, options.map( option ) ),
				isSelected &&
					options.length < MAX_OPTIONS &&
					el(
						Button,
						{
							variant: 'secondary',
							size: 'small',
							icon: 'plus',
							style: { marginTop: 12 },
							onClick: () => setOptions( [ ...options, { ...NEW_OPTION, features: [ '' ] } ] ),
						},
						__( 'Thêm gói', 'puppy' )
					),
				( a.showNote || a.showButton ) &&
					el(
						'div',
						{ className: 'packages__footer' },
						a.showNote &&
							el( RichText, {
								tagName: 'p',
								className: 'packages__note',
								value: a.note,
								onChange: ( value ) => setAttributes( { note: value } ),
								placeholder: __( 'Ghi chú…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} ),
						a.showButton &&
							el(
								'div',
								{ className: 'packages__actions' },
								el(
									'span',
									{ className: `btn btn-md ${ BUTTON_CLASS[ a.buttonVariant ] || BUTTON_CLASS.primary }` },
									el( RichText, {
										tagName: 'span',
										value: a.buttonText,
										onChange: ( value ) => setAttributes( { buttonText: value } ),
										placeholder: __( 'Text button…', 'puppy' ),
										allowedFormats: [],
									} ),
									a.buttonArrow && arrowIcon()
								)
							)
					)
			)
		);
	}

	registerBlockType( 'puppy/package-options', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
