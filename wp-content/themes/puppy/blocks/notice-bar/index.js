/**
 * Block puppy/notice-bar — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/notice.php); markup preview phải khớp.
 *
 * - Sửa nhãn + nội dung trực tiếp trên canvas.
 * - Sidebar: màu (token theme), kiểu viền, bo góc, cỡ chữ, icon, ẩn/hiện nhãn.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl } = wp.components;

	const { Choice } = window.puppyBlockEditor;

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

	function Edit( { attributes, setAttributes } ) {
		const variant = VARIANTS.includes( attributes.variant ) ? attributes.variant : 'stone';
		const border = BORDERS.includes( attributes.border ) ? attributes.border : 'bar';

		const blockProps = useBlockProps( { className: 'notice-bar' } );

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
