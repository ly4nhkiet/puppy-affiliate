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
	const { updateAt, replaceAt, removeAt, move, Choice, ImagePicker, RichListPanel } = shared;

	// Icon ↗ (link ra trang ngoài) — khớp $puppy_ext_icon trong render.php.
	const extIcon = () =>
		el(
			'svg',
			{
				className: 'link-cta__icon',
				width: 14,
				height: 14,
				viewBox: '0 0 16 16',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.6,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': true,
			},
			el( 'path', { d: 'M5 11 11 5M6 5h5v5' } )
		);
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
						el( ToggleControl, {
							label: __( 'Link affiliate (rel="sponsored")', 'puppy' ),
							checked: !! button.sponsored,
							onChange: ( value ) => setButtons( updateAt( buttons, index, { sponsored: value } ) ),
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

		const card = attributes.mediaStyle === 'card';
		const snapshotRows = Array.isArray( attributes.snapshotRows ) ? attributes.snapshotRows : [];
		const setRows = ( value ) => setAttributes( { snapshotRows: value } );
		const twoCol = attributes.layout !== 'one' && attributes.showImage;
		const classes = [ 'block-section', 'hero-banner', twoCol ? 'hero-banner--two' : 'hero-banner--one' ];
		if ( card ) {
			classes.push( 'hero-banner--card' );
		}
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
				el( shared.SectionControls, { attributes, setAttributes } ),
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
				toggle( 'showBadge', __( 'Badge (trên eyebrow)', 'puppy' ) ),
				toggle( 'showMeta', __( 'Dòng meta cạnh badge (“Updated …”)', 'puppy' ) ),
				toggle( 'showEyebrow', __( 'Eyebrow', 'puppy' ) ),
				toggle( 'showHeading', __( 'Tiêu đề', 'puppy' ) ),
				toggle( 'showDescription', __( 'Mô tả', 'puppy' ) ),
				toggle( 'showButtons', __( 'Buttons', 'puppy' ) ),
				toggle( 'showAuthor', __( 'Dòng tác giả (ảnh + “Evaluated by…”)', 'puppy' ) ),
				toggle( 'showTrust', __( 'Dòng cam kết', 'puppy' ) ),
				toggle( 'showNote', __( 'Ghi chú nhỏ (Transparency / Disclosure)', 'puppy' ) ),
				attributes.showNote &&
					! attributes.showAuthor &&
					! attributes.showTrust &&
					toggle( 'noteDivider', __( 'Đường kẻ phía trên ghi chú', 'puppy' ) ),
				toggle( 'showImage', card ? __( 'Cột card (ảnh + snapshot)', 'puppy' ) : __( 'Ảnh', 'puppy' ) ),
				attributes.showImage && ! card && toggle( 'showCaption', __( 'Chú thích ảnh', 'puppy' ) )
			),
			( attributes.showBadge || attributes.showMeta ) &&
				el(
					PanelBody,
					{ title: __( 'Badge & meta', 'puppy' ), initialOpen: false },
					attributes.showBadge &&
						el( SelectControl, {
							label: __( 'Màu badge', 'puppy' ),
							value: attributes.badgeVariant || 'green',
							options: [
								{ label: __( 'Xanh', 'puppy' ), value: 'green' },
								{ label: __( 'Amber', 'puppy' ), value: 'amber' },
								{ label: __( 'Viền (trung tính)', 'puppy' ), value: 'neutral' },
							],
							onChange: ( value ) => setAttributes( { badgeVariant: value } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
					attributes.showMeta &&
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Trong dòng meta, {updated} được thay bằng tháng / năm sửa trang gần nhất (vd. “Dec 2026”).', 'puppy' )
						)
				),
			attributes.showAuthor &&
				el(
					PanelBody,
					{ title: __( 'Ảnh tác giả', 'puppy' ), initialOpen: false },
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							onSelect: ( media ) =>
								setAttributes( {
									authorImageId: media.id,
									authorImageUrl: media.sizes?.thumbnail?.url || media.url,
									authorImageAlt: media.alt || '',
								} ),
							allowedTypes: [ 'image' ],
							value: attributes.authorImageId,
							render: ( { open } ) =>
								el(
									Button,
									{ variant: 'secondary', onClick: open },
									attributes.authorImageUrl ? __( 'Đổi ảnh', 'puppy' ) : __( 'Chọn ảnh', 'puppy' )
								),
						} )
					),
					attributes.authorImageUrl &&
						el(
							Button,
							{
								variant: 'link',
								isDestructive: true,
								style: { marginLeft: 12 },
								onClick: () => setAttributes( { authorImageId: 0, authorImageUrl: '', authorImageAlt: '' } ),
							},
							__( 'Xóa ảnh', 'puppy' )
						)
				),
			attributes.showButtons && el( ButtonsPanel, { buttons, setButtons } ),
			el(
				PanelBody,
				{ title: __( 'Kiểu cột media', 'puppy' ), initialOpen: false },
				el( Choice, {
					label: __( 'Kiểu', 'puppy' ),
					value: card ? 'card' : 'image',
					options: [
						{ label: __( 'Ảnh + chú thích', 'puppy' ), value: 'image' },
						{ label: __( 'Card + snapshot', 'puppy' ), value: 'card' },
					],
					onChange: ( value ) => setAttributes( { mediaStyle: value } ),
				} ),
				card &&
					el( TextControl, {
						label: __( 'Link nổi trên ảnh (URL)', 'puppy' ),
						help: __( 'Để trống = không hiện link trên ảnh.', 'puppy' ),
						type: 'url',
						value: attributes.mediaLinkUrl || '',
						onChange: ( value ) => setAttributes( { mediaLinkUrl: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				card && toggle( 'mediaLinkNewTab', __( 'Link trên ảnh: mở tab mới', 'puppy' ) ),
				card && toggle( 'mediaLinkSponsored', __( 'Link trên ảnh: affiliate (sponsored)', 'puppy' ) ),
				card &&
					el( TextControl, {
						label: __( 'Link CTA dưới bảng (URL)', 'puppy' ),
						help: __( 'Để trống = không hiện link.', 'puppy' ),
						type: 'url',
						value: attributes.snapshotLinkUrl || '',
						onChange: ( value ) => setAttributes( { snapshotLinkUrl: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				card && toggle( 'snapshotLinkNewTab', __( 'Link CTA: mở tab mới', 'puppy' ) ),
				card && toggle( 'snapshotLinkSponsored', __( 'Link CTA: affiliate (sponsored)', 'puppy' ) )
			),
			card &&
				el( RichListPanel, {
					title: __( 'Dòng snapshot', 'puppy' ),
					items: snapshotRows,
					onChange: setRows,
					initialOpen: false,
					max: 10,
					getLabel: ( row ) => `${ row.label || '' } — ${ row.value || '' }`,
					newItem: { label: '', value: '' },
					addLabel: __( 'Thêm dòng', 'puppy' ),
				} ),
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

		const top =
			( attributes.showBadge || attributes.showMeta ) &&
			el(
				'div',
				{ className: 'hero-banner__top' },
				attributes.showBadge &&
					el(
						'span',
						{
							className:
								'badge' +
								( { amber: ' badge-highlight', neutral: ' badge-neutral' }[ attributes.badgeVariant ] || '' ),
						},
						el( RichText, {
							tagName: 'span',
							value: attributes.badge,
							onChange: ( value ) => setAttributes( { badge: value } ),
							placeholder: __( 'Badge…', 'puppy' ),
							allowedFormats: [],
						} )
					),
				attributes.showMeta &&
					el( RichText, {
						tagName: 'span',
						className: 'hero-banner__meta',
						value: attributes.meta,
						onChange: ( value ) => setAttributes( { meta: value } ),
						placeholder: __( 'Updated {updated}', 'puppy' ),
						allowedFormats: [],
					} )
			);

		const hasFoot = attributes.showAuthor || attributes.showNote;
		const foot =
			hasFoot &&
			el(
				'div',
				{
					className:
						'hero-banner__foot' +
						( ! attributes.showAuthor && ! attributes.showTrust && ! attributes.noteDivider ? ' hero-banner__foot--plain' : '' ),
				},
				( attributes.showAuthor || attributes.showTrust ) &&
					el(
						'div',
						{ className: 'hero-banner__byline' },
						attributes.showAuthor &&
							attributes.authorImageUrl &&
							el( 'img', { className: 'hero-banner__avatar', src: attributes.authorImageUrl, alt: attributes.authorImageAlt } ),
						attributes.showAuthor &&
							el( RichText, {
								tagName: 'p',
								className: 'hero-banner__author',
								value: attributes.authorText,
								onChange: ( value ) => setAttributes( { authorText: value } ),
								placeholder: __( 'Evaluated by…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} ),
						trust
					),
				attributes.showNote &&
					el( RichText, {
						tagName: 'p',
						className: 'hero-banner__note',
						value: attributes.note,
						onChange: ( value ) => setAttributes( { note: value } ),
						placeholder: __( 'Ghi chú nhỏ…', 'puppy' ),
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
					} )
			);

		const content = el(
			'div',
			{ className: 'hero-banner__content' },
			top,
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
			hasFoot ? foot : trust
		);

		const cardMedia =
			attributes.showImage &&
			card &&
			el(
				'div',
				{ className: 'hero-banner__media hero-banner__card' },
				el(
					'div',
					{ className: 'hero-banner__card-media' },
					el( ImagePicker, {
						item: attributes,
						isSelected,
						imgClassName: 'hero-banner__image',
						placeholderClassName: 'hero-banner__placeholder',
						onChange: ( patch ) => setAttributes( patch ),
					} ),
					attributes.imageUrl &&
						el(
							'span',
							{ className: 'hero-banner__media-link' },
							el( 'svg', { className: 'hero-banner__play', width: 10, height: 10, viewBox: '0 0 10 10', 'aria-hidden': true }, el( 'path', { d: 'M2 1.2v7.6L8.5 5z', fill: 'currentColor' } ) ),
							el( RichText, {
								tagName: 'span',
								value: attributes.mediaLinkText,
								onChange: ( value ) => setAttributes( { mediaLinkText: value } ),
								placeholder: __( 'Text link trên ảnh…', 'puppy' ),
								allowedFormats: [],
							} ),
							extIcon()
						)
				),
				el(
					'div',
					{ className: 'hero-banner__snapshot' },
					el(
						'div',
						{ className: 'hero-banner__snapshot-head' },
						el(
							'div',
							null,
							el( RichText, {
								tagName: 'p',
								className: 'hero-banner__snapshot-title',
								value: attributes.snapshotTitle,
								onChange: ( value ) => setAttributes( { snapshotTitle: value } ),
								placeholder: __( 'Tiêu đề bảng…', 'puppy' ),
								allowedFormats: [],
							} ),
							el( RichText, {
								tagName: 'p',
								className: 'hero-banner__snapshot-subtitle',
								value: attributes.snapshotSubtitle,
								onChange: ( value ) => setAttributes( { snapshotSubtitle: value } ),
								placeholder: __( 'Dòng phụ…', 'puppy' ),
								allowedFormats: [],
							} )
						),
						el( RichText, {
							tagName: 'span',
							className: 'hero-banner__snapshot-label',
							value: attributes.snapshotLabel,
							onChange: ( value ) => setAttributes( { snapshotLabel: value } ),
							placeholder: __( 'Nhãn phải…', 'puppy' ),
							allowedFormats: [],
						} )
					),
					el(
						'dl',
						{ className: 'hero-banner__specs' },
						snapshotRows.map( ( row, index ) =>
							el(
								'div',
								{ key: index, className: 'hero-banner__spec' },
								el( RichText, {
									tagName: 'dt',
									value: row.label,
									onChange: ( value ) => setRows( updateAt( snapshotRows, index, { label: value } ) ),
									placeholder: __( 'Nhãn…', 'puppy' ),
									allowedFormats: [],
								} ),
								el( RichText, {
									tagName: 'dd',
									value: row.value,
									onChange: ( value ) => setRows( updateAt( snapshotRows, index, { value: value } ) ),
									placeholder: __( 'Giá trị…', 'puppy' ),
									allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
								} )
							)
						)
					),
					isSelected &&
						editorTool(
							{ icon: 'plus', onClick: () => setRows( [ ...snapshotRows, { label: '', value: '' } ] ) },
							__( 'Thêm dòng', 'puppy' )
						),
					el(
						'div',
						{ className: 'hero-banner__snapshot-foot' },
						el(
							'span',
							{ className: 'link-cta' },
							el( RichText, {
								tagName: 'span',
								value: attributes.snapshotLinkText,
								onChange: ( value ) => setAttributes( { snapshotLinkText: value } ),
								placeholder: __( 'Text link CTA…', 'puppy' ),
								allowedFormats: [],
							} ),
							extIcon()
						),
						el( RichText, {
							tagName: 'span',
							className: 'hero-banner__snapshot-note',
							value: attributes.snapshotNote,
							onChange: ( value ) => setAttributes( { snapshotNote: value } ),
							placeholder: __( 'Ghi chú…', 'puppy' ),
							allowedFormats: [],
						} )
					)
				)
			);

		const media =
			attributes.showImage &&
			! card &&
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
					el( 'div', { className: 'hero-banner__grid' }, content, card ? cardMedia : media )
				)
			)
		);
	}

	registerBlockType( 'puppy/hero-banner', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
