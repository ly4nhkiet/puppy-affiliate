/**
 * Block puppy/author-list — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Preview = ServerSideRender (chạy chính render.php) nên markup luôn khớp frontend — dữ liệu tác giả
 * (ACF author_headline / author_credential, số bài, avatar) chỉ đọc đủ ở PHP.
 * Sidebar: nguồn (mọi tác giả có bài | chọn thủ công), sắp xếp, số cột, ẩn / hiện từng phần, khung & nền.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useSelect } = wp.data;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, RangeControl, TextControl, ComboboxControl, Button, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const { removeAt, move, Choice, SectionControls } = window.puppyBlockEditor;

	// Tác giả có bài đã xuất bản (giống render.php). context "view" để Editor (không có list_users) vẫn đọc được.
	const USER_QUERY = { has_published_posts: [ 'post' ], per_page: 100, context: 'view', _fields: 'id,name' };

	function AuthorPicker( { attributes, setAttributes } ) {
		const ids = ( attributes.userIds || [] ).map( Number ).filter( Boolean );
		const users = useSelect( ( select ) => select( 'core' ).getUsers( USER_QUERY ) || [], [] );
		const nameOf = ( id ) => users.find( ( user ) => user.id === id )?.name || `#${ id }`;

		const options = users
			.filter( ( user ) => ! ids.includes( user.id ) )
			.map( ( user ) => ( { value: String( user.id ), label: user.name } ) );

		return el(
			Fragment,
			null,
			ids.map( ( id, index ) =>
				el(
					'div',
					{ key: id, style: { display: 'flex', alignItems: 'center', gap: '4px', marginBottom: '8px' } },
					el( 'span', { style: { flex: 1 } }, nameOf( id ) ),
					el( Button, {
						icon: 'arrow-up-alt2',
						label: __( 'Lên', 'puppy' ),
						size: 'small',
						disabled: index === 0,
						onClick: () => setAttributes( { userIds: move( ids, index, index - 1 ) } ),
					} ),
					el( Button, {
						icon: 'arrow-down-alt2',
						label: __( 'Xuống', 'puppy' ),
						size: 'small',
						disabled: index === ids.length - 1,
						onClick: () => setAttributes( { userIds: move( ids, index, index + 1 ) } ),
					} ),
					el( Button, {
						icon: 'no-alt',
						label: __( 'Xóa', 'puppy' ),
						size: 'small',
						isDestructive: true,
						onClick: () => setAttributes( { userIds: removeAt( ids, index ) } ),
					} )
				)
			),
			el( ComboboxControl, {
				label: __( 'Thêm tác giả', 'puppy' ),
				value: null,
				options,
				onChange: ( next ) => next && setAttributes( { userIds: [ ...ids, Number( next ) ] } ),
				help: __( 'Chỉ hiện User đã có bài xuất bản.', 'puppy' ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	registerBlockType( 'puppy/author-list', {
		edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();
			const manual = attributes.source === 'manual';
			const toggle = ( key, label ) =>
				el( ToggleControl, {
					label,
					checked: attributes[ key ] !== false,
					onChange: ( value ) => setAttributes( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
				} );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Tác giả', 'puppy' ) },
						el( Choice, {
							label: __( 'Nguồn', 'puppy' ),
							value: attributes.source,
							options: [
								{ value: 'all', label: __( 'Tất cả', 'puppy' ) },
								{ value: 'manual', label: __( 'Chọn tay', 'puppy' ) },
							],
							onChange: ( value ) => setAttributes( { source: value } ),
						} ),
						manual
							? el( AuthorPicker, { attributes, setAttributes } )
							: el(
									Fragment,
									null,
									el( SelectControl, {
										label: __( 'Sắp xếp', 'puppy' ),
										value: attributes.orderBy,
										options: [
											{ value: 'posts', label: __( 'Nhiều bài nhất trước', 'puppy' ) },
											{ value: 'name', label: __( 'Theo tên (A–Z)', 'puppy' ) },
										],
										onChange: ( value ) => setAttributes( { orderBy: value } ),
										__next40pxDefaultSize: true,
										__nextHasNoMarginBottom: true,
									} ),
									el( RangeControl, {
										label: __( 'Số tác giả tối đa (0 = tất cả)', 'puppy' ),
										value: attributes.number,
										onChange: ( value ) => setAttributes( { number: value ?? 0 } ),
										min: 0,
										max: 48,
										__next40pxDefaultSize: true,
										__nextHasNoMarginBottom: true,
									} )
							  )
					),
					el(
						PanelBody,
						{ title: __( 'Hiển thị', 'puppy' ) },
						el( Choice, {
							label: __( 'Số cột (desktop)', 'puppy' ),
							value: String( attributes.columns ),
							options: [ 1, 2, 3 ].map( ( n ) => ( { value: String( n ), label: String( n ) } ) ),
							onChange: ( value ) => setAttributes( { columns: Number( value ) } ),
						} ),
						el( SelectControl, {
							label: __( 'Thẻ tên tác giả', 'puppy' ),
							value: String( attributes.nameLevel ),
							options: [ 2, 3, 4 ].map( ( n ) => ( { value: String( n ), label: `H${ n }` } ) ),
							onChange: ( value ) => setAttributes( { nameLevel: Number( value ) } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						toggle( 'showHeadline', __( 'Chức danh', 'puppy' ) ),
						toggle( 'showBio', __( 'Giới thiệu (cắt 3 dòng)', 'puppy' ) ),
						toggle( 'showCount', __( 'Số bài (nhãn ở Customize → Trang tác giả)', 'puppy' ) ),
						toggle( 'showLink', __( 'Link tới trang tác giả', 'puppy' ) ),
						attributes.showLink !== false &&
							el( TextControl, {
								label: __( 'Text link', 'puppy' ),
								value: attributes.linkText,
								onChange: ( value ) => setAttributes( { linkText: value } ),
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
					'div',
					blockProps,
					el( Disabled, null, el( ServerSideRender, { block: 'puppy/author-list', attributes } ) )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
