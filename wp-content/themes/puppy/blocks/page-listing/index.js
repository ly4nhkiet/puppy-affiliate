/**
 * Block puppy/page-listing — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * Dữ liệu mỗi mục: chỉ lưu `pageId` + phần nhập tay (badge, Ideal for, Format, partner label,
 * ảnh override, nhãn nút, URL ngoài, mở tab mới, rel sponsored). Tiêu đề / excerpt / ảnh đại diện
 * của Page đọc qua core-data (`select( 'core' )`) để preview, không lưu vào attributes.
 *
 * - Canvas: sửa badge, Ideal for, Format, partner label; chọn Page, lên / xuống / xóa khi block được chọn.
 * - Sidebar: cài đặt chung + một panel cho từng mục (Page, ảnh override, nút, URL ngoài).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useSelect } = wp.data;
	const { useDebounce } = wp.compose;
	const { decodeEntities } = wp.htmlEntities;
	const { useBlockProps, InspectorControls, RichText, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, SelectControl, ComboboxControl, Button, Spinner } = wp.components;

	const { updateAt, removeAt, move, SectionControls, sectionStyle } = window.puppyBlockEditor;

	const MAX_ITEMS = 20;
	const PAGE_STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

	const NEW_ITEM = {
		pageId: 0,
		badge: '',
		idealFor: '',
		format: '',
		partnerLabel: '',
		imageOverrideId: 0,
		readButtonLabel: 'Read Full Review',
		externalUrl: '',
		externalButtonLabel: 'Visit Course Site',
		openInNewTab: true,
		sponsored: true,
	};

	const pad = ( number ) => String( number ).padStart( 2, '0' );
	const pageTitle = ( page ) =>
		page ? decodeEntities( page.title?.raw ?? page.title?.rendered ?? '' ) || __( '(Không có tiêu đề)', 'puppy' ) : '';
	const imageUrl = ( media ) =>
		media ? media.media_details?.sizes?.medium_large?.source_url || media.source_url : '';

	/**
	 * Đọc Page + ảnh (override hoặc featured image) từ core-data.
	 */
	function usePageData( item ) {
		const pageId = Number( item.pageId ) || 0;
		const overrideId = Number( item.imageOverrideId ) || 0;

		return useSelect(
			( select ) => {
				const core = select( 'core' );
				const args = [ 'postType', 'page', pageId ];
				const page = pageId ? core.getEntityRecord( ...args ) : null;
				const pageResolved = pageId ? core.hasFinishedResolution( 'getEntityRecord', args ) : true;
				const featuredId = page && page.featured_media ? page.featured_media : 0;
				const override = overrideId ? core.getMedia( overrideId ) : null;
				const featured = featuredId ? core.getMedia( featuredId ) : null;

				return { page, pageResolved, override, featured, featuredId };
			},
			[ pageId, overrideId ]
		);
	}

	/**
	 * Ô tìm + chọn Page (REST /wp/v2/pages qua core-data, tìm theo tiêu đề).
	 */
	function PageSelector( { value, onChange, label } ) {
		const [ search, setSearch ] = useState( '' );
		const debouncedSearch = useDebounce( setSearch, 300 );

		const { results, current, isLoading } = useSelect(
			( select ) => {
				const core = select( 'core' );
				const query = { per_page: 20, status: PAGE_STATUSES, _fields: 'id,title,status' };
				if ( search ) {
					query.search = search;
				} else {
					query.orderby = 'title';
					query.order = 'asc';
				}
				return {
					results: core.getEntityRecords( 'postType', 'page', query ) || [],
					isLoading: ! core.hasFinishedResolution( 'getEntityRecords', [ 'postType', 'page', query ] ),
					current: value ? core.getEntityRecord( 'postType', 'page', value ) : null,
				};
			},
			[ search, value ]
		);

		const options = results.map( ( page ) => ( {
			value: String( page.id ),
			label:
				pageTitle( page ) +
				( page.status && page.status !== 'publish' ? ` (${ page.status })` : '' ),
		} ) );

		if ( current && ! options.some( ( option ) => option.value === String( current.id ) ) ) {
			options.unshift( { value: String( current.id ), label: pageTitle( current ) } );
		}

		return el(
			'div',
			{ className: 'page-listing__selector' },
			el( ComboboxControl, {
				label: label || __( 'Page', 'puppy' ),
				value: value ? String( value ) : null,
				options,
				onChange: ( next ) => onChange( next ? Number( next ) : 0 ),
				onFilterValueChange: debouncedSearch,
				placeholder: __( 'Gõ để tìm Page theo tiêu đề…', 'puppy' ),
				help: isLoading ? __( 'Đang tải danh sách Page…', 'puppy' ) : undefined,
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	/**
	 * Cảnh báo chỉ hiện trong editor (dùng class notice của theme).
	 */
	const warning = ( text, variant = 'amber' ) =>
		el( 'p', { className: `page-listing__warning notice notice--${ variant } notice--bar` }, text );

	/**
	 * Một mục trong preview.
	 */
	function ListingItem( { item, index, items, setItems, attributes, isSelected } ) {
		const { page, pageResolved, override, featured, featuredId } = usePageData( item );
		const set = ( patch ) => setItems( updateAt( items, index, patch ) );
		const TitleTag = [ 2, 3, 4 ].includes( attributes.titleLevel ) ? `h${ attributes.titleLevel }` : 'h3';

		const pageId = Number( item.pageId ) || 0;
		const missing = pageId && pageResolved && ( ! page || page.status === 'trash' );
		const excerpt = page ? ( page.excerpt?.raw ?? '' ).trim() : '';
		const image = imageUrl( override ) || imageUrl( featured );
		const imageAlt = ( override || featured )?.alt_text || '';

		const warnings = [];
		if ( ! pageId ) {
			warnings.push( warning( __( 'Chưa chọn Page — mục này không hiển thị trên frontend.', 'puppy' ) ) );
		} else if ( missing ) {
			warnings.push(
				warning(
					sprintf(
						/* translators: %d: page ID. */
						__( 'Page #%d không còn tồn tại hoặc đã bị xóa — mục này không hiển thị trên frontend. Hãy chọn Page khác.', 'puppy' ),
						pageId
					),
					'danger'
				)
			);
		} else if ( page ) {
			if ( page.status !== 'publish' ) {
				warnings.push(
					warning(
						sprintf(
							/* translators: %s: page status. */
							__( 'Page đang ở trạng thái “%s” — chỉ hiển thị trên frontend khi đã xuất bản.', 'puppy' ),
							page.status
						)
					)
				);
			}
			if ( ! excerpt ) {
				warnings.push( warning( __( 'Page chưa có Excerpt — phần mô tả sẽ không hiển thị. Thêm Excerpt trong sidebar của Page.', 'puppy' ) ) );
			}
			if ( ! item.imageOverrideId && ! featuredId ) {
				warnings.push( warning( __( 'Page chưa có Featured Image và chưa chọn ảnh override — đang hiện ảnh placeholder.', 'puppy' ) ) );
			}
		}

		const isLoadingPage = pageId && ! pageResolved;
		const showText = ( value ) => isSelected || ( value && String( value ).replace( /<[^>]*>/g, '' ).trim() );

		const media = el(
			'span',
			{ className: 'page-listing__media' },
			image
				? el( 'img', { className: 'page-listing__img', src: image, alt: imageAlt } )
				: el(
						'span',
						{ className: 'page-listing__placeholder' },
						el(
							'svg',
							{
								width: 40,
								height: 40,
								viewBox: '0 0 24 24',
								fill: 'none',
								stroke: 'currentColor',
								strokeWidth: 1.5,
								strokeLinecap: 'round',
								strokeLinejoin: 'round',
								'aria-hidden': true,
							},
							el( 'rect', { x: 3, y: 4, width: 18, height: 16, rx: 2 } ),
							el( 'circle', { cx: 9, cy: 10, r: 2 } ),
							el( 'path', { d: 'm21 16-5-5-9 9' } )
						)
				  )
		);

		const metaRow = ( key, label, placeholder ) =>
			showText( item[ key ] ) &&
			el(
				'div',
				{ className: 'page-listing__meta-row' },
				el( 'dt', null, label ),
				el(
					'dd',
					null,
					el( RichText, {
						tagName: 'span',
						value: item[ key ],
						onChange: ( value ) => set( { [ key ]: value } ),
						placeholder,
						allowedFormats: [ 'core/bold', 'core/italic' ],
					} )
				)
			);

		const body = el(
			'div',
			{ className: 'page-listing__body' },
			showText( item.badge ) &&
				el(
					'span',
					{ className: 'badge page-listing__badge' },
					el( RichText, {
						tagName: 'span',
						value: item.badge,
						onChange: ( value ) => set( { badge: value } ),
						placeholder: __( 'Badge (để trống = ẩn)…', 'puppy' ),
						allowedFormats: [ 'core/bold', 'core/italic' ],
					} )
				),
			el(
				TitleTag,
				{ className: 'page-listing__title' },
				el(
					'span',
					{ className: 'page-listing__title-text' + ( page && ! missing ? '' : ' is-empty' ) },
					isLoadingPage ? el( Spinner ) : page && ! missing ? pageTitle( page ) : __( 'Tiêu đề lấy từ Page đã chọn', 'puppy' )
				)
			),
			excerpt && el( 'p', { className: 'page-listing__excerpt' }, decodeEntities( excerpt ) ),
			( showText( item.idealFor ) || showText( item.format ) ) &&
				el(
					'dl',
					{ className: 'page-listing__meta' },
					metaRow( 'idealFor', attributes.idealForLabel || __( 'Ideal for:', 'puppy' ), __( 'Ideal for… (để trống = ẩn)', 'puppy' ) ),
					metaRow( 'format', attributes.formatLabel || __( 'Format:', 'puppy' ), __( 'Format… (để trống = ẩn)', 'puppy' ) )
				),
			warnings.length > 0 && el( 'div', { className: 'page-listing__warnings' }, ...warnings )
		);

		const cta = el(
			'div',
			{ className: 'page-listing__cta' },
			showText( item.partnerLabel ) &&
				el( RichText, {
					tagName: 'p',
					className: 'page-listing__partner',
					value: item.partnerLabel,
					onChange: ( value ) => set( { partnerLabel: value } ),
					placeholder: __( 'Partner label…', 'puppy' ),
					allowedFormats: [],
				} ),
			el(
				'div',
				{ className: 'page-listing__buttons' },
				el( 'span', { className: 'btn btn-primary btn-sm page-listing__btn' }, item.readButtonLabel || __( 'Read Full Review', 'puppy' ) ),
				item.externalUrl &&
					el(
						'span',
						{ className: 'btn btn-secondary btn-sm page-listing__btn' },
						item.externalButtonLabel || __( 'Visit Course Site', 'puppy' )
					)
			)
		);

		const tools =
			isSelected &&
			el(
				'div',
				{ className: 'page-listing__tools' },
				el( 'span', { className: 'page-listing__tools-index' }, pad( index + 1 ) ),
				el( PageSelector, {
					value: pageId,
					label: __( 'Page', 'puppy' ),
					onChange: ( value ) => set( { pageId: value } ),
				} ),
				el( Button, {
					icon: 'arrow-up-alt2',
					size: 'small',
					label: __( 'Lên trên', 'puppy' ),
					disabled: index === 0,
					onClick: () => setItems( move( items, index, index - 1 ) ),
				} ),
				el( Button, {
					icon: 'arrow-down-alt2',
					size: 'small',
					label: __( 'Xuống dưới', 'puppy' ),
					disabled: index === items.length - 1,
					onClick: () => setItems( move( items, index, index + 1 ) ),
				} ),
				el( Button, {
					icon: 'trash',
					size: 'small',
					isDestructive: true,
					label: __( 'Xóa mục', 'puppy' ),
					onClick: () => setItems( removeAt( items, index ) ),
				} )
			);

		return el( 'li', { className: 'page-listing__item' + ( isSelected ? ' is-editing' : '' ) }, tools, media, body, cta );
	}

	/**
	 * Panel sidebar của một mục.
	 */
	function ItemPanel( { item, index, items, setItems } ) {
		const { page, override } = usePageData( item );
		const set = ( patch ) => setItems( updateAt( items, index, patch ) );
		const title = `${ pad( index + 1 ) } · ${ page ? pageTitle( page ) : __( 'Chưa chọn Page', 'puppy' ) }`;

		return el(
			PanelBody,
			{ title, initialOpen: false },
			el( PageSelector, { value: Number( item.pageId ) || 0, onChange: ( value ) => set( { pageId: value } ) } ),
			el( 'p', { className: 'components-base-control__help' }, __( 'Tiêu đề, mô tả (Excerpt), ảnh đại diện và link lấy tự động từ Page. Đổi Page vẫn giữ các trường nhập tay.', 'puppy' ) ),
			el(
				MediaUploadCheck,
				null,
				el( MediaUpload, {
					allowedTypes: [ 'image' ],
					value: item.imageOverrideId || undefined,
					onSelect: ( media ) => set( { imageOverrideId: media && media.id ? media.id : 0 } ),
					render: ( { open } ) =>
						el(
							'div',
							null,
							el( 'p', { className: 'components-base-control__label' }, __( 'Ảnh thay thế (override)', 'puppy' ) ),
							item.imageOverrideId && imageUrl( override )
								? el( 'img', {
										src: imageUrl( override ),
										alt: '',
										style: { display: 'block', width: '100%', aspectRatio: '16 / 10', objectFit: 'cover', marginBottom: '8px' },
								  } )
								: null,
							el(
								'div',
								{ style: { display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '16px' } },
								el(
									Button,
									{ variant: 'secondary', onClick: open },
									item.imageOverrideId ? __( 'Đổi ảnh', 'puppy' ) : __( 'Chọn ảnh', 'puppy' )
								),
								item.imageOverrideId
									? el( Button, { variant: 'tertiary', isDestructive: true, onClick: () => set( { imageOverrideId: 0 } ) }, __( 'Dùng Featured Image', 'puppy' ) )
									: null
							)
						),
				} )
			),
			el( TextControl, {
				label: __( 'Nhãn nút Read Full Review', 'puppy' ),
				value: item.readButtonLabel || '',
				onChange: ( value ) => set( { readButtonLabel: value } ),
				help: __( 'Link nút lấy tự động từ permalink của Page.', 'puppy' ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( TextControl, {
				label: __( 'URL khóa học (nút thứ 2)', 'puppy' ),
				type: 'url',
				value: item.externalUrl || '',
				onChange: ( value ) => set( { externalUrl: value.trim() } ),
				help: __( 'Để trống thì không hiện nút thứ 2.', 'puppy' ),
				placeholder: 'https://',
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( TextControl, {
				label: __( 'Nhãn nút thứ 2', 'puppy' ),
				value: item.externalButtonLabel || '',
				onChange: ( value ) => set( { externalButtonLabel: value } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( ToggleControl, {
				label: __( 'Mở URL khóa học trong tab mới', 'puppy' ),
				checked: !! item.openInNewTab,
				onChange: ( value ) => set( { openInNewTab: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( ToggleControl, {
				label: __( 'Link affiliate (rel="sponsored")', 'puppy' ),
				checked: !! item.sponsored,
				onChange: ( value ) => set( { sponsored: value } ),
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const addItem = () => setItems( [ ...items, { ...NEW_ITEM } ] );

		const blockProps = useBlockProps( {
			className: 'block-section page-listing',
			style: sectionStyle( attributes ),
		} );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt chung', 'puppy' ) },
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề mục', 'puppy' ),
					value: String( attributes.titleLevel ),
					options: [
						{ label: 'H2', value: '2' },
						{ label: 'H3', value: '3' },
						{ label: 'H4', value: '4' },
					],
					onChange: ( value ) => setAttributes( { titleLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Nhãn “Ideal for”', 'puppy' ),
					value: attributes.idealForLabel,
					onChange: ( value ) => setAttributes( { idealForLabel: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Nhãn “Format”', 'puppy' ),
					value: attributes.formatLabel,
					onChange: ( value ) => setAttributes( { formatLabel: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
				el( SectionControls, { attributes, setAttributes, defaultBg: 'paper-white' } )
			),
			items.map( ( item, index ) => el( ItemPanel, { key: index, item, index, items, setItems } ) ),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					{ title: __( 'Thêm mục', 'puppy' ), initialOpen: false },
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm mục', 'puppy' ) )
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
					items.length
						? el(
								'ul',
								{ className: 'page-listing__list' },
								items.map( ( item, index ) =>
									el( ListingItem, { key: index, item, index, items, setItems, attributes, isSelected } )
								)
						  )
						: warning( __( 'Chưa có mục nào. Bấm “Thêm mục” để chọn Page.', 'puppy' ) ),
					isSelected &&
						items.length < MAX_ITEMS &&
						el(
							'div',
							{ className: 'page-listing__add' },
							el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addItem }, __( 'Thêm mục', 'puppy' ) )
						)
				)
			)
		);
	}

	registerBlockType( 'puppy/page-listing', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
