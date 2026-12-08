/**
 * Block puppy/promo-card — editor (dùng được trong Appearance → Widgets và trong bài / trang).
 *
 * JS thuần + global `wp` (không cần build). Frontend render bằng render.php; preview phải khớp class.
 * - 3 kiểu: Card (cột phải), Ngang có ảnh (Editor’s Course Match), Banner (nền xanh nhạt vạch trái).
 * - Canvas: sửa trực tiếp badge, nhãn phải, tiêu đề, mô tả, danh sách ✓, text button, ghi chú.
 * - Danh sách ✓: thêm / xóa / đổi thứ tự trên canvas (khi chọn block) và ở panel sidebar "Danh sách ✓".
 * - Sidebar: kiểu, ẩn / hiện từng phần, ảnh, màu badge, thẻ tiêu đề, link + loại của 2 button, tab mới, rel="sponsored".
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, SelectControl, Button } = wp.components;

	const { RichList, RichListPanel } = window.puppyBlockEditor;

	const BADGE_CLASS = { amber: 'badge badge-highlight', green: 'badge', neutral: 'badge badge-neutral' };
	const BUTTON_CLASS = { primary: 'btn-primary', secondary: 'btn-secondary', white: 'btn-secondary btn-filled' };
	const LEVELS = [ 'h2', 'h3', 'h4', 'p' ];
	const LAYOUTS = [ 'card', 'media', 'banner' ];

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const layout = LAYOUTS.includes( a.layout ) ? a.layout : 'card';
		const blockProps = useBlockProps( { className: `promo-card promo-card--${ layout }` } );
		const level = LEVELS.includes( a.headingLevel ) ? a.headingLevel : 'h3';
		const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
		const toggle = ( key, label ) =>
			el( ToggleControl, { label, checked: !! a[ key ], onChange: set( key ), __nextHasNoMarginBottom: true } );
		const select = ( key, label, options, help ) =>
			el( SelectControl, {
				label,
				help,
				value: a[ key ],
				options,
				onChange: set( key ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
		const variantOptions = [
			{ label: __( 'Primary — nền xanh', 'puppy' ), value: 'primary' },
			{ label: __( 'Secondary — viền, nền trong suốt', 'puppy' ), value: 'secondary' },
			{ label: __( 'Trắng — viền, nền trắng', 'puppy' ), value: 'white' },
		];
		const buttonPanel = ( prefix, title, showKey ) =>
			el(
				PanelBody,
				{ title, initialOpen: false },
				toggle( showKey, __( 'Hiện button', 'puppy' ) ),
				el( TextControl, {
					label: __( 'Link (URL)', 'puppy' ),
					type: 'url',
					value: a[ prefix + 'Url' ] || '',
					onChange: set( prefix + 'Url' ),
					help: ! String( a[ prefix + 'Url' ] || '' ).trim() ? __( 'Chưa có link — button sẽ không hiện trên trang.', 'puppy' ) : undefined,
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				select( prefix + 'Variant', __( 'Loại', 'puppy' ), variantOptions ),
				toggle( prefix + 'NewTab', __( 'Mở link trong tab mới', 'puppy' ) ),
				toggle( prefix + 'Sponsored', __( 'Link affiliate (rel="sponsored")', 'puppy' ) )
			);

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Kiểu', 'puppy' ) },
				select( 'layout', __( 'Kiểu card', 'puppy' ), [
					{ label: __( 'Card — cột phải bài viết (button full width)', 'puppy' ), value: 'card' },
					{ label: __( 'Ngang có ảnh — giới thiệu khóa học', 'puppy' ), value: 'media' },
					{ label: __( 'Banner — nền xanh nhạt, vạch trái', 'puppy' ), value: 'banner' },
				] ),
				select( 'badgeVariant', __( 'Màu badge', 'puppy' ), [
					{ label: __( 'Amber (highlight)', 'puppy' ), value: 'amber' },
					{ label: __( 'Xanh', 'puppy' ), value: 'green' },
					{ label: __( 'Viền trung tính', 'puppy' ), value: 'neutral' },
				] ),
				select(
					'headingLevel',
					__( 'Thẻ tiêu đề', 'puppy' ),
					LEVELS.map( ( value ) => ( { label: value.toUpperCase(), value } ) ),
					__( 'Chỉ đổi ngữ nghĩa HTML, cỡ chữ giữ nguyên.', 'puppy' )
				)
			),
			el(
				PanelBody,
				{ title: __( 'Hiển thị', 'puppy' ) },
				toggle( 'showBadge', __( 'Badge', 'puppy' ) ),
				toggle( 'showEyebrow', __( 'Nhãn nhỏ bên phải badge', 'puppy' ) ),
				toggle( 'showImage', __( 'Ảnh', 'puppy' ) ),
				toggle( 'showHeading', __( 'Tiêu đề', 'puppy' ) ),
				toggle( 'showText', __( 'Mô tả', 'puppy' ) ),
				toggle( 'showFeatures', __( 'Danh sách ✓', 'puppy' ) ),
				toggle( 'showNote', __( 'Ghi chú nhỏ dưới button', 'puppy' ) )
			),
			a.showImage &&
				el(
					PanelBody,
					{ title: __( 'Ảnh', 'puppy' ) },
					el(
						MediaUploadCheck,
						null,
						el( MediaUpload, {
							onSelect: ( media ) => setAttributes( { imageId: media.id, imageUrl: media.url, imageAlt: media.alt || '' } ),
							allowedTypes: [ 'image' ],
							value: a.imageId,
							render: ( { open } ) =>
								el(
									Button,
									{ variant: 'secondary', onClick: open },
									a.imageId ? __( 'Đổi ảnh', 'puppy' ) : __( 'Chọn ảnh', 'puppy' )
								),
						} )
					),
					!! a.imageId &&
						el(
							Button,
							{ variant: 'link', isDestructive: true, onClick: () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } ) },
							__( 'Bỏ ảnh', 'puppy' )
						),
					el( 'p', { className: 'components-base-control__help' }, __( 'Alt text lấy từ Media Library.', 'puppy' ) )
				),
			a.showFeatures &&
				el( RichListPanel, { title: __( 'Danh sách ✓', 'puppy' ), items: a.features, onChange: set( 'features' ) } ),
			buttonPanel( 'button', __( 'Button chính', 'puppy' ), 'showButton' ),
			buttonPanel( 'secondary', __( 'Button phụ', 'puppy' ), 'showSecondary' )
		);

		const text = ( key, tagName, className, placeholder, formats ) =>
			el( RichText, {
				tagName,
				className,
				value: a[ key ],
				onChange: set( key ),
				placeholder,
				allowedFormats: formats || [],
			} );

		const button = ( prefix ) =>
			el(
				'span',
				{
					key: prefix,
					className: [ 'btn', BUTTON_CLASS[ a[ prefix + 'Variant' ] ] || BUTTON_CLASS.primary, 'btn-md', layout === 'card' ? 'w-full' : '' ]
						.filter( Boolean )
						.join( ' ' ),
				},
				text( prefix + 'Text', 'span', undefined, __( 'Text button…', 'puppy' ) )
			);

		const hasMedia = a.showImage && ( a.imageUrl || a.imageId );

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				( a.showBadge || a.showEyebrow ) &&
					el(
						'div',
						{ className: 'promo-card__top' },
						a.showBadge &&
							el(
								'span',
								{ className: BADGE_CLASS[ a.badgeVariant ] || BADGE_CLASS.amber },
								text( 'badge', 'span', undefined, __( 'Badge…', 'puppy' ) )
							),
						a.showEyebrow && text( 'eyebrow', 'span', 'promo-card__eyebrow', __( 'Nhãn…', 'puppy' ) )
					),
				el(
					'div',
					{ className: 'promo-card__main' + ( a.showImage ? ' promo-card__main--has-media' : '' ) },
					a.showImage &&
						el(
							'div',
							{ className: 'promo-card__media' },
							hasMedia
								? el( 'img', { className: 'promo-card__image', src: a.imageUrl, alt: a.imageAlt || '' } )
								: el( 'div', { className: 'promo-card__placeholder' }, __( 'Chọn ảnh ở sidebar', 'puppy' ) )
						),
					el(
						'div',
						{ className: 'promo-card__body' },
						a.showHeading && text( 'heading', level, 'promo-card__title', __( 'Tiêu đề…', 'puppy' ) ),
						a.showText &&
							text( 'text', 'p', 'promo-card__text', __( 'Mô tả…', 'puppy' ), [ 'core/bold', 'core/italic', 'core/link' ] ),
						a.showFeatures &&
							el( RichList, {
								items: a.features,
								onChange: set( 'features' ),
								isSelected,
								className: 'promo-card__features',
								itemClassName: 'promo-card__feature',
							} ),
						( a.showButton || a.showSecondary ) &&
							el(
								'div',
								{ className: 'promo-card__actions' },
								a.showButton && button( 'button' ),
								a.showSecondary && button( 'secondary' )
							),
						a.showNote && text( 'note', 'p', 'promo-card__note', __( 'Ghi chú…', 'puppy' ), [ 'core/bold', 'core/italic' ] )
					)
				)
			)
		);
	}

	registerBlockType( 'puppy/promo-card', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
