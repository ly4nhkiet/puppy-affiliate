/**
 * Block puppy/badge — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/badge.php); markup preview phải khớp.
 *
 * - Sửa text badge trực tiếp trên canvas; khi block được chọn: nút ← → / xóa cạnh từng badge và nút "Thêm badge".
 * - Sidebar: màu, kích thước, bo tròn, chấm trước text, căn ngang, căn dọc.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, Button } = wp.components;

	const { updateAt, removeAt, move, Choice } = window.puppyBlockEditor;

	const MAX_ITEMS = 12;
	const VARIANT_CLASS = {
		green: '',
		amber: 'badge-highlight',
		'amber-solid': 'badge-highlight-solid',
		neutral: 'badge-neutral',
		dark: 'badge-dark',
	};

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const align = [ 'center', 'right' ].includes( attributes.align ) ? attributes.align : 'left';

		const malign = [ 'left', 'center', 'right' ].includes( attributes.mobileAlign ) ? attributes.mobileAlign : '';
		const valign = [ 'top', 'center', 'bottom' ].includes( attributes.verticalAlign ) ? attributes.verticalAlign : 'auto';

		const blockProps = useBlockProps( {
			className: `badge-group badge-group--${ align }` + ( malign ? ` badge-group--m-${ malign }` : '' ) + ( valign !== 'auto' ? ` badge-group--v-${ valign }` : '' ),
		} );

		const badgeClass = [
			'badge',
			VARIANT_CLASS[ attributes.variant ] || '',
			attributes.size === 'sm' ? 'badge-sm' : '',
			attributes.pill ? 'badge-pill' : '',
		]
			.filter( Boolean )
			.join( ' ' );

		const toggle = ( key, label, help ) =>
			el( ToggleControl, {
				label,
				help,
				checked: !! attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const addItem = () => setItems( [ ...items, { text: '' } ] );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Kiểu badge', 'puppy' ) },
				el( SelectControl, {
					label: __( 'Màu', 'puppy' ),
					value: attributes.variant,
					options: [
						{ label: __( 'Xanh — nền xanh nhạt', 'puppy' ), value: 'green' },
						{ label: __( 'Amber — nền amber nhạt (trong suốt)', 'puppy' ), value: 'amber' },
						{ label: __( 'Amber nền kem — cho nền tối', 'puppy' ), value: 'amber-solid' },
						{ label: __( 'Viền — nền trong suốt', 'puppy' ), value: 'neutral' },
						{ label: __( 'Đậm — nền ink', 'puppy' ), value: 'dark' },
					],
					onChange: ( value ) => setAttributes( { variant: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( Choice, {
					label: __( 'Kích thước', 'puppy' ),
					value: attributes.size,
					options: [
						{ label: __( 'Mặc định', 'puppy' ), value: 'default' },
						{ label: __( 'Nhỏ (tag)', 'puppy' ), value: 'sm' },
					],
					onChange: ( value ) => setAttributes( { size: value } ),
				} ),
				toggle( 'pill', __( 'Bo tròn hoàn toàn (pill)', 'puppy' ) ),
				toggle( 'dot', __( 'Chấm tròn trước text', 'puppy' ), __( 'Chỉ để trang trí, không thay cho nội dung chữ.', 'puppy' ) ),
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
				el( Choice, {
					label: __( 'Căn ngang trên mobile (< 768px)', 'puppy' ),
					value: [ 'left', 'center', 'right' ].includes( attributes.mobileAlign ) ? attributes.mobileAlign : 'inherit',
					options: [
						{ label: __( 'Trái', 'puppy' ), value: 'left' },
						{ label: __( 'Giữa', 'puppy' ), value: 'center' },
						{ label: __( 'Phải', 'puppy' ), value: 'right' },
						{ label: __( 'Như desktop', 'puppy' ), value: 'inherit' },
					],
					onChange: ( value ) => setAttributes( { mobileAlign: value } ),
				} ),
				el( Choice, {
					label: __( 'Căn dọc', 'puppy' ),
					value: valign,
					options: [
						{ label: __( 'Mặc định', 'puppy' ), value: 'auto' },
						{ label: __( 'Trên', 'puppy' ), value: 'top' },
						{ label: __( 'Giữa', 'puppy' ), value: 'center' },
						{ label: __( 'Dưới', 'puppy' ), value: 'bottom' },
					],
					onChange: ( value ) => setAttributes( { verticalAlign: value } ),
				} ),
				el(
					'p',
					{ className: 'components-base-control__help' },
					__( 'Căn dọc (và căn ngang khi nằm trong Row) có tác dụng khi badge đặt trong Row, Stack, Grid hoặc một cột của Columns: badge dời lên trên / giữa / xuống đáy khung cha. “Mặc định” = theo cài đặt căn của khung cha. Nếu đặt margin trên trong Spacing thì căn dọc giữa / dưới có thể bị ghi đè.', 'puppy' )
				)
			),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					{ title: __( 'Badge', 'puppy' ), initialOpen: false },
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm badge', 'puppy' ) )
				)
		);

		const badge = ( item, index ) =>
			el(
				'span',
				{ className: badgeClass },
				attributes.dot && el( 'span', { className: 'badge__dot', 'aria-hidden': true } ),
				el( RichText, {
					tagName: 'span',
					value: item.text,
					onChange: ( value ) => setItems( updateAt( items, index, { text: value } ) ),
					placeholder: __( 'Text badge…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} )
			);

		const tools = ( index ) =>
			items.length > 1 &&
			el(
				Fragment,
				null,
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
					label: __( 'Xóa badge', 'puppy' ),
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
						? el( 'span', { key: index, className: 'badge-group__edit-item' }, badge( item, index ), tools( index ) )
						: el( Fragment, { key: index }, badge( item, index ) )
				),
				isSelected &&
					items.length < MAX_ITEMS &&
					el( Button, { variant: 'tertiary', size: 'small', icon: 'plus', label: __( 'Thêm badge', 'puppy' ), onClick: addItem } )
			)
		);
	}

	registerBlockType( 'puppy/badge', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
