/**
 * Block puppy/problem — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor (blocks/shared/editor.js).
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * - Bấm vào một tab trên canvas để chọn vấn đề → sửa nội dung panel bên cạnh.
 * - Thêm / xóa / đổi thứ tự vấn đề ngay dưới tab đang chọn hoặc ở sidebar.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, TextControl, ToggleControl, SelectControl, Button } = wp.components;

	const shared = window.puppyBlockEditor;
	const { updateAt, removeAt, move, Choice, SectionControls, sectionStyle } = shared;

	const MAX_ITEMS = 8;
	const NEW_ITEM = {
		question: '',
		badge: '',
		title: '',
		why: '',
		todo: '',
		linkText: '',
		linkUrl: '#',
		linkNewTab: false,
		imageId: 0,
		imageUrl: '',
		imageAlt: '',
	};

	const pad = ( number ) => String( number ).padStart( 2, '0' );

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const [ activeIndex, setActiveIndex ] = useState( 0 );
		const active = Math.min( activeIndex, Math.max( items.length - 1, 0 ) );
		const item = items[ active ];

		const setItems = ( value ) => setAttributes( { items: value } );
		const setItem = ( patch ) => setItems( updateAt( items, active, patch ) );

		const twoCol = attributes.layout !== 'one';
		const classes = [ 'block-section', 'problem', twoCol ? 'problem--two' : 'problem--one' ];
		if ( twoCol && attributes.tabsPosition === 'right' ) {
			classes.push( 'problem--tabs-right' );
		}

		const blockProps = useBlockProps( { className: classes.join( ' ' ), style: sectionStyle( attributes ) } );
		const PanelTag = attributes.panelHeadingLevel === 4 ? 'h4' : 'h3';

		const addItem = () => {
			setItems( [ ...items, { ...NEW_ITEM } ] );
			setActiveIndex( items.length );
		};
		const removeItem = ( index ) => {
			setItems( removeAt( items, index ) );
			setActiveIndex( Math.max( 0, index - 1 ) );
		};
		const moveItem = ( from, to ) => {
			setItems( move( items, from, to ) );
			setActiveIndex( Math.min( Math.max( to, 0 ), items.length - 1 ) );
		};

		const onSelectImage = ( media ) =>
			setItem( {
				imageId: media.id,
				imageUrl: media.sizes?.large?.url || media.url,
				imageAlt: media.alt || '',
			} );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				key,
				label,
				checked: !! attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const itemTools = ( index ) =>
			el(
				'div',
				{ className: 'problem__tab-tools' },
				el( Button, {
					icon: 'arrow-up-alt2',
					size: 'small',
					label: __( 'Lên', 'puppy' ),
					disabled: index === 0,
					onClick: () => moveItem( index, index - 1 ),
				} ),
				el( Button, {
					icon: 'arrow-down-alt2',
					size: 'small',
					label: __( 'Xuống', 'puppy' ),
					disabled: index === items.length - 1,
					onClick: () => moveItem( index, index + 1 ),
				} ),
				el( Button, {
					icon: 'trash',
					size: 'small',
					isDestructive: true,
					label: __( 'Xóa vấn đề này', 'puppy' ),
					onClick: () => removeItem( index ),
				} )
			);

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
				twoCol &&
					el( Choice, {
						label: __( 'Vị trí tab', 'puppy' ),
						value: attributes.tabsPosition,
						options: [
							{ label: __( 'Bên trái', 'puppy' ), value: 'left' },
							{ label: __( 'Bên phải', 'puppy' ), value: 'right' },
						],
						onChange: ( value ) => setAttributes( { tabsPosition: value } ),
					} ),
				el( SectionControls, { attributes, setAttributes, defaultBg: 'paper-white' } ),
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề trong panel', 'puppy' ),
					help: __( 'H3 khi phía trên là Puppy Section Heading (H2).', 'puppy' ),
					value: String( attributes.panelHeadingLevel ),
					options: [
						{ label: 'H3', value: '3' },
						{ label: 'H4', value: '4' },
					],
					onChange: ( value ) => setAttributes( { panelHeadingLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Nhãn danh sách tab (cho trình đọc màn hình)', 'puppy' ),
					value: attributes.tabsLabel,
					onChange: ( value ) => setAttributes( { tabsLabel: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Hiển thị', 'puppy' ), initialOpen: false },
				toggle( 'showImage', __( 'Ảnh trong panel', 'puppy' ) ),
				toggle( 'showBadge', __( 'Badge', 'puppy' ) ),
				toggle( 'showLink', __( 'Link cuối panel', 'puppy' ) )
			),
			item &&
				el(
					PanelBody,
					{
						title: sprintf(
							/* translators: %s: số thứ tự vấn đề */
							__( 'Vấn đề %s', 'puppy' ),
							pad( active + 1 )
						),
					},
					attributes.showLink &&
						el(
							Fragment,
							null,
							el( TextControl, {
								label: __( 'Link', 'puppy' ),
								type: 'url',
								value: item.linkUrl,
								onChange: ( value ) => setItem( { linkUrl: value } ),
								__next40pxDefaultSize: true,
								__nextHasNoMarginBottom: true,
							} ),
							el( ToggleControl, {
								label: __( 'Mở link trong tab mới', 'puppy' ),
								checked: !! item.linkNewTab,
								onChange: ( value ) => setItem( { linkNewTab: value } ),
								__nextHasNoMarginBottom: true,
							} )
						),
					attributes.showImage &&
						el(
							Fragment,
							null,
							el(
								MediaUploadCheck,
								null,
								el( MediaUpload, {
									onSelect: onSelectImage,
									allowedTypes: [ 'image' ],
									value: item.imageId,
									render: ( { open } ) =>
										el(
											Button,
											{ variant: 'secondary', onClick: open },
											item.imageUrl ? __( 'Đổi ảnh', 'puppy' ) : __( 'Chọn ảnh', 'puppy' )
										),
								} )
							),
							item.imageUrl &&
								el(
									Button,
									{
										variant: 'link',
										isDestructive: true,
										style: { marginLeft: 12 },
										onClick: () => setItem( { imageId: 0, imageUrl: '', imageAlt: '' } ),
									},
									__( 'Xóa ảnh', 'puppy' )
								),
							el( TextControl, {
								label: __( 'Alt text (để trống = dùng alt trong Media Library)', 'puppy' ),
								value: item.imageAlt,
								onChange: ( value ) => setItem( { imageAlt: value } ),
								__next40pxDefaultSize: true,
								__nextHasNoMarginBottom: true,
							} )
						),
					el(
						'div',
						{ style: { display: 'flex', gap: 8, marginTop: 16 } },
						el( Button, {
							icon: 'arrow-up-alt2',
							label: __( 'Lên', 'puppy' ),
							disabled: active === 0,
							onClick: () => moveItem( active, active - 1 ),
						} ),
						el( Button, {
							icon: 'arrow-down-alt2',
							label: __( 'Xuống', 'puppy' ),
							disabled: active === items.length - 1,
							onClick: () => moveItem( active, active + 1 ),
						} ),
						el(
							Button,
							{ variant: 'link', isDestructive: true, onClick: () => removeItem( active ) },
							__( 'Xóa vấn đề này', 'puppy' )
						)
					)
				),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					{ title: __( 'Thêm', 'puppy' ), initialOpen: false },
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm vấn đề', 'puppy' ) )
				)
		);

		/* ---------- Canvas ---------- */

		const tabs = el(
			'div',
			{ className: 'problem__tabs' },
			items.map( ( entry, index ) =>
				el(
					Fragment,
					{ key: index },
					el(
						'div',
						{
							className: 'problem__tab',
							'aria-selected': index === active ? 'true' : 'false',
							onClick: () => setActiveIndex( index ),
						},
						el( 'span', { className: 'problem__tab-num' }, pad( index + 1 ) ),
						el( RichText, {
							tagName: 'span',
							className: 'problem__tab-text',
							value: entry.question,
							onChange: ( value ) => setItems( updateAt( items, index, { question: value } ) ),
							placeholder: __( 'Câu hỏi / vấn đề…', 'puppy' ),
							allowedFormats: [ 'core/italic' ],
						} ),
						shared.arrowIcon( 'problem__tab-icon' )
					),
					isSelected && index === active && itemTools( index )
				)
			),
			isSelected &&
				items.length < MAX_ITEMS &&
				el(
					'div',
					{ className: 'problem__add' },
					el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addItem }, __( 'Thêm vấn đề', 'puppy' ) )
				)
		);

		const hasImage = attributes.showImage && item && item.imageUrl;

		const panel =
			item &&
			el(
				'div',
				{ className: 'problem__panels' },
				el(
					'div',
					{ className: 'problem__panel' + ( hasImage ? ' problem__panel--has-image' : '' ) },
					attributes.showImage &&
						el(
							'div',
							{ className: 'problem__media' },
							hasImage
								? el( 'img', { className: 'problem__image', src: item.imageUrl, alt: item.imageAlt } )
								: el(
										MediaUploadCheck,
										null,
										el( MediaUpload, {
											onSelect: onSelectImage,
											allowedTypes: [ 'image' ],
											render: ( { open } ) =>
												el(
													'div',
													{ className: 'problem__placeholder' },
													el( Button, { variant: 'secondary', onClick: open }, __( 'Chọn ảnh', 'puppy' ) )
												),
										} )
								  )
						),
					el(
						'div',
						{ className: 'problem__body' },
						attributes.showBadge &&
							el( RichText, {
								tagName: 'span',
								className: 'badge badge-highlight',
								value: item.badge,
								onChange: ( value ) => setItem( { badge: value } ),
								placeholder: __( 'Badge…', 'puppy' ),
								allowedFormats: [],
							} ),
						el( RichText, {
							tagName: PanelTag,
							className: 'problem__title',
							value: item.title,
							onChange: ( value ) => setItem( { title: value } ),
							placeholder: __( 'Tiêu đề giải thích…', 'puppy' ),
							allowedFormats: [ 'core/italic' ],
						} ),
						el(
							'div',
							{ className: 'problem__section' },
							el( RichText, {
								tagName: 'p',
								className: 'problem__label',
								value: attributes.whyLabel,
								onChange: ( value ) => setAttributes( { whyLabel: value } ),
								placeholder: __( 'Nhãn (dùng chung mọi vấn đề)…', 'puppy' ),
								allowedFormats: [],
							} ),
							el( RichText, {
								tagName: 'p',
								className: 'problem__text',
								value: item.why,
								onChange: ( value ) => setItem( { why: value } ),
								placeholder: __( 'Nguyên nhân…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} )
						),
						el(
							'div',
							{ className: 'problem__section' },
							el( RichText, {
								tagName: 'p',
								className: 'problem__label',
								value: attributes.todoLabel,
								onChange: ( value ) => setAttributes( { todoLabel: value } ),
								placeholder: __( 'Nhãn (dùng chung mọi vấn đề)…', 'puppy' ),
								allowedFormats: [],
							} ),
							el( RichText, {
								tagName: 'p',
								className: 'problem__text',
								value: item.todo,
								onChange: ( value ) => setItem( { todo: value } ),
								placeholder: __( 'Cách xử lý…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} )
						),
						attributes.showLink &&
							el(
								'span',
								{ className: 'link-cta problem__link' },
								el( RichText, {
									tagName: 'span',
									value: item.linkText,
									onChange: ( value ) => setItem( { linkText: value } ),
									placeholder: __( 'Text link…', 'puppy' ),
									allowedFormats: [],
									withoutInteractiveFormatting: true,
								} ),
								shared.arrowIcon( 'link-cta__icon' )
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
					el( 'div', { className: 'problem__grid' }, tabs, panel )
				)
			)
		);
	}

	registerBlockType( 'puppy/problem', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
