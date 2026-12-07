/**
 * Block puppy/button — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/button.php); preview phải khớp class.
 *
 * - Sửa text button trực tiếp trên canvas; khi block được chọn: nút ← → / Xóa cạnh từng button, nút "Thêm button".
 * - Sidebar: kích thước, bo tròn, căn lề, full width mobile; mỗi button một panel (link, loại, nền trắng,
 *   mũi tên, tab mới, rel="sponsored").
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, SelectControl, Button, Flex, FlexItem } = wp.components;

	const { updateAt, removeAt, move, Choice, arrowIcon } = window.puppyBlockEditor;

	const MAX_ITEMS = 6;
	const NEW_ITEM = { text: '', url: '', variant: 'secondary', arrow: false, newTab: false, sponsored: false };
	const SIZE_CLASS = { default: '', md: 'btn-md', sm: 'btn-sm' };
	const plainText = ( value ) => String( value || '' ).replace( /<[^>]*>/g, '' ).trim();

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const setItem = ( index, patch ) => setItems( updateAt( items, index, patch ) );
		const align = [ 'center', 'right' ].includes( attributes.align ) ? attributes.align : 'left';
		const size = Object.prototype.hasOwnProperty.call( SIZE_CLASS, attributes.size ) ? attributes.size : 'md';

		const blockProps = useBlockProps( {
			className: `button-group button-group--${ align }` + ( attributes.fullWidthMobile ? ' button-group--full-mobile' : '' ),
		} );

		// primary | secondary | white (secondary nền trắng); bản cũ lưu secondary + filled → white.
		const variantOf = ( item ) => {
			if ( item.variant === 'white' || ( item.variant === 'secondary' && item.filled ) ) {
				return 'white';
			}
			return item.variant === 'secondary' ? 'secondary' : 'primary';
		};

		// Class khớp component button.php.
		const VARIANT_CLASS = { primary: 'btn-primary', secondary: 'btn-secondary', white: 'btn-secondary btn-filled' };
		const buttonClass = ( item ) =>
			[ 'btn', VARIANT_CLASS[ variantOf( item ) ], SIZE_CLASS[ size ], attributes.pill ? 'btn-pill' : '' ]
				.filter( Boolean )
				.join( ' ' );

		const addItem = () => setItems( [ ...items, { ...NEW_ITEM } ] );

		const itemPanel = ( item, index ) =>
			el(
				PanelBody,
				{
					key: index,
					title: sprintf(
						/* translators: 1: số thứ tự, 2: text button. */
						__( 'Button %1$d: %2$s', 'puppy' ),
						index + 1,
						plainText( item.text ) || __( '(chưa có text)', 'puppy' )
					),
					initialOpen: items.length === 1,
				},
				el( TextControl, {
					label: __( 'Link (URL)', 'puppy' ),
					type: 'url',
					value: item.url || '',
					onChange: ( value ) => setItem( index, { url: value } ),
					help: ! String( item.url || '' ).trim() ? __( 'Chưa có link — button sẽ không hiện trên trang.', 'puppy' ) : undefined,
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Loại', 'puppy' ),
					value: variantOf( item ),
					options: [
						{ label: __( 'Primary — nền xanh', 'puppy' ), value: 'primary' },
						{ label: __( 'Secondary — viền, nền trong suốt', 'puppy' ), value: 'secondary' },
						{ label: __( 'Trắng — viền, nền trắng (trên nền màu)', 'puppy' ), value: 'white' },
					],
					onChange: ( value ) => setItem( index, { variant: value, filled: false } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					label: __( 'Mũi tên sau text', 'puppy' ),
					checked: !! item.arrow,
					onChange: ( value ) => setItem( index, { arrow: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					label: __( 'Mở link trong tab mới', 'puppy' ),
					checked: !! item.newTab,
					onChange: ( value ) => setItem( index, { newTab: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( ToggleControl, {
					label: __( 'Link affiliate (rel="sponsored")', 'puppy' ),
					checked: !! item.sponsored,
					onChange: ( value ) => setItem( index, { sponsored: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el(
					Flex,
					{ justify: 'flex-start', gap: 1 },
					el( Button, {
						icon: 'arrow-up-alt2',
						label: __( 'Lên trước', 'puppy' ),
						size: 'small',
						disabled: index === 0,
						onClick: () => setItems( move( items, index, index - 1 ) ),
					} ),
					el( Button, {
						icon: 'arrow-down-alt2',
						label: __( 'Ra sau', 'puppy' ),
						size: 'small',
						disabled: index === items.length - 1,
						onClick: () => setItems( move( items, index, index + 1 ) ),
					} ),
					el( FlexItem, { style: { marginLeft: 'auto' } } ),
					el(
						Button,
						{ variant: 'link', isDestructive: true, onClick: () => setItems( removeAt( items, index ) ) },
						__( 'Xóa', 'puppy' )
					)
				)
			);

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Kiểu button', 'puppy' ) },
				el( Choice, {
					label: __( 'Kích thước', 'puppy' ),
					value: size,
					options: [
						{ label: __( 'Lớn (54px)', 'puppy' ), value: 'default' },
						{ label: __( 'Vừa (44px)', 'puppy' ), value: 'md' },
						{ label: __( 'Nhỏ (38px)', 'puppy' ), value: 'sm' },
					],
					onChange: ( value ) => setAttributes( { size: value } ),
				} ),
				el( ToggleControl, {
					label: __( 'Bo tròn hoàn toàn (pill)', 'puppy' ),
					checked: !! attributes.pill,
					onChange: ( value ) => setAttributes( { pill: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				el( Choice, {
					label: __( 'Căn ngang', 'puppy' ),
					value: align,
					options: [
						{ label: __( 'Trái', 'puppy' ), value: 'left' },
						{ label: __( 'Giữa', 'puppy' ), value: 'center' },
						{ label: __( 'Phải', 'puppy' ), value: 'right' },
					],
					onChange: ( value ) => setAttributes( { align: value } ),
				} ),
				el( ToggleControl, {
					label: __( 'Full width trên mobile', 'puppy' ),
					help: __( 'Màn hình < 768px: mỗi button rộng hết khung.', 'puppy' ),
					checked: !! attributes.fullWidthMobile,
					onChange: ( value ) => setAttributes( { fullWidthMobile: value } ),
					__nextHasNoMarginBottom: true,
				} )
			),
			items.map( itemPanel ),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					null,
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm button', 'puppy' ) )
				)
		);

		const button = ( item, index ) =>
			el(
				'span',
				{ className: buttonClass( item ) },
				el( RichText, {
					tagName: 'span',
					value: item.text,
					onChange: ( value ) => setItem( index, { text: value } ),
					placeholder: __( 'Text button…', 'puppy' ),
					allowedFormats: [],
					withoutInteractiveFormatting: true,
				} ),
				item.arrow && arrowIcon( 'btn__icon' )
			);

		const tools = ( index ) =>
			el(
				Fragment,
				null,
				items.length > 1 &&
					el( Button, {
						icon: 'arrow-left-alt2',
						size: 'small',
						label: __( 'Lên trước', 'puppy' ),
						disabled: index === 0,
						onClick: () => setItems( move( items, index, index - 1 ) ),
					} ),
				items.length > 1 &&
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
					label: __( 'Xóa button', 'puppy' ),
					onClick: () => setItems( removeAt( items, index ) ),
				} )
			);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				items.map( ( item, index ) =>
					isSelected
						? el( 'span', { key: index, className: 'button-group__edit-item' }, button( item, index ), tools( index ) )
						: el( Fragment, { key: index }, button( item, index ) )
				),
				isSelected &&
					items.length < MAX_ITEMS &&
					el( Button, { variant: 'tertiary', size: 'small', icon: 'plus', label: __( 'Thêm button', 'puppy' ), onClick: addItem } )
			)
		);
	}

	registerBlockType( 'puppy/button', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
