/**
 * Block puppy/card-grid — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * - Sửa tiêu đề, mô tả từng thẻ trực tiếp trên canvas.
 * - Khi block đang được chọn: mỗi thẻ có nút lên / xuống / xóa, cuối lưới có "Thêm thẻ".
 * - Chế độ `layout`: columns (lưới 2–4 cột) | rows (mỗi thẻ một hàng). Màu số / tiêu đề / mô tả = slug palette.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, RangeControl, Button } = wp.components;

	const {
		updateAt,
		removeAt,
		move,
		Choice,
		SectionControls,
		sectionStyle,
		colorVars,
		PaletteColorControl,
		RichListPanel,
		iconSvg,
		iconOptions,
		ImagePicker,
	} = window.puppyBlockEditor;

	// Khớp $puppy_color_vars trong render.php.
	const COLOR_VARS = {
		numberColor: '--card-num-color',
		titleColor: '--card-title-color',
		textColor: '--card-text-color',
	};

	const MAX_ITEMS = 12;
	const pad = ( number ) => String( number ).padStart( 2, '0' );

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const TitleTag = attributes.titleLevel === 4 ? 'h4' : 'h3';

		const rows = attributes.layout === 'rows';
		// Khớp $puppy_style trong render.php: kiểu thẻ chỉ áp dụng cho chế độ cột.
		const cardStyle = ! rows && [ 'boxed', 'bordered', 'facts' ].includes( attributes.cardStyle ) ? attributes.cardStyle : 'plain';
		const plain = cardStyle === 'plain';
		const showImage = attributes.showImage && ! rows;
		const blockProps = useBlockProps( {
			className: [
				'block-section card-grid',
				plain && attributes.showBottomDivider ? 'card-grid--bottom-divider' : '',
				plain ? '' : `card-grid--style-${ cardStyle }`,
				attributes.cardSize === 'compact' ? 'card-grid--compact' : '',
			]
				.filter( Boolean )
				.join( ' ' ),
			style: {
				...sectionStyle( attributes ),
				...colorVars( attributes, COLOR_VARS ),
				// Khớp $puppy_row_space trong render.php.
				...( rows ? { '--card-row-space': `${ Math.max( 0, Math.min( 120, attributes.rowSpacing ?? 24 ) ) }px` } : {} ),
			},
		} );
		const listClass = (
			rows
				? [
						'card-grid__list',
						'card-grid__list--rows',
						attributes.rowStyle === 'steps' ? 'card-grid__list--steps' : '',
						attributes.showDividers ? 'card-grid__list--row-dividers' : '',
				  ]
				: [
						'card-grid__list',
						`card-grid__list--cols-${ attributes.columns }`,
						plain && attributes.showDividers ? 'card-grid__list--dividers' : '',
				  ]
		)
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
					label: __( 'Chế độ', 'puppy' ),
					value: attributes.layout || 'columns',
					options: [
						{ label: __( 'Cột', 'puppy' ), value: 'columns' },
						{ label: __( 'Hàng', 'puppy' ), value: 'rows' },
					],
					onChange: ( value ) => setAttributes( { layout: value } ),
				} ),
				! rows &&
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
				rows &&
					el( Choice, {
						label: __( 'Kiểu hàng', 'puppy' ),
						value: attributes.rowStyle === 'steps' ? 'steps' : 'default',
						options: [
							{ label: __( 'Tiêu đề lớn', 'puppy' ), value: 'default' },
							{ label: __( 'Bước (số bên trái)', 'puppy' ), value: 'steps' },
						],
						onChange: ( value ) => setAttributes( { rowStyle: value } ),
					} ),
				rows &&
					el( RangeControl, {
						label: __( 'Khoảng cách trên / dưới mỗi hàng (px)', 'puppy' ),
						help: __( 'Áp dụng cho tất cả các hàng.', 'puppy' ),
						value: attributes.rowSpacing ?? 24,
						onChange: ( value ) => setAttributes( { rowSpacing: value ?? 24 } ),
						min: 0,
						max: 120,
						allowReset: true,
						resetFallbackValue: 24,
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				! rows &&
					el( SelectControl, {
						label: __( 'Kiểu thẻ', 'puppy' ),
						value: cardStyle,
						options: [
							{ label: __( 'Đường chia dọc (mặc định)', 'puppy' ), value: 'plain' },
							{ label: __( 'Hộp riêng (nền paper-stone)', 'puppy' ), value: 'boxed' },
							{ label: __( 'Lưới kẻ ô', 'puppy' ), value: 'bordered' },
							{ label: __( 'Bảng thông số (nhãn + giá trị đậm)', 'puppy' ), value: 'facts' },
						],
						onChange: ( value ) => setAttributes( { cardStyle: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				! rows &&
					cardStyle !== 'facts' &&
					el( ToggleControl, {
						label: __( 'Cỡ chữ gọn', 'puppy' ),
						help: __( 'Tiêu đề nhỏ, mô tả text-meta màu nhạt (thẻ có ảnh, lưới tính năng).', 'puppy' ),
						checked: attributes.cardSize === 'compact',
						onChange: ( value ) => setAttributes( { cardSize: value ? 'compact' : 'default' } ),
						__nextHasNoMarginBottom: true,
					} ),
				toggle( 'showNumber', __( 'Hiện số thứ tự (01, 02…)', 'puppy' ) ),
				toggle( 'showIcon', __( 'Hiện icon (chọn ở panel “Icon & ảnh”)', 'puppy' ) ),
				! rows && toggle( 'showImage', __( 'Hiện ảnh đầu thẻ', 'puppy' ) ),
				( plain || rows ) &&
					toggle( 'showDividers', rows ? __( 'Đường kẻ giữa các hàng', 'puppy' ) : __( 'Đường chia giữa các cột', 'puppy' ) ),
				plain && toggle( 'showBottomDivider', __( 'Đường kẻ dưới lưới', 'puppy' ) ),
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
				{ title: __( 'Màu chữ', 'puppy' ), initialOpen: false },
				attributes.showNumber &&
					el( PaletteColorControl, {
						label: __( 'Màu số thứ tự', 'puppy' ),
						value: attributes.numberColor || '',
						onChange: ( slug ) => setAttributes( { numberColor: slug } ),
					} ),
				el( PaletteColorControl, {
					label: __( 'Màu tiêu đề', 'puppy' ),
					value: attributes.titleColor || '',
					onChange: ( slug ) => setAttributes( { titleColor: slug } ),
				} ),
				el( PaletteColorControl, {
					label: __( 'Màu mô tả', 'puppy' ),
					value: attributes.textColor || '',
					onChange: ( slug ) => setAttributes( { textColor: slug } ),
				} ),
				el( 'p', { className: 'components-base-control__help' }, __( 'Bỏ chọn để dùng màu mặc định.', 'puppy' ) )
			),
			el(
				PanelBody,
				{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
				el( SectionControls, { attributes, setAttributes } )
			),
			attributes.showIcon &&
				el(
					PanelBody,
					{ title: __( 'Icon & ảnh', 'puppy' ), initialOpen: false },
					items.map( ( item, index ) =>
						el( SelectControl, {
							key: index,
							label: `${ index + 1 }. ${ String( item.title || '' ).replace( /<[^>]*>/g, '' ) || __( '(chưa có tiêu đề)', 'puppy' ) }`,
							value: item.icon || '',
							options: iconOptions(),
							onChange: ( value ) => setItems( updateAt( items, index, { icon: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					)
				),
			el( RichListPanel, {
				title: __( 'Thẻ', 'puppy' ),
				items,
				onChange: setItems,
				max: MAX_ITEMS,
				getLabel: ( item ) => item.title || item.text,
				newItem: { title: '', text: '' },
				addLabel: __( 'Thêm thẻ', 'puppy' ),
			} )
		);

		const list = el(
			'ol',
			{ className: listClass },
			items.map( ( item, index ) =>
				el(
					'li',
					{
						key: index,
						className: 'card-grid__item' + ( attributes.showIcon && iconSvg( item.icon ) ? ' card-grid__item--has-icon' : '' ),
					},
					showImage &&
						el(
							'div',
							{ className: 'card-grid__media' },
							el( ImagePicker, {
								item,
								isSelected,
								imgClassName: 'card-grid__image',
								placeholderClassName: 'card-grid__placeholder',
								onChange: ( patch ) => setItems( updateAt( items, index, patch ) ),
							} )
						),
					attributes.showIcon &&
						iconSvg( item.icon ) &&
						el( 'span', { className: 'card-grid__icon' }, iconSvg( item.icon ) ),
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
								icon: rows ? 'arrow-up-alt2' : 'arrow-left-alt2',
								size: 'small',
								label: __( 'Lên trước', 'puppy' ),
								disabled: index === 0,
								onClick: () => setItems( move( items, index, index - 1 ) ),
							} ),
							el( Button, {
								icon: rows ? 'arrow-down-alt2' : 'arrow-right-alt2',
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
