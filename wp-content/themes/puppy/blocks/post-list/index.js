/**
 * Block puppy/post-list — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * Nguồn bài viết:
 * - latest: bài mới nhất (lọc theo chuyên mục, số bài),
 * - manual: chọn từng bài (lưu `postIds`), đổi thứ tự / xóa ở sidebar và trên canvas.
 * Chuyên mục, thời gian đọc (meta `min_read`, đăng ký REST trong inc/post-meta.php), tiêu đề,
 * excerpt, ảnh đại diện đọc qua core-data, không lưu vào attributes.
 * Text link của bài nổi bật sửa trực tiếp trên canvas (RichText).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useSelect } = wp.data;
	const { useDebounce } = wp.compose;
	const { decodeEntities } = wp.htmlEntities;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, RangeControl, ComboboxControl, Button, Spinner } = wp.components;

	const { removeAt, move, arrowIcon, Choice, SectionControls, sectionStyle } = window.puppyBlockEditor;

	const MAX_POSTS = 12;
	const EDIT_STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

	const postTitle = ( post ) =>
		post ? decodeEntities( post.title?.raw ?? post.title?.rendered ?? '' ) || __( '(Không có tiêu đề)', 'puppy' ) : '';
	const stripTags = ( value ) => String( value || '' ).replace( /<[^>]*>/g, '' ).trim();

	/**
	 * Nhãn thời gian đọc — khớp puppy_get_min_read() trong inc/post-meta.php.
	 */
	const readTime = ( post ) => {
		const value = stripTags( post?.meta?.min_read );
		if ( ! value ) {
			return '';
		}
		/* translators: %s: số phút đọc. */
		return /^\d+(\.\d+)?$/.test( value ) ? sprintf( __( '%s min read', 'puppy' ), Number( value ) ) : value;
	};

	/**
	 * Tải bài viết theo cài đặt block + danh sách chuyên mục.
	 */
	function usePosts( attributes ) {
		const manual = attributes.source === 'manual';
		const ids = ( attributes.postIds || [] ).map( Number ).filter( Boolean );

		return useSelect(
			( select ) => {
				const core = select( 'core' );
				let query = null;

				if ( manual ) {
					query = ids.length
						? { include: ids, orderby: 'include', per_page: ids.length, status: EDIT_STATUSES }
						: null;
				} else {
					query = {
						per_page: Math.max( 1, Math.min( MAX_POSTS, attributes.postsToShow || 4 ) ),
						status: 'publish',
						orderby: 'date',
						order: 'desc',
					};
					if ( attributes.categoryId ) {
						query.categories = [ attributes.categoryId ];
					}
				}

				const catQuery = { per_page: -1, _fields: 'id,name,slug', orderby: 'name', order: 'asc' };

				return {
					posts: query ? core.getEntityRecords( 'postType', 'post', query ) : [],
					isLoading: query ? ! core.hasFinishedResolution( 'getEntityRecords', [ 'postType', 'post', query ] ) : false,
					categories: core.getEntityRecords( 'taxonomy', 'category', catQuery ) || [],
					// Chuyên mục mặc định (Uncategorized): đọc từ Settings nếu user có quyền, không thì nhận theo slug.
					defaultCategory: core.getEntityRecord( 'root', 'site' )?.default_category || 0,
				};
			},
			[ manual, ids.join( ',' ), attributes.postsToShow, attributes.categoryId ]
		);
	}

	/**
	 * Ô tìm + chọn bài viết (REST /wp/v2/posts qua core-data).
	 */
	function PostSelector( { exclude, onSelect } ) {
		const [ search, setSearch ] = useState( '' );
		const debouncedSearch = useDebounce( setSearch, 300 );

		const { results, isLoading } = useSelect(
			( select ) => {
				const core = select( 'core' );
				const query = { per_page: 20, status: EDIT_STATUSES, _fields: 'id,title,status' };
				if ( search ) {
					query.search = search;
				}
				return {
					results: core.getEntityRecords( 'postType', 'post', query ) || [],
					isLoading: ! core.hasFinishedResolution( 'getEntityRecords', [ 'postType', 'post', query ] ),
				};
			},
			[ search ]
		);

		const options = results
			.filter( ( post ) => ! exclude.includes( post.id ) )
			.map( ( post ) => ( {
				value: String( post.id ),
				label: postTitle( post ) + ( post.status !== 'publish' ? ` (${ post.status })` : '' ),
			} ) );

		return el( ComboboxControl, {
			label: __( 'Thêm bài viết', 'puppy' ),
			value: null,
			options,
			onChange: ( next ) => next && onSelect( Number( next ) ),
			onFilterValueChange: debouncedSearch,
			placeholder: __( 'Gõ để tìm bài theo tiêu đề…', 'puppy' ),
			help: isLoading ? __( 'Đang tải danh sách bài viết…', 'puppy' ) : undefined,
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	const warning = ( text, variant = 'amber' ) =>
		el( 'p', { key: text, className: `post-list__warning notice notice--${ variant } notice--bar` }, text );

	/**
	 * Meta + tiêu đề + excerpt — khớp $puppy_render_text trong render.php.
	 */
	function PostText( { post, attributes, categories, defaultCategory } ) {
		const TitleTag = [ 2, 3, 4 ].includes( attributes.titleLevel ) ? `h${ attributes.titleLevel }` : 'h3';
		// Khớp render.php: bỏ qua chuyên mục mặc định (Uncategorized).
		const category =
			attributes.showCategory !== false
				? categories.find(
						( term ) =>
							( post.categories || [] ).includes( term.id ) &&
							! ( defaultCategory ? term.id === defaultCategory : term.slug === 'uncategorized' )
				  )
				: null;
		const read = attributes.showReadTime !== false ? readTime( post ) : '';
		const excerpt = attributes.showExcerpt !== false ? stripTags( post.excerpt?.raw ?? '' ) : '';

		return el(
			Fragment,
			null,
			( category || read ) &&
				el(
					'p',
					{ className: 'post-list__meta' },
					category && el( 'span', { className: 'post-list__cat' }, decodeEntities( category.name ) ),
					read && el( 'span', { className: 'post-list__read' }, read )
				),
			el( TitleTag, { className: 'post-list__title' }, el( 'a', { href: '#', onClick: ( event ) => event.preventDefault() }, postTitle( post ) ) ),
			excerpt && el( 'p', { className: 'post-list__excerpt' }, decodeEntities( excerpt ) )
		);
	}

	/**
	 * Nút lên / xuống / xóa của một bài (chế độ chọn thủ công).
	 */
	function ItemTools( { index, total, onMove, onRemove } ) {
		return el(
			'div',
			{ className: 'post-list__tools' },
			el( Button, { icon: 'arrow-up-alt2', size: 'small', label: __( 'Lên trên', 'puppy' ), disabled: index === 0, onClick: () => onMove( index, index - 1 ) } ),
			el( Button, { icon: 'arrow-down-alt2', size: 'small', label: __( 'Xuống dưới', 'puppy' ), disabled: index === total - 1, onClick: () => onMove( index, index + 1 ) } ),
			el( Button, { icon: 'no-alt', size: 'small', isDestructive: true, label: __( 'Bỏ bài này', 'puppy' ), onClick: () => onRemove( index ) } )
		);
	}

	function FeaturedImage( { post } ) {
		const media = useSelect( ( select ) => ( post.featured_media ? select( 'core' ).getMedia( post.featured_media ) : null ), [ post.featured_media ] );

		if ( ! post.featured_media || ! media ) {
			return null;
		}

		const src = media.media_details?.sizes?.large?.source_url || media.source_url;

		return el( 'span', { className: 'post-list__media' }, el( 'img', { className: 'post-list__img', src, alt: '' } ) );
	}

	function Edit( { attributes, setAttributes, isSelected } ) {
		const manual = attributes.source === 'manual';
		const ids = ( attributes.postIds || [] ).map( Number ).filter( Boolean );
		const { posts, isLoading, categories, defaultCategory } = usePosts( attributes );

		// Frontend chỉ hiện bài đã xuất bản.
		const visible = ( posts || [] ).filter( ( post ) => post.status === 'publish' );
		const [ featured, ...rest ] = visible;

		const setIds = ( next ) => setAttributes( { postIds: next } );
		const moveId = ( from, to ) => setIds( move( ids, from, to ) );
		const removeId = ( index ) => setIds( removeAt( ids, index ) );
		const indexOf = ( post ) => ids.indexOf( post.id );

		const warnings = [];
		if ( manual && ! ids.length ) {
			warnings.push( warning( __( 'Chưa chọn bài viết nào — thêm bài ở sidebar (panel “Bài viết”).', 'puppy' ) ) );
		}
		if ( manual && posts && ! isLoading ) {
			const found = posts.map( ( post ) => post.id );
			const missing = ids.filter( ( id ) => ! found.includes( id ) );
			const unpublished = posts.filter( ( post ) => post.status !== 'publish' );
			if ( missing.length ) {
				warnings.push(
					warning(
						/* translators: %s: danh sách ID bài viết. */
						sprintf( __( 'Bài #%s không còn tồn tại — sẽ bị bỏ qua. Hãy bỏ khỏi danh sách.', 'puppy' ), missing.join( ', #' ) ),
						'danger'
					)
				);
			}
			unpublished.forEach( ( post ) =>
				warnings.push(
					warning(
						/* translators: 1: tiêu đề bài, 2: trạng thái. */
						sprintf( __( '“%1$s” đang ở trạng thái “%2$s” — chỉ hiển thị khi đã xuất bản.', 'puppy' ), postTitle( post ), post.status )
					)
				)
			);
		}
		if ( ! manual && posts && ! isLoading && ! posts.length ) {
			warnings.push( warning( __( 'Không có bài viết đã xuất bản phù hợp — block không hiển thị trên frontend.', 'puppy' ) ) );
		}

		const grid = attributes.layout === 'grid';
		const columns = [ 2, 3, 4 ].includes( Number( attributes.columns ) ) ? Number( attributes.columns ) : 3;
		const blockProps = useBlockProps( {
			className: grid
				? `block-section post-list post-list--grid post-list--cols-${ columns }`
				: 'block-section post-list' + ( rest.length ? '' : ' post-list--single' ),
			style: sectionStyle( attributes ),
		} );

		const tools = ( post ) =>
			manual && isSelected && indexOf( post ) > -1
				? el( ItemTools, { index: indexOf( post ), total: ids.length, onMove: moveId, onRemove: removeId } )
				: null;

		// Kiểu lưới: mọi bài là thẻ — khớp nhánh `grid` trong render.php.
		const gridPreview = visible.length
			? el(
					'div',
					{ className: 'post-list__cards-wrap' },
					el(
						'ul',
						{ className: 'post-list__cards' },
						visible.map( ( post ) =>
							el(
								'li',
								{ key: post.id, className: 'post-list__card' },
								el(
									'article',
									null,
									tools( post ),
									attributes.showFeaturedImage !== false && el( FeaturedImage, { post } ),
									el( PostText, { post, attributes, categories, defaultCategory } )
								)
							)
						)
					)
			  )
			: null;

		const preview = grid
			? gridPreview
			: featured
			? el(
					'div',
					{ className: 'post-list__grid' },
					el(
						'article',
						{ className: 'post-list__featured' },
						tools( featured ),
						attributes.showFeaturedImage !== false && el( FeaturedImage, { post: featured } ),
						el( PostText, { post: featured, attributes, categories, defaultCategory } ),
						attributes.showFeaturedLink !== false &&
							el(
								'span',
								{ className: 'link-cta post-list__link' },
								el( RichText, {
									tagName: 'span',
									value: attributes.featuredLinkText,
									onChange: ( value ) => setAttributes( { featuredLinkText: value } ),
									placeholder: __( 'Text link…', 'puppy' ),
									allowedFormats: [],
									withoutInteractiveFormatting: true,
								} ),
								arrowIcon( 'link-cta__icon' )
							)
					),
					rest.length > 0 &&
						el(
							'ul',
							{ className: 'post-list__side' },
							rest.map( ( post ) =>
								el(
									'li',
									{ key: post.id, className: 'post-list__item' },
									el( 'article', null, tools( post ), el( PostText, { post, attributes, categories, defaultCategory } ) )
								)
							)
						)
			  )
			: null;

		const categoryOptions = [
			{ label: __( 'Tất cả chuyên mục', 'puppy' ), value: '0' },
			...categories.map( ( term ) => ( { label: decodeEntities( term.name ), value: String( term.id ) } ) ),
		];

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Bố cục', 'puppy' ) },
					el( Choice, {
						label: __( 'Kiểu', 'puppy' ),
						value: grid ? 'grid' : 'featured',
						options: [
							{ label: __( 'Bài nổi bật + danh sách', 'puppy' ), value: 'featured' },
							{ label: __( 'Lưới thẻ', 'puppy' ), value: 'grid' },
						],
						onChange: ( value ) => setAttributes( { layout: value } ),
					} ),
					grid &&
						el( Choice, {
							label: __( 'Số cột (desktop)', 'puppy' ),
							value: String( columns ),
							options: [
								{ label: '2', value: '2' },
								{ label: '3', value: '3' },
								{ label: '4', value: '4' },
							],
							onChange: ( value ) => setAttributes( { columns: Number( value ) } ),
						} )
				),
				el(
					PanelBody,
					{ title: __( 'Bài viết', 'puppy' ) },
					el( Choice, {
						label: __( 'Nguồn', 'puppy' ),
						value: attributes.source,
						options: [
							{ label: __( 'Mới nhất', 'puppy' ), value: 'latest' },
							{ label: __( 'Chọn thủ công', 'puppy' ), value: 'manual' },
						],
						onChange: ( value ) => setAttributes( { source: value } ),
					} ),
					! manual &&
						el( SelectControl, {
							label: __( 'Chuyên mục', 'puppy' ),
							value: String( attributes.categoryId || 0 ),
							options: categoryOptions,
							onChange: ( value ) => setAttributes( { categoryId: Number( value ) } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
					! manual &&
						el( RangeControl, {
							label: grid ? __( 'Số bài', 'puppy' ) : __( 'Số bài (gồm bài nổi bật)', 'puppy' ),
							value: attributes.postsToShow,
							onChange: ( value ) => setAttributes( { postsToShow: value ?? 4 } ),
							min: 1,
							max: MAX_POSTS,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
					manual &&
						el(
							Fragment,
							null,
							el(
								'ol',
								{ className: 'post-list__picked', style: { margin: '1rem 0', paddingLeft: '1.25rem' } },
								ids.map( ( id, index ) => {
									const post = ( posts || [] ).find( ( item ) => item.id === id );
									return el(
										'li',
										{ key: id, style: { marginBottom: '0.5rem' } },
										el( 'span', { style: { display: 'block' } }, post ? postTitle( post ) : `#${ id }` ),
										el( ItemTools, { index, total: ids.length, onMove: moveId, onRemove: removeId } )
									);
								} )
							),
							ids.length < MAX_POSTS &&
								el( PostSelector, { exclude: ids, onSelect: ( id ) => setIds( [ ...ids, id ] ) } )
						)
				),
				el(
					PanelBody,
					{ title: __( 'Hiển thị', 'puppy' ), initialOpen: false },
					[
						[ 'showFeaturedImage', grid ? __( 'Ảnh đại diện', 'puppy' ) : __( 'Ảnh bài nổi bật', 'puppy' ) ],
						[ 'showCategory', __( 'Chuyên mục', 'puppy' ) ],
						[ 'showReadTime', __( 'Thời gian đọc (min_read)', 'puppy' ) ],
						[ 'showExcerpt', __( 'Mô tả (Excerpt, tối đa 3 dòng)', 'puppy' ) ],
						! grid && [ 'showFeaturedLink', __( 'Link dưới bài nổi bật', 'puppy' ) ],
					].filter( Boolean ).map( ( [ key, label ] ) =>
						el( ToggleControl, {
							key,
							label,
							checked: attributes[ key ] !== false,
							onChange: ( value ) => setAttributes( { [ key ]: value } ),
							__nextHasNoMarginBottom: true,
						} )
					),
					el( SelectControl, {
						label: __( 'Thẻ tiêu đề bài', 'puppy' ),
						value: String( attributes.titleLevel || 3 ),
						options: [
							{ label: 'H2', value: '2' },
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
					{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
					el( SectionControls, { attributes, setAttributes } )
				)
			),
			el(
				'section',
				blockProps,
				el(
					'div',
					{ className: 'site-container' },
					warnings,
					isLoading && ! featured ? el( Spinner ) : preview
				)
			)
		);
	}

	registerBlockType( 'puppy/post-list', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
