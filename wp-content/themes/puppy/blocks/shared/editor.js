/**
 * Helper dùng chung cho editor của các block (handle `puppy-block-editor`, đăng ký trong inc/blocks.php).
 * Block dùng bằng cách thêm 'puppy-block-editor' vào dependencies trong index.asset.php
 * rồi đọc `window.puppyBlockEditor`.
 *
 * JS thuần + global `wp`, không cần build.
 */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useSettings, RichText } = wp.blockEditor;
	const {
		RangeControl,
		ColorPalette,
		BaseControl,
		SelectControl,
		TextControl,
		ToggleControl,
		Button,
		__experimentalToggleGroupControl: ToggleGroupControl,
		__experimentalToggleGroupControlOption: ToggleGroupControlOption,
	} = wp.components;

	/* ---------- Mảng: thao tác không đổi mảng gốc ---------- */

	const updateAt = ( list, index, patch ) =>
		list.map( ( item, i ) => ( i === index ? { ...item, ...patch } : item ) );
	const replaceAt = ( list, index, value ) => list.map( ( item, i ) => ( i === index ? value : item ) );
	const removeAt = ( list, index ) => list.filter( ( _, i ) => i !== index );
	const move = ( list, from, to ) => {
		if ( to < 0 || to >= list.length ) {
			return list;
		}
		const next = [ ...list ];
		const [ item ] = next.splice( from, 1 );
		next.splice( to, 0, item );
		return next;
	};

	/* ---------- UI ---------- */

	const arrowIcon = ( className = 'btn__icon' ) =>
		el(
			'svg',
			{
				className,
				width: 16,
				height: 16,
				viewBox: '0 0 16 16',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.6,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': true,
			},
			el( 'path', { d: 'M3 8h10M9 4l4 4-4 4' } )
		);

	/**
	 * Chọn 1 trong vài giá trị (ToggleGroup nếu có, không thì Select).
	 */
	function Choice( { label, value, options, onChange } ) {
		if ( ToggleGroupControl && ToggleGroupControlOption ) {
			return el(
				ToggleGroupControl,
				{ label, value, onChange, isBlock: true, __next40pxDefaultSize: true, __nextHasNoMarginBottom: true },
				options.map( ( option ) =>
					el( ToggleGroupControlOption, { key: option.value, value: option.value, label: option.label } )
				)
			);
		}

		return el( SelectControl, {
			label,
			value,
			options,
			onChange,
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	/**
	 * Padding trên/dưới + màu nền (palette theme.json + "Transparent") cho block có class `block-section`.
	 * Mặc định / bỏ chọn = transparent (khớp puppy_block_section_style()).
	 */
	function SectionControls( { attributes, setAttributes, defaultBg = 'transparent', background = true } ) {
		const [ themePalette = [] ] = useSettings( 'color.palette' );
		const palette = [
			{ name: __( 'Transparent', 'puppy' ), slug: 'transparent', color: 'transparent' },
			...themePalette,
		];
		const current = palette.find( ( color ) => color.slug === ( attributes.backgroundColor || defaultBg ) );

		const padding = ( key, label ) =>
			el( RangeControl, {
				label,
				value: attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value ?? 68 } ),
				min: 0,
				max: 200,
				allowReset: true,
				resetFallbackValue: 68,
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );

		return el(
			Fragment,
			null,
			padding( 'paddingTop', __( 'Padding trên (px)', 'puppy' ) ),
			padding( 'paddingBottom', __( 'Padding dưới (px)', 'puppy' ) ),
			background &&
			el(
				BaseControl,
				{ label: __( 'Màu nền', 'puppy' ), __nextHasNoMarginBottom: true },
				el( ColorPalette, {
					colors: palette,
					value: current ? current.color : undefined,
					disableCustomColors: true,
					clearable: true,
					onChange: ( value ) => {
						const picked = palette.find( ( color ) => color.color === value );
						setAttributes( { backgroundColor: picked ? picked.slug : defaultBg } );
					},
				} )
			)
		);
	}

	/**
	 * Biến CSS màu từ attributes lưu slug palette (khớp puppy_block_color_vars() trong PHP).
	 * map: { attributeKey: '--css-var' }.
	 */
	const colorVars = ( attributes, map ) => {
		const style = {};
		Object.keys( map ).forEach( ( key ) => {
			if ( attributes[ key ] ) {
				style[ map[ key ] ] = `var(--wp--preset--color--${ attributes[ key ] })`;
			}
		} );
		return style;
	};

	/**
	 * Biến CSS màu chữ của header (khớp section-header.php): headingColor, descriptionColor, linkColor
	 * là slug palette; rỗng = màu mặc định.
	 */
	const headerColorStyle = ( attributes ) => {
		const style = {};
		const map = {
			headingColor: '--section-title-color',
			descriptionColor: '--section-desc-color',
			linkColor: '--section-link-color',
		};
		Object.keys( map ).forEach( ( key ) => {
			if ( attributes[ key ] ) {
				style[ map[ key ] ] = `var(--wp--preset--color--${ attributes[ key ] })`;
			}
		} );
		return style;
	};

	/**
	 * Chọn một màu trong palette theme.json, lưu slug; bỏ chọn = '' (màu mặc định).
	 */
	function PaletteColorControl( { label, value, onChange } ) {
		const [ palette = [] ] = useSettings( 'color.palette' );
		const current = palette.find( ( color ) => color.slug === value );

		return el(
			BaseControl,
			{ label, __nextHasNoMarginBottom: true },
			el( ColorPalette, {
				colors: palette,
				value: current ? current.color : undefined,
				disableCustomColors: true,
				clearable: true,
				onChange: ( next ) => {
					const picked = palette.find( ( color ) => color.color === next );
					onChange( picked ? picked.slug : '' );
				},
			} )
		);
	}

	/**
	 * Màu chữ tiêu đề / mô tả / link của SectionHeader (attributes headingColor, descriptionColor, linkColor).
	 */
	function SectionHeaderColorControls( { attributes, setAttributes } ) {
		const control = ( key, label ) =>
			el( PaletteColorControl, {
				label,
				value: attributes[ key ] || '',
				onChange: ( slug ) => setAttributes( { [ key ]: slug } ),
			} );

		return el(
			Fragment,
			null,
			control( 'headingColor', __( 'Màu tiêu đề', 'puppy' ) ),
			control( 'descriptionColor', __( 'Màu mô tả', 'puppy' ) ),
			attributes.showLink && control( 'linkColor', __( 'Màu link', 'puppy' ) ),
			el( 'p', { className: 'components-base-control__help' }, __( 'Bỏ chọn để dùng màu mặc định.', 'puppy' ) )
		);
	}

	/**
	 * Cấp thẻ tiêu đề section: 1–6, sai / trống = 2 (khớp section-header.php).
	 * Chỉ đổi thẻ HTML (SEO / outline), cỡ chữ giữ text-h2 theo vai trò.
	 */
	function headingLevel( value ) {
		const level = parseInt( value, 10 );
		return level >= 1 && level <= 6 ? level : 2;
	}

	/**
	 * Tiêu đề + mô tả đầu section (khớp template-parts/components/section-header.php).
	 * Đọc attributes: (tùy chọn) showEyebrow, eyebrow, headingSize ('sm'), wide;
	 * showHeading, showDescription, heading, description, headingLevel, headerAlign
	 * và (tùy chọn) showLink, linkText — CTA link bên phải, URL nhập ở sidebar.
	 */
	function SectionHeader( { attributes, setAttributes } ) {
		const showEyebrow = !! attributes.showEyebrow;
		const showHeading = attributes.showHeading !== false;
		const showDescription = attributes.showDescription !== false;
		const showLink = !! attributes.showLink;

		if ( ! showEyebrow && ! showHeading && ! showDescription && ! showLink ) {
			return null;
		}

		const className =
			'block-section__header' +
			( attributes.headerAlign === 'center' ? ' block-section__header--center' : '' ) +
			( showLink ? ' block-section__header--with-link' : '' ) +
			( attributes.headingSize === 'sm' ? ' block-section__header--sm' : '' ) +
			( attributes.wide ? ' block-section__header--wide' : '' );
		const style = headerColorStyle( attributes );

		const text = [
			showEyebrow &&
				el( RichText, {
					key: 'eyebrow',
					tagName: 'p',
					className: 'block-section__eyebrow',
					value: attributes.eyebrow,
					onChange: ( value ) => setAttributes( { eyebrow: value } ),
					placeholder: __( 'Eyebrow…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} ),
			showHeading &&
				el( RichText, {
					key: 'heading',
					tagName: 'h' + headingLevel( attributes.headingLevel ),
					className: 'block-section__title',
					value: attributes.heading,
					onChange: ( value ) => setAttributes( { heading: value } ),
					placeholder: __( 'Tiêu đề section…', 'puppy' ),
					allowedFormats: [ 'core/italic' ],
				} ),
			showDescription &&
				el( RichText, {
					key: 'description',
					tagName: 'p',
					className: 'block-section__desc',
					value: attributes.description,
					onChange: ( value ) => setAttributes( { description: value } ),
					placeholder: __( 'Mô tả section…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
				} ),
		];

		if ( ! showLink ) {
			return el( 'div', { className, style }, text );
		}

		return el(
			'div',
			{ className, style },
			el( 'div', { className: 'block-section__header-main' }, text ),
			el(
				'span',
				{ className: 'link-cta block-section__link' + ( attributes.linkColor ? ' block-section__link--custom' : '' ) },
				el( RichText, {
					tagName: 'span',
					value: attributes.linkText,
					onChange: ( value ) => setAttributes( { linkText: value } ),
					placeholder: __( 'Text link…', 'puppy' ),
					allowedFormats: [],
					withoutInteractiveFormatting: true,
				} ),
				arrowIcon( 'link-cta__icon' )
			)
		);
	}

	/**
	 * Cài đặt link của SectionHeader (showLink, linkUrl, linkNewTab).
	 * Chỉ block có các attribute này mới gọi.
	 */
	function SectionHeaderLinkControls( { attributes, setAttributes } ) {
		return el(
			Fragment,
			null,
			el( ToggleControl, {
				label: __( 'Hiện link', 'puppy' ),
				checked: !! attributes.showLink,
				onChange: ( value ) => setAttributes( { showLink: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			attributes.showLink &&
				el( TextControl, {
					label: __( 'URL link', 'puppy' ),
					type: 'url',
					value: attributes.linkUrl || '',
					onChange: ( value ) => setAttributes( { linkUrl: value } ),
					help: __( 'Link chỉ hiện trên trang khi có cả text và URL.', 'puppy' ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
			attributes.showLink &&
				el( ToggleControl, {
					label: __( 'Mở link trong tab mới', 'puppy' ),
					checked: !! attributes.linkNewTab,
					onChange: ( value ) => setAttributes( { linkNewTab: value } ),
					__nextHasNoMarginBottom: true,
				} )
		);
	}

	/**
	 * Cài đặt cho SectionHeader: ẩn/hiện, thẻ tiêu đề, căn lề.
	 */
	function SectionHeaderControls( { attributes, setAttributes } ) {
		return el(
			Fragment,
			null,
			el( ToggleControl, {
				label: __( 'Hiện tiêu đề', 'puppy' ),
				checked: attributes.showHeading !== false,
				onChange: ( value ) => setAttributes( { showHeading: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( ToggleControl, {
				label: __( 'Hiện mô tả', 'puppy' ),
				checked: attributes.showDescription !== false,
				onChange: ( value ) => setAttributes( { showDescription: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( SelectControl, {
				label: __( 'Thẻ tiêu đề', 'puppy' ),
				value: String( headingLevel( attributes.headingLevel ) ),
				options: [ 1, 2, 3, 4, 5, 6 ].map( ( level ) => ( { label: 'H' + level, value: String( level ) } ) ),
				help: __( 'Chỉ đổi thẻ HTML (cấu trúc heading / SEO), cỡ chữ giữ nguyên. Mỗi trang chỉ nên có một H1.', 'puppy' ),
				onChange: ( value ) => setAttributes( { headingLevel: Number( value ) } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( Choice, {
				label: __( 'Căn lề', 'puppy' ),
				value: attributes.headerAlign || 'left',
				options: [
					{ label: __( 'Trái', 'puppy' ), value: 'left' },
					{ label: __( 'Giữa', 'puppy' ), value: 'center' },
				],
				onChange: ( value ) => setAttributes( { headerAlign: value } ),
			} )
		);
	}

	/**
	 * Inline style cho `block-section` (khớp puppy_block_section_style() trong PHP).
	 */
	const sectionStyle = ( attributes ) => ( {
		'--section-pt': `${ attributes.paddingTop }px`,
		'--section-pb': `${ attributes.paddingBottom }px`,
		// Không có attribute backgroundColor (vd. puppy/section-heading) hoặc `transparent`: nền trong suốt.
		'--section-bg':
			attributes.backgroundColor && attributes.backgroundColor !== 'transparent'
				? `var(--wp--preset--color--${ attributes.backgroundColor })`
				: 'transparent',
	} );

	/**
	 * Danh sách mục text (mảng chuỗi HTML) sửa trực tiếp trên canvas: mỗi mục một RichText;
	 * khi block được chọn có nút ↑ ↓ / Xóa cạnh từng mục và nút "Thêm mục".
	 * Markup: <ul|ol class={className}><li class={itemClassName}>…</li></ul> — khớp render.php của block.
	 */
	function RichList( {
		items,
		onChange,
		isSelected,
		tagName = 'ul',
		className,
		itemClassName,
		placeholder,
		formats = [ 'core/bold', 'core/italic', 'core/link' ],
		max = 20,
	} ) {
		const list = Array.isArray( items ) ? items : [];

		return el(
			Fragment,
			null,
			el(
				tagName,
				{ className },
				list.map( ( item, index ) =>
					el(
						'li',
						{ key: index, className: itemClassName },
						el( RichText, {
							tagName: 'span',
							value: item,
							onChange: ( value ) => onChange( replaceAt( list, index, value ) ),
							placeholder: placeholder || __( 'Nội dung mục…', 'puppy' ),
							allowedFormats: formats,
						} ),
						isSelected &&
							el(
								'span',
								{ className: 'puppy-rich-list__tools' },
								el( Button, {
									icon: 'arrow-up-alt2',
									size: 'small',
									label: __( 'Lên trước', 'puppy' ),
									disabled: index === 0,
									onClick: () => onChange( move( list, index, index - 1 ) ),
								} ),
								el( Button, {
									icon: 'arrow-down-alt2',
									size: 'small',
									label: __( 'Ra sau', 'puppy' ),
									disabled: index === list.length - 1,
									onClick: () => onChange( move( list, index, index + 1 ) ),
								} ),
								el( Button, {
									icon: 'trash',
									size: 'small',
									isDestructive: true,
									label: __( 'Xóa mục', 'puppy' ),
									onClick: () => onChange( removeAt( list, index ) ),
								} )
							)
					)
				)
			),
			isSelected &&
				list.length < max &&
				el(
					Button,
					{
						className: 'puppy-rich-list__add',
						variant: 'tertiary',
						size: 'small',
						icon: 'plus',
						onClick: () => onChange( [ ...list, '' ] ),
					},
					__( 'Thêm mục', 'puppy' )
				)
		);
	}

	/**
	 * Panel sidebar quản lý danh sách của RichList: mỗi mục một dòng (xem trước text) + ↑ ↓ / Xóa, nút "Thêm mục".
	 * Dùng kèm RichList để xóa / đổi thứ tự được cả khi không thao tác trên canvas.
	 * Danh sách object (vd. thẻ { title, text }): truyền getLabel + newItem.
	 */
	function RichListPanel( {
		title,
		items,
		onChange,
		max = 20,
		initialOpen = true,
		getLabel = null, // mục dạng object: hàm trả về text xem trước (mặc định: chính mục là chuỗi HTML)
		newItem = '', // giá trị mục mới khi bấm "Thêm mục"
		addLabel = null,
	} ) {
		const { PanelBody, Flex, FlexItem } = wp.components;
		const list = Array.isArray( items ) ? items : [];
		const plain = ( value ) => String( value || '' ).replace( /<[^>]*>/g, '' ).trim();

		return el(
			PanelBody,
			{ title: `${ title } (${ list.length })`, initialOpen },
			list.map( ( item, index ) =>
				el(
					Flex,
					{ key: index, align: 'center', gap: 1, style: { marginBottom: '8px' } },
					el(
						FlexItem,
						{ isBlock: true, style: { minWidth: 0, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } },
						`${ index + 1 }. ${ plain( getLabel ? getLabel( item ) : item ) || __( '(trống)', 'puppy' ) }`
					),
					el( Button, {
						icon: 'arrow-up-alt2',
						size: 'small',
						label: __( 'Lên trước', 'puppy' ),
						disabled: index === 0,
						onClick: () => onChange( move( list, index, index - 1 ) ),
					} ),
					el( Button, {
						icon: 'arrow-down-alt2',
						size: 'small',
						label: __( 'Ra sau', 'puppy' ),
						disabled: index === list.length - 1,
						onClick: () => onChange( move( list, index, index + 1 ) ),
					} ),
					el( Button, {
						icon: 'trash',
						size: 'small',
						isDestructive: true,
						label: __( 'Xóa mục', 'puppy' ),
						onClick: () => onChange( removeAt( list, index ) ),
					} )
				)
			),
			list.length < max &&
				el(
					Button,
					{
						variant: 'secondary',
						icon: 'plus',
						onClick: () => onChange( [ ...list, typeof newItem === 'object' ? { ...newItem } : newItem ] ),
					},
					addLabel || __( 'Thêm mục', 'puppy' )
				)
		);
	}

	/* ---------- Icon dùng chung (dữ liệu từ puppy_block_icons() — inc/block-helpers.php) ---------- */

	const blockIcons = () => window.puppyBlockIcons || {};

	/** SVG icon trang trí theo slug (khớp puppy_block_icon_svg()); slug lạ = null. */
	const iconSvg = ( slug, className ) => {
		const icon = blockIcons()[ slug ];
		if ( ! icon ) {
			return null;
		}
		return el(
			'svg',
			{
				className,
				width: 20,
				height: 20,
				viewBox: '0 0 24 24',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.6,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': true,
			},
			icon.paths.map( ( d, i ) => el( 'path', { key: i, d } ) )
		);
	};

	/** Options cho SelectControl chọn icon. */
	const iconOptions = () => [
		{ label: __( '— Không có icon —', 'puppy' ), value: '' },
		...Object.keys( blockIcons() ).map( ( slug ) => ( { label: blockIcons()[ slug ].label, value: slug } ) ),
	];

	/* ---------- Ảnh của một mục (imageId / imageUrl / imageAlt) ---------- */

	/** Chuẩn hóa media chọn từ Media Library thành patch { imageId, imageUrl, imageAlt }. */
	const mediaPatch = ( media ) => ( {
		imageId: media.id,
		imageUrl: media.sizes?.large?.url || media.url,
		imageAlt: media.alt || '',
	} );

	const EMPTY_IMAGE = { imageId: 0, imageUrl: '', imageAlt: '' };

	/**
	 * Ảnh trên canvas: có ảnh thì hiện <img>, chưa có thì ô placeholder với nút "Chọn ảnh".
	 * Khi block đang chọn và đã có ảnh: nút Đổi / Xóa ảnh nhỏ bên dưới.
	 * onChange nhận patch { imageId, imageUrl, imageAlt }.
	 */
	function ImagePicker( { item, onChange, isSelected, imgClassName, placeholderClassName, label } ) {
		const { MediaUpload, MediaUploadCheck } = wp.blockEditor;
		const url = item && item.imageUrl;

		const picker = ( render ) =>
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					onSelect: ( media ) => onChange( mediaPatch( media ) ),
					allowedTypes: [ 'image' ],
					value: item && item.imageId,
					render,
				} )
			);

		if ( ! url ) {
			return picker( ( { open } ) =>
				el(
					'div',
					{ className: placeholderClassName || 'puppy-image-placeholder' },
					el( Button, { variant: 'secondary', size: 'small', onClick: open }, label || __( 'Chọn ảnh', 'puppy' ) )
				)
			);
		}

		return el(
			Fragment,
			null,
			el( 'img', { className: imgClassName, src: url, alt: item.imageAlt || '' } ),
			isSelected &&
				el(
					'span',
					{ className: 'puppy-image-tools' },
					picker( ( { open } ) => el( Button, { size: 'small', variant: 'secondary', onClick: open }, __( 'Đổi ảnh', 'puppy' ) ) ),
					el(
						Button,
						{ size: 'small', variant: 'secondary', isDestructive: true, onClick: () => onChange( { ...EMPTY_IMAGE } ) },
						__( 'Xóa ảnh', 'puppy' )
					)
				)
		);
	}

	/** Danh sách link { text, url, newTab } sửa ở sidebar (dùng cho notice-bar…). */
	function LinkListPanel( { title, items, onChange, max = 6, initialOpen = false } ) {
		const { PanelBody, Card, CardBody } = wp.components;
		const list = Array.isArray( items ) ? items : [];

		return el(
			PanelBody,
			{ title: `${ title } (${ list.length })`, initialOpen },
			list.map( ( item, index ) =>
				el(
					Card,
					{ key: index, size: 'small', style: { marginBottom: 12 } },
					el(
						CardBody,
						null,
						el( TextControl, {
							label: __( 'Text', 'puppy' ) + ` #${ index + 1 }`,
							value: item.text || '',
							onChange: ( value ) => onChange( updateAt( list, index, { text: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( TextControl, {
							label: __( 'URL', 'puppy' ),
							type: 'url',
							value: item.url || '',
							onChange: ( value ) => onChange( updateAt( list, index, { url: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Mở trong tab mới', 'puppy' ),
							checked: !! item.newTab,
							onChange: ( value ) => onChange( updateAt( list, index, { newTab: value } ) ),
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
								onClick: () => onChange( move( list, index, index - 1 ) ),
							} ),
							el( Button, {
								icon: 'arrow-down-alt2',
								size: 'small',
								label: __( 'Ra sau', 'puppy' ),
								disabled: index === list.length - 1,
								onClick: () => onChange( move( list, index, index + 1 ) ),
							} ),
							el(
								Button,
								{ variant: 'link', isDestructive: true, onClick: () => onChange( removeAt( list, index ) ) },
								__( 'Xóa', 'puppy' )
							)
						)
					)
				)
			),
			list.length < max &&
				el(
					Button,
					{ variant: 'secondary', icon: 'plus', onClick: () => onChange( [ ...list, { text: '', url: '#', newTab: false } ] ) },
					__( 'Thêm link', 'puppy' )
				)
		);
	}

	window.puppyBlockEditor = {
		iconSvg,
		iconOptions,
		mediaPatch,
		EMPTY_IMAGE,
		ImagePicker,
		LinkListPanel,
		RichList,
		RichListPanel,
		updateAt,
		replaceAt,
		removeAt,
		move,
		arrowIcon,
		Choice,
		SectionControls,
		sectionStyle,
		SectionHeader,
		SectionHeaderControls,
		SectionHeaderLinkControls,
		SectionHeaderColorControls,
		PaletteColorControl,
		colorVars,
	};
} )( window.wp );
