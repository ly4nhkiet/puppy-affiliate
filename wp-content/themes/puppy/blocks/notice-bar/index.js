/**
 * Block puppy/notice-bar — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/notice.php); markup preview phải khớp.
 *
 * - Sửa tiêu đề, nhãn, nội dung, các mục danh sách ✓ trực tiếp trên canvas.
 * - Sidebar: màu (token theme), kiểu viền, bo góc, cỡ chữ, icon; ẩn/hiện tiêu đề / nhãn / nội dung / danh sách;
 *   kiểu tiêu đề (đậm hoặc eyebrow màu nhấn) + thẻ HTML.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl } = wp.components;

	const { Choice, RichList } = window.puppyBlockEditor;

	const VARIANTS = [ 'stone', 'green', 'amber', 'neutral', 'dark', 'danger' ];
	const BORDERS = [ 'bar', 'outline', 'plain' ];

	const infoIcon = () =>
		el(
			'svg',
			{
				className: 'notice__icon',
				width: 18,
				height: 18,
				viewBox: '0 0 20 20',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.6,
				strokeLinecap: 'round',
				'aria-hidden': true,
				focusable: false,
			},
			el( 'circle', { cx: 10, cy: 10, r: 8 } ),
			el( 'path', { d: 'M10 9v5M10 6.2v.1' } )
		);

	function Edit( { attributes, setAttributes, isSelected } ) {
		const variant = VARIANTS.includes( attributes.variant ) ? attributes.variant : 'stone';
		const border = BORDERS.includes( attributes.border ) ? attributes.border : 'bar';

		const blockProps = useBlockProps( { className: 'notice-bar' } );
		const titleTag = [ 'h2', 'h3', 'h4', 'p' ].includes( attributes.titleTag ) ? attributes.titleTag : 'p';

		const noticeClass = [
			'notice',
			`notice--${ variant }`,
			`notice--${ border }`,
			attributes.rounded ? 'notice--rounded' : '',
			attributes.size === 'lg' ? 'notice--lg' : '',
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

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Kiểu', 'puppy' ) },
				el( SelectControl, {
					label: __( 'Màu', 'puppy' ),
					value: variant,
					options: [
						{ label: __( 'Stone — nền paper-stone, vạch xanh', 'puppy' ), value: 'stone' },
						{ label: __( 'Xanh — nền xanh nhạt, vạch xanh', 'puppy' ), value: 'green' },
						{ label: __( 'Amber — nền amber nhạt, vạch amber', 'puppy' ), value: 'amber' },
						{ label: __( 'Trắng — nền trắng, vạch ink-primary', 'puppy' ), value: 'neutral' },
						{ label: __( 'Đậm — nền ink-primary, chữ trắng', 'puppy' ), value: 'dark' },
						{ label: __( 'Lỗi / cảnh báo — nền danger-bg, vạch danger', 'puppy' ), value: 'danger' },
					],
					onChange: ( value ) => setAttributes( { variant: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( Choice, {
					label: __( 'Viền', 'puppy' ),
					value: border,
					options: [
						{ label: __( 'Vạch trái', 'puppy' ), value: 'bar' },
						{ label: __( 'Viền quanh', 'puppy' ), value: 'outline' },
						{ label: __( 'Không', 'puppy' ), value: 'plain' },
					],
					onChange: ( value ) => setAttributes( { border: value } ),
				} ),
				el( Choice, {
					label: __( 'Cỡ chữ', 'puppy' ),
					value: attributes.size === 'lg' ? 'lg' : 'default',
					options: [
						{ label: __( 'Nhỏ (meta)', 'puppy' ), value: 'default' },
						{ label: __( 'Lớn (body)', 'puppy' ), value: 'lg' },
					],
					onChange: ( value ) => setAttributes( { size: value } ),
				} ),
				toggle( 'rounded', __( 'Bo góc 10px', 'puppy' ) ),
				toggle( 'showIcon', __( 'Icon thông tin', 'puppy' ) ),
				toggle( 'showLabel', __( 'Hiện nhãn đậm', 'puppy' ) )
			),
			el(
				PanelBody,
				{ title: __( 'Nội dung', 'puppy' ) },
				toggle( 'showTitle', __( 'Tiêu đề phía trên', 'puppy' ) ),
				attributes.showTitle &&
					el( Choice, {
						label: __( 'Kiểu tiêu đề', 'puppy' ),
						value: attributes.titleStyle === 'eyebrow' ? 'eyebrow' : 'heading',
						options: [
							{ label: __( 'Đậm', 'puppy' ), value: 'heading' },
							{ label: __( 'Nhỏ, màu nhấn', 'puppy' ), value: 'eyebrow' },
						],
						onChange: ( value ) => setAttributes( { titleStyle: value } ),
					} ),
				attributes.showTitle &&
					el( SelectControl, {
						label: __( 'Thẻ tiêu đề', 'puppy' ),
						help: __( 'H2 / H3 sẽ xuất hiện trong mục lục nếu cấp đó được chọn làm điểm neo.', 'puppy' ),
						value: titleTag,
						options: [ 'p', 'h2', 'h3', 'h4' ].map( ( value ) => ( { label: value.toUpperCase(), value } ) ),
						onChange: ( value ) => setAttributes( { titleTag: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				toggle( 'showText', __( 'Nhãn + nội dung', 'puppy' ) ),
				toggle( 'showList', __( 'Danh sách ✓', 'puppy' ) )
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
					{ className: noticeClass, role: 'note' },
					attributes.showIcon && infoIcon(),
					el(
						'div',
						{ className: 'notice__content' },
						attributes.showTitle &&
							el( RichText, {
								tagName: titleTag,
								className: `notice__title notice__title--${ attributes.titleStyle === 'eyebrow' ? 'eyebrow' : 'heading' }`,
								value: attributes.title,
								onChange: ( value ) => setAttributes( { title: value } ),
								placeholder: __( 'Tiêu đề…', 'puppy' ),
								allowedFormats: [ 'core/italic' ],
							} ),
						attributes.showText &&
							el(
								'p',
							{ className: 'notice__body' },
							attributes.showLabel &&
								el( RichText, {
									tagName: 'strong',
									className: 'notice__label',
									value: attributes.label,
									onChange: ( value ) => setAttributes( { label: value } ),
									placeholder: __( 'Nhãn…', 'puppy' ),
									allowedFormats: [],
								} ),
							attributes.showLabel && ' ',
							el( RichText, {
								tagName: 'span',
								value: attributes.text,
								onChange: ( value ) => setAttributes( { text: value } ),
								placeholder: __( 'Nội dung ghi chú…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} )
						),
						attributes.showList &&
							el( RichList, {
								items: attributes.items,
								onChange: ( value ) => setAttributes( { items: value } ),
								isSelected,
								className: 'notice__list',
								itemClassName: 'notice__list-item',
								placeholder: __( 'Mục danh sách…', 'puppy' ),
							} )
					)
				)
			)
		);
	}

	registerBlockType( 'puppy/notice-bar', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
