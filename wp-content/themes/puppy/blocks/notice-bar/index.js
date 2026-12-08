/**
 * Block puppy/notice-bar — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/notice.php); markup preview phải khớp.
 *
 * - Sửa tiêu đề, nhãn, nội dung, các mục danh sách ✓ trực tiếp trên canvas.
 * - Sidebar: màu (token theme), kiểu viền, bo góc, cỡ chữ, icon; ẩn/hiện tiêu đề / nhãn / nội dung / danh sách;
 *   kiểu tiêu đề (đậm hoặc eyebrow màu nhấn) + thẻ HTML; button tùy chọn (link, loại, cỡ, tab mới, sponsored).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, TextControl } = wp.components;

	const { Choice, RichList, RichListPanel, LinkListPanel, arrowIcon } = window.puppyBlockEditor;

	const VARIANTS = [ 'stone', 'green', 'amber', 'neutral', 'dark', 'danger' ];
	const BORDERS = [ 'bar', 'outline', 'box', 'plain' ];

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
				el( SelectControl, {
					label: __( 'Viền', 'puppy' ),
					value: border,
					options: [
						{ label: __( 'Vạch trái', 'puppy' ), value: 'bar' },
						{ label: __( 'Viền quanh + vạch trái', 'puppy' ), value: 'outline' },
						{ label: __( 'Khung đều (không vạch)', 'puppy' ), value: 'box' },
						{ label: __( 'Không viền', 'puppy' ), value: 'plain' },
					],
					onChange: ( value ) => setAttributes( { border: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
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
				toggle( 'showList', __( 'Danh sách ✓', 'puppy' ) ),
				toggle( 'showLinks', __( 'Hàng link CTA (→)', 'puppy' ) ),
				toggle( 'showButton', __( 'Button', 'puppy' ) )
			),
			attributes.showButton &&
				el(
					PanelBody,
					{ title: __( 'Button', 'puppy' ) },
					el( TextControl, {
						label: __( 'Link (URL)', 'puppy' ),
						type: 'url',
						value: attributes.buttonUrl || '',
						onChange: ( value ) => setAttributes( { buttonUrl: value } ),
						help: ! String( attributes.buttonUrl || '' ).trim() ? __( 'Chưa có link — button sẽ không hiện trên trang.', 'puppy' ) : undefined,
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label: __( 'Loại', 'puppy' ),
						value: attributes.buttonVariant,
						options: [
							{ label: __( 'Primary — nền xanh', 'puppy' ), value: 'primary' },
							{ label: __( 'Secondary — viền, nền trong suốt', 'puppy' ), value: 'secondary' },
							{ label: __( 'Trắng — viền, nền trắng', 'puppy' ), value: 'white' },
						],
						onChange: ( value ) => setAttributes( { buttonVariant: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					el( Choice, {
						label: __( 'Kích thước', 'puppy' ),
						value: attributes.buttonSize || 'md',
						options: [
							{ label: __( 'Lớn', 'puppy' ), value: 'default' },
							{ label: __( 'Vừa', 'puppy' ), value: 'md' },
							{ label: __( 'Nhỏ', 'puppy' ), value: 'sm' },
						],
						onChange: ( value ) => setAttributes( { buttonSize: value } ),
					} ),
					toggle( 'buttonArrow', __( 'Hiện mũi tên', 'puppy' ) ),
					toggle( 'buttonNewTab', __( 'Mở link trong tab mới', 'puppy' ) ),
					toggle( 'buttonSponsored', __( 'Link affiliate (rel="sponsored")', 'puppy' ) )
				),
			attributes.showLinks &&
				el( LinkListPanel, {
					title: __( 'Link CTA', 'puppy' ),
					items: attributes.links,
					onChange: ( value ) => setAttributes( { links: value } ),
					initialOpen: true,
				} ),
			attributes.showList &&
				el( RichListPanel, {
					title: __( 'Danh sách ✓', 'puppy' ),
					items: attributes.items,
					onChange: ( value ) => setAttributes( { items: value } ),
				} )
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
							} ),
						attributes.showLinks &&
							el(
								'ul',
								{ className: 'notice__links' },
								( Array.isArray( attributes.links ) ? attributes.links : [] ).map( ( link, index ) =>
									el(
										'li',
										{ key: index },
										el( 'span', { className: 'link-cta' }, link.text || __( '(Link trống)', 'puppy' ), arrowIcon( 'link-cta__icon' ) )
									)
								)
							),
						attributes.showButton &&
							el(
								'div',
								{ className: 'notice__actions' },
								el(
									'span',
									{
										className: [
											'btn',
											{ primary: 'btn-primary', secondary: 'btn-secondary', white: 'btn-secondary btn-filled' }[ attributes.buttonVariant ] ||
												'btn-primary',
											{ default: '', md: 'btn-md', sm: 'btn-sm' }[ attributes.buttonSize || 'md' ],
										]
											.filter( Boolean )
											.join( ' ' ),
									},
									el( RichText, {
										tagName: 'span',
										value: attributes.buttonText,
										onChange: ( value ) => setAttributes( { buttonText: value } ),
										placeholder: __( 'Text button…', 'puppy' ),
										allowedFormats: [],
									} ),
									attributes.buttonArrow && arrowIcon()
								)
							)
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
