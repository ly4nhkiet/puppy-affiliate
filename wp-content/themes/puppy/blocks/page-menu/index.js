/**
 * Block puppy/page-menu — editor.
 *
 * JS thuần + global `wp` (không cần build). Frontend render bằng render.php
 * (component template-parts/components/page-menu.php); markup preview phải khớp.
 *
 * - Sidebar: chọn menu (Appearance → Menus), ẩn/hiện + ô nhập nhãn phía trên (sửa được cả trên canvas), dính khi cuộn.
 * - Preview đọc mục cấp 1 của menu qua core-data; mục trỏ tới trang đang sửa được đánh dấu hiện tại.
 *   Canvas editor rộng nên hiện kiểu desktop (danh sách dọc) hay mobile (tab ngang) theo preview thiết bị.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl, Placeholder, Spinner, ExternalLink } = wp.components;
	const { useSelect } = wp.data;
	const { decodeEntities } = wp.htmlEntities;

	const MENUS_QUERY = { per_page: -1, context: 'view' };

	function Edit( { attributes, setAttributes, context } ) {
		const menuId = Number( attributes.menuId ) || 0;

		const { menus, items, currentId, isLoading } = useSelect(
			( select ) => {
				const core = select( 'core' );
				const editor = select( 'core/editor' );
				const itemsQuery = { menus: menuId, per_page: -1, context: 'view' };

				return {
					menus: core.getEntityRecords( 'root', 'menu', MENUS_QUERY ),
					items: menuId ? core.getEntityRecords( 'root', 'menuItem', itemsQuery ) : null,
					currentId: context.postId || ( editor && editor.getCurrentPostId && editor.getCurrentPostId() ) || 0,
					isLoading: menuId ? ! core.hasFinishedResolution( 'getEntityRecords', [ 'root', 'menuItem', itemsQuery ] ) : false,
				};
			},
			[ menuId, context.postId ]
		);

		const blockProps = useBlockProps( {
			className: 'page-menu-block' + ( attributes.sticky ? ' page-menu-block--sticky' : '' ),
		} );

		const menuOptions = [ { label: __( '— Chọn menu —', 'puppy' ), value: 0 } ].concat(
			( menus || [] ).map( ( menu ) => ( { label: decodeEntities( menu.name ), value: menu.id } ) )
		);

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Menu', 'puppy' ) },
				el( SelectControl, {
					label: __( 'Menu hiển thị', 'puppy' ),
					help: __( 'Tạo / sửa mục ở Appearance → Menus. Chỉ lấy mục cấp 1.', 'puppy' ),
					value: menuId,
					options: menuOptions,
					onChange: ( value ) => setAttributes( { menuId: Number( value ) || 0 } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( 'p', { style: { marginTop: '8px' } }, el( ExternalLink, { href: 'nav-menus.php' }, __( 'Mở Appearance → Menus', 'puppy' ) ) ),
				el( ToggleControl, {
					label: __( 'Hiện nhãn phía trên', 'puppy' ),
					checked: !! attributes.showLabel,
					onChange: ( value ) => setAttributes( { showLabel: value } ),
					__nextHasNoMarginBottom: true,
				} ),
				attributes.showLabel &&
					el( 'div', { style: { marginTop: '16px' } },
						el( TextControl, {
							label: __( 'Nhãn', 'puppy' ),
							help: __( 'Ví dụ "Information Pages". Trống = không hiện nhãn. Cũng sửa được trực tiếp trên canvas.', 'puppy' ),
							value: attributes.label || '',
							onChange: ( value ) => setAttributes( { label: value } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} )
					),
				el( 'div', { style: { marginTop: '16px' } },
					el( ToggleControl, {
						label: __( 'Dính khi cuộn (tablet / desktop)', 'puppy' ),
						help: __( 'Đặt block trong cột bên trái của Columns để menu đi theo khi cuộn.', 'puppy' ),
						checked: !! attributes.sticky,
						onChange: ( value ) => setAttributes( { sticky: value } ),
						__nextHasNoMarginBottom: true,
					} )
				)
			)
		);

		let body;
		const topLevel = ( items || [] ).filter( ( item ) => ! item.parent );

		if ( ! menuId ) {
			body = el( Placeholder, {
				icon: 'menu',
				label: __( 'Puppy Page Menu', 'puppy' ),
				instructions: __( 'Chọn menu ở sidebar bên phải (Menu hiển thị).', 'puppy' ),
			} );
		} else if ( isLoading ) {
			body = el( Placeholder, { icon: 'menu', label: __( 'Puppy Page Menu', 'puppy' ) }, el( Spinner ) );
		} else if ( ! topLevel.length ) {
			body = el( Placeholder, {
				icon: 'menu',
				label: __( 'Puppy Page Menu', 'puppy' ),
				instructions: __( 'Menu này chưa có mục nào. Thêm mục ở Appearance → Menus.', 'puppy' ),
			} );
		} else {
			body = el(
				'nav',
				{ className: 'page-menu', 'aria-label': attributes.label || __( 'Pages', 'puppy' ) },
				attributes.showLabel &&
					el( RichText, {
						tagName: 'p',
						className: 'page-menu__label',
						value: attributes.label,
						allowedFormats: [],
						placeholder: __( 'Nhãn menu…', 'puppy' ),
						onChange: ( value ) => setAttributes( { label: value } ),
					} ),
				el(
					'ul',
					{ className: 'page-menu__list' },
					topLevel.map( ( item ) => {
						const isCurrent = item.type === 'post_type' && Number( item.object_id ) === Number( currentId );
						const title = item.title && ( item.title.rendered || item.title.raw );

						return el(
							'li',
							{ key: item.id, className: 'page-menu__item' },
							el(
								'a',
								{
									className: 'page-menu__link',
									href: '#',
									'aria-current': isCurrent ? 'page' : undefined,
									onClick: ( event ) => event.preventDefault(),
								},
								decodeEntities( title || '' )
							)
						);
					} )
				)
			);
		}

		return el( Fragment, null, inspector, el( 'div', blockProps, body ) );
	}

	registerBlockType( 'puppy/page-menu', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
