/**
 * Block puppy/author-box — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/author-box.php); preview phải khớp class.
 *
 * - Canvas: sửa tên, chức danh, giới thiệu, từng nhãn; chọn ảnh ở ô ảnh.
 * - Sidebar: kiểu (card / cuối bài), thẻ tên, ẩn / hiện từng phần, màu từng nhãn, link.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, TextControl, Button } = wp.components;

	const { Choice, ImagePicker, RichListPanel, updateAt, removeAt, arrowIcon } = window.puppyBlockEditor;

	const TAG_VARIANTS = [
		{ label: __( 'Chữ thường', 'puppy' ), value: 'plain' },
		{ label: __( 'Badge xanh', 'puppy' ), value: 'green' },
		{ label: __( 'Badge amber', 'puppy' ), value: 'amber' },
		{ label: __( 'Badge viền', 'puppy' ), value: 'neutral' },
	];
	const TAG_CLASS = { green: 'badge', amber: 'badge badge-highlight', neutral: 'badge badge-neutral' };

	// Chữ tắt từ tên (bỏ phần sau dấu phẩy) — gần đúng puppy_get_initials().
	const initials = ( name ) =>
		String( name || '' )
			.replace( /<[^>]*>/g, '' )
			.split( ',' )[ 0 ]
			.split( /\s+/ )
			.filter( ( word ) => /^[A-Za-zÀ-ỹ]/.test( word ) && ! /\.$/.test( word ) )
			.slice( 0, 2 )
			.map( ( word ) => word[ 0 ].toUpperCase() )
			.join( '' );

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const tags = Array.isArray( a.tags ) ? a.tags : [];
		const setTags = ( value ) => setAttributes( { tags: value } );
		const NameTag = [ 'h2', 'h3', 'h4' ].includes( a.nameTag ) ? a.nameTag : 'h3';
		const blockProps = useBlockProps( { className: 'author-box-block' } );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				label,
				checked: !! a[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt', 'puppy' ) },
				el( Choice, {
					label: __( 'Kiểu', 'puppy' ),
					value: a.variant === 'default' ? 'default' : 'card',
					options: [
						{ label: __( 'Card (ảnh lớn)', 'puppy' ), value: 'card' },
						{ label: __( 'Như cuối bài', 'puppy' ), value: 'default' },
					],
					onChange: ( value ) => setAttributes( { variant: value } ),
				} ),
				el( SelectControl, {
					label: __( 'Thẻ tên', 'puppy' ),
					value: NameTag,
					options: [ 'h2', 'h3', 'h4' ].map( ( value ) => ( { label: value.toUpperCase(), value } ) ),
					onChange: ( value ) => setAttributes( { nameTag: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				toggle( 'showHeadline', __( 'Chức danh', 'puppy' ) ),
				toggle( 'showBio', __( 'Giới thiệu', 'puppy' ) ),
				toggle( 'showTags', __( 'Hàng nhãn', 'puppy' ) ),
				toggle( 'showLink', __( 'Link', 'puppy' ) ),
				a.showLink &&
					el( TextControl, {
						label: __( 'URL link', 'puppy' ),
						type: 'url',
						value: a.linkUrl || '',
						onChange: ( value ) => setAttributes( { linkUrl: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				el( TextControl, {
					label: __( 'Alt ảnh', 'puppy' ),
					value: a.imageAlt || '',
					onChange: ( value ) => setAttributes( { imageAlt: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			a.showTags &&
				el(
					PanelBody,
					{ title: __( 'Màu nhãn', 'puppy' ), initialOpen: false },
					tags.map( ( tag, index ) =>
						el( SelectControl, {
							key: index,
							label: `${ index + 1 }. ${ String( tag.text || '' ).replace( /<[^>]*>/g, '' ) }`,
							value: tag.variant || 'plain',
							options: TAG_VARIANTS,
							onChange: ( value ) => setTags( updateAt( tags, index, { variant: value } ) ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					)
				),
			a.showTags &&
				el( RichListPanel, {
					title: __( 'Nhãn', 'puppy' ),
					items: tags,
					onChange: setTags,
					initialOpen: false,
					max: 8,
					getLabel: ( tag ) => tag.text,
					newItem: { text: '', variant: 'plain' },
				} )
		);

		const avatar = el(
			'div',
			{ className: 'author-box__avatar' },
			el( 'span', { className: 'author-box__initials' }, initials( a.name ) ),
			el( ImagePicker, {
				item: a,
				isSelected,
				imgClassName: 'author-box__photo',
				placeholderClassName: 'author-box__pick',
				label: __( 'Ảnh', 'puppy' ),
				onChange: ( patch ) => setAttributes( patch ),
			} )
		);

		const body = el(
			'div',
			{ className: 'author-box__body' },
			el( RichText, {
				tagName: NameTag,
				className: 'author-box__name',
				value: a.name,
				onChange: ( value ) => setAttributes( { name: value } ),
				placeholder: __( 'Tên…', 'puppy' ),
				allowedFormats: [],
			} ),
			a.showHeadline &&
				el( RichText, {
					tagName: 'p',
					className: 'author-box__headline',
					value: a.headline,
					onChange: ( value ) => setAttributes( { headline: value } ),
					placeholder: __( 'Chức danh…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} ),
			a.showBio &&
				el( RichText, {
					tagName: 'p',
					className: 'author-box__bio',
					value: a.bio,
					onChange: ( value ) => setAttributes( { bio: value } ),
					placeholder: __( 'Giới thiệu…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
				} ),
			a.showTags &&
				el(
					'ul',
					{ className: 'author-box__tags' },
					tags.map( ( tag, index ) =>
						el(
							'li',
							{ key: index },
							el(
								'span',
								{ className: TAG_CLASS[ tag.variant ] || 'author-box__tag' },
								el( RichText, {
									tagName: 'span',
									value: tag.text,
									onChange: ( value ) => setTags( updateAt( tags, index, { text: value } ) ),
									placeholder: __( 'Nhãn…', 'puppy' ),
									allowedFormats: [],
								} )
							),
							isSelected &&
								el( Button, {
									icon: 'no-alt',
									size: 'small',
									label: __( 'Xóa nhãn', 'puppy' ),
									onClick: () => setTags( removeAt( tags, index ) ),
								} )
						)
					),
					isSelected &&
						el(
							'li',
							null,
							el(
								Button,
								{ icon: 'plus', size: 'small', variant: 'secondary', onClick: () => setTags( [ ...tags, { text: '', variant: 'plain' } ] ) },
								__( 'Thêm nhãn', 'puppy' )
							)
						)
				),
			a.showLink &&
				el(
					'span',
					{ className: 'link-cta author-box__link' },
					el( RichText, {
						tagName: 'span',
						value: a.linkText,
						onChange: ( value ) => setAttributes( { linkText: value } ),
						placeholder: __( 'Text link…', 'puppy' ),
						allowedFormats: [],
					} ),
					arrowIcon( 'link-cta__icon' )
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
					'section',
					{ className: 'author-box' + ( a.variant === 'default' ? '' : ' author-box--card' ) },
					avatar,
					body
				)
			)
		);
	}

	registerBlockType( 'puppy/author-box', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
