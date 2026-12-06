/**
 * Block puppy/hero-banner — editor.
 *
 * Viết bằng JS thuần + global `wp` (không cần build). Frontend render bằng render.php;
 * markup preview ở đây phải khớp với render.php.
 *
 * - Text (eyebrow, tiêu đề, mô tả, text button, từng mục cam kết, chú thích) sửa trực tiếp trên canvas.
 * - Thêm / xóa button và mục cam kết ngay trên canvas (khi block đang được chọn) hoặc ở sidebar.
 * - Ẩn / hiện từng phần, bố cục 1–2 cột, padding, màu nền ở sidebar.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText, MediaUpload, MediaUploadCheck } =
		wp.blockEditor;
	const {
		PanelBody,
		TextControl,
		ToggleControl,
		SelectControl,
		Button,
		Flex,
		FlexItem,
		Card,
		CardBody,
	} = wp.components;

	const MAX_BUTTONS = 3;
	const NEW_BUTTON = { text: 'Button', url: '#', variant: 'secondary', newTab: false, arrow: false };

	const shared = window.puppyBlockEditor;
	const { updateAt, replaceAt, removeAt, move, Choice } = shared;
	const arrowIcon = shared.arrowIcon();

	function ButtonsPanel( { buttons, setButtons } ) {
		return el(
			PanelBody,
			{ title: __( 'Buttons', 'puppy' ), initialOpen: false },
			buttons.map( ( button, index ) =>
				el(
					Card,
					{ key: index, size: 'small', style: { marginBottom: 12 } },
					el(
						CardBody,
						null,
						el( TextControl, {
							label: __( 'Text', 'puppy' ) + ` #${ index + 1 }`,
							value: button.text,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { text: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( TextControl, {
							label: __( 'Link', 'puppy' ),
							type: 'url',
							value: button.url,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { url: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( SelectControl, {
							label: __( 'Loại', 'puppy' ),
							value: button.variant,
							options: [
								{ label: __( 'Primary (nền xanh)', 'puppy' ), value: 'primary' },
								{ label: __( 'Secondary (viền)', 'puppy' ), value: 'secondary' },
							],
							onChange: ( value ) => setButtons( updateAt( buttons, index, { variant: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Mở link trong tab mới', 'puppy' ),
							checked: !! button.newTab,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { newTab: value } ) ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Hiện mũi tên', 'puppy' ),
							checked: !! button.arrow,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { arrow: value } ) ),
							__nextHasNoMarginBottom: true,
						} ),
						el(
							Flex,
							{ justify: 'flex-start', gap: 1 },
							el( Button, {
								icon: 'arrow-up-alt2',
								label: __( 'Lên', 'puppy' ),
								size: 'small',
								disabled: index === 0,
								onClick: () => setButtons( move( buttons, index, index - 1 ) ),
							} ),
							el( Button, {
								icon: 'arrow-down-alt2',
								label: __( 'Xuống', 'puppy' ),
								size: 'small',
								disabled: index === buttons.length - 1,
								onClick: () => setButtons( move( buttons, index, index + 1 ) ),
							} ),
							el( FlexItem, { style: { marginLeft: 'auto' } } ),
							el(
								Button,
								{
									variant: 'link',
									isDestructive: true,
									onClick: () => setButtons( removeAt( buttons, index ) ),
								},
								__( 'Xóa', 'puppy' )
							)
						)
					)
				)
			),
			buttons.length < MAX_BUTTONS &&
				el(
					Button,
					{ variant: 'secondary', icon: 'plus', onClick: () => setButtons( [ ...buttons, { ...NEW_BUTTON } ] ) },
					__( 'Thêm button', 'puppy' )
				)
		);
	}

	function Edit( { attributes, setAttributes, isSelected } ) {
		const HeadingTag = attributes.headingLevel === 2 ? 'h2' : 'h1';
		const buttons = Array.isArray( attributes.buttons ) ? attributes.buttons : [];
		const trustItems = Array.isArray( attributes.trustItems ) ? attributes.trustItems : [];
		const setButtons = ( value ) => setAttributes( { buttons: value } );
		const setTrustItems = ( value ) => setAttributes( { trustItems: value } );

		const twoCol = attributes.layout !== 'one' && attributes.showImage;
		const classes = [ 'block-section', 'hero-banner', twoCol ? 'hero-banner--two' : 'hero-banner--one' ];
		if ( twoCol && attributes.mediaPosition === 'left' ) {
			classes.push( 'hero-banner--media-left' );
		}
		if ( attributes.layout === 'one' && attributes.contentAlign === 'center' ) {
			classes.push( 'hero-banner--center' );
		}

		const blockProps = useBlockProps( {
			className: classes.join( ' ' ),
			style: {
				...shared.sectionStyle( attributes ),
			},
		} );

		const onSelectImage = ( media ) =>
			setAttributes( {
				imageId: media.id,
				imageUrl: media.sizes?.large?.url || media.url,
				imageAlt: media.alt || '',
			} );
		const removeImage = () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				key,
				label,
				checked: !! attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		/* ---------- Sidebar ---------- */

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Bố cục', 'puppy' ) },
				el( Choice, {
					label: __( 'Số cột', 'puppy' ),
					value: attributes.layout,
					options: [
						{ label: __( '2 cột', 'puppy' ), value: 'two' },
						{ label: __( '1 cột', 'puppy' ), value: 'one' },
					],
					onChange: ( value ) => setAttributes( { layout: value } ),
				} ),
				attributes.layout === 'two'
					? el( Choice, {
							label: __( 'Vị trí ảnh', 'puppy' ),
							value: attributes.mediaPosition,
							options: [
								{ label: __( 'Bên phải', 'puppy' ), value: 'right' },
								{ label: __( 'Bên trái', 'puppy' ), value: 'left' },
							],
							onChange: ( value ) => setAttributes( { mediaPosition: value } ),
					  } )
					: el( Choice, {
							label: __( 'Căn nội dung', 'puppy' ),
							value: attributes.contentAlign,
							options: [
								{ label: __( 'Trái', 'puppy' ), value: 'left' },
								{ label: __( 'Giữa', 'puppy' ), value: 'center' },
							],
							onChange: ( value ) => setAttributes( { contentAlign: value } ),
					  } ),
				el( shared.SectionControls, { attributes, setAttributes, defaultBg: 'paper-stone' } ),
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề', 'puppy' ),
					help: __( 'Mỗi trang chỉ nên có một H1. Dùng H2 nếu hero không phải phần đầu trang.', 'puppy' ),
					value: String( attributes.headingLevel ),
					options: [
						{ label: 'H1', value: '1' },
						{ label: 'H2', value: '2' },
					],
					onChange: ( value ) => setAttributes( { headingLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Hiển thị', 'puppy' ), initialOpen: false },
				toggle( 'showEyebrow', __( 'Eyebrow', 'puppy' ) ),
				toggle( 'showHeading', __( 'Tiêu đề', 'puppy' ) ),
				toggle( 'showDescription', __( 'Mô tả', 'puppy' ) ),
				toggle( 'showButtons', __( 'Buttons', 'puppy' ) ),
				toggle( 'showTrust', __( 'Dòng cam kết', 'puppy' ) ),
				toggle( 'showImage', __( 'Ảnh', 'puppy' ) ),
				attributes.showImage && toggle( 'showCaption', __( 'Chú thích ảnh', 'puppy' ) )
			),
			attributes.showButtons && el( ButtonsPanel, { buttons, setButtons } ),
			attributes.showImage &&
				el(
					PanelBody,
					{ title: __( 'Ảnh', 'puppy' ), initialOpen: false },
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							onSelect: onSelectImage,
							allowedTypes: [ 'image' ],
							value: attributes.imageId,
							render: ( { open } ) =>
								el(
									Button,
									{ variant: 'secondary', onClick: open },
									attributes.imageUrl ? __( 'Đổi ảnh', 'puppy' ) : __( 'Chọn ảnh', 'puppy' )
								),
						} )
					),
					attributes.imageUrl &&
						el(
							Button,
							{ variant: 'link', isDestructive: true, onClick: removeImage, style: { marginLeft: 12 } },
							__( 'Xóa ảnh', 'puppy' )
						),
					el( TextControl, {
						label: __( 'Alt text (để trống = dùng alt trong Media Library)', 'puppy' ),
						value: attributes.imageAlt,
						onChange: ( value ) => setAttributes( { imageAlt: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} )
				)
		);

		/* ---------- Canvas ---------- */

		const editorTool = ( props, label ) =>
			isSelected &&
			el(
				Button,
				{
					className: 'hero-banner__tool',
					size: 'small',
					variant: 'secondary',
					...props,
				},
				label
			);

		const actions =
			attributes.showButtons &&
			el(
				'div',
				{ className: 'hero-banner__actions' },
				buttons.map( ( button, index ) =>
					el(
						'span',
						{
							key: index,
							className: [
								'btn btn-md',
								button.variant === 'secondary' ? 'btn-secondary btn-filled' : 'btn-primary',
							].join( ' ' ),
						},
						el( RichText, {
							tagName: 'span',
							value: button.text,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { text: value } ) ),
							placeholder: __( 'Text button', 'puppy' ),
							allowedFormats: [],
							withoutInteractiveFormatting: true,
						} ),
						button.arrow && arrowIcon
					)
				),
				buttons.length < MAX_BUTTONS &&
					editorTool(
						{ icon: 'plus', onClick: () => setButtons( [ ...buttons, { ...NEW_BUTTON } ] ) },
						__( 'Thêm button', 'puppy' )
					)
			);

		const trust =
			attributes.showTrust &&
			el(
				'ul',
				{ className: 'hero-banner__trust' },
				trustItems.map( ( item, index ) =>
					el(
						'li',
						{ key: index },
						el( RichText, {
							tagName: 'span',
							value: item,
							onChange: ( value ) => setTrustItems( replaceAt( trustItems, index, value ) ),
							placeholder: __( 'Nội dung…', 'puppy' ),
							allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						} ),
						isSelected &&
							el( Button, {
								className: 'hero-banner__tool hero-banner__tool--icon',
								icon: 'no-alt',
								size: 'small',
								label: __( 'Xóa mục này', 'puppy' ),
								onClick: () => setTrustItems( removeAt( trustItems, index ) ),
							} )
					)
				),
				isSelected &&
					el(
						'li',
						{ className: 'hero-banner__trust-add' },
						editorTool(
							{ icon: 'plus', onClick: () => setTrustItems( [ ...trustItems, '' ] ) },
							__( 'Thêm mục', 'puppy' )
						)
					)
			);

		const content = el(
			'div',
			{ className: 'hero-banner__content' },
			attributes.showEyebrow &&
				el( RichText, {
					tagName: 'p',
					className: 'hero-banner__eyebrow',
					value: attributes.eyebrow,
					onChange: ( value ) => setAttributes( { eyebrow: value } ),
					placeholder: __( 'Eyebrow…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} ),
			attributes.showHeading &&
				el( RichText, {
					tagName: HeadingTag,
					className: 'hero-banner__title',
					value: attributes.heading,
					onChange: ( value ) => setAttributes( { heading: value } ),
					placeholder: __( 'Tiêu đề…', 'puppy' ),
					allowedFormats: [ 'core/italic' ],
				} ),
			attributes.showDescription &&
				el( RichText, {
					tagName: 'p',
					className: 'hero-banner__desc',
					value: attributes.description,
					onChange: ( value ) => setAttributes( { description: value } ),
					placeholder: __( 'Mô tả…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
				} ),
			actions,
			trust
		);

		const media =
			attributes.showImage &&
			el(
				'figure',
				{ className: 'hero-banner__media' },
				attributes.imageUrl
					? el( 'img', {
							className: 'hero-banner__image',
							src: attributes.imageUrl,
							alt: attributes.imageAlt,
					  } )
					: el(
							MediaUploadCheck,
							null,
							el( MediaUpload, {
								onSelect: onSelectImage,
								allowedTypes: [ 'image' ],
								render: ( { open } ) =>
									el(
										'div',
										{ className: 'hero-banner__placeholder' },
										el( Button, { variant: 'secondary', onClick: open }, __( 'Chọn ảnh', 'puppy' ) )
									),
							} )
					  ),
				attributes.showCaption &&
					el( RichText, {
						tagName: 'figcaption',
						className: 'hero-banner__caption',
						value: attributes.caption,
						onChange: ( value ) => setAttributes( { caption: value } ),
						placeholder: __( 'Chú thích ảnh…', 'puppy' ),
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					} )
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
					el( 'div', { className: 'hero-banner__grid' }, content, media )
				)
			)
		);
	}

	registerBlockType( 'puppy/hero-banner', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
