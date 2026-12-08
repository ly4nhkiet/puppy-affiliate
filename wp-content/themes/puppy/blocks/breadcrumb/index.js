/**
 * Block puppy/breadcrumb — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (component template-parts/components/breadcrumb.php); markup preview phải khớp.
 *
 * Preview lấy trang đang sửa + chuỗi trang cha qua core-data: Home / trang cha… / trang hiện tại.
 * Ở màn Widgets / Site không có bài đang sửa thì hiện ví dụ.
 * Sidebar: nhãn mục đầu (Home), căn lề.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextControl } = wp.components;
	const { useSelect } = wp.data;

	const { Choice } = window.puppyBlockEditor;

	const MAX_DEPTH = 10;

	function decode( html ) {
		const div = document.createElement( 'div' );
		div.innerHTML = html || '';
		return div.textContent || '';
	}

	function useTrail( context ) {
		return useSelect(
			( select ) => {
				const editor = select( 'core/editor' );
				const core = select( 'core' );
				const postId = context.postId || ( editor && editor.getCurrentPostId && editor.getCurrentPostId() );
				const postType = context.postType || ( editor && editor.getCurrentPostType && editor.getCurrentPostType() );

				if ( ! postId || ! postType || [ 'wp_template', 'wp_template_part', 'wp_block' ].includes( postType ) ) {
					return null;
				}

				const current = core.getEditedEntityRecord( 'postType', postType, postId );
				if ( ! current ) {
					return null;
				}

				const trail = [ { label: decode( current.title ) || __( '(Chưa có tiêu đề)', 'puppy' ) } ];
				let parent = current.parent;

				for ( let depth = 0; parent && depth < MAX_DEPTH; depth++ ) {
					const record = core.getEntityRecord( 'postType', postType, parent );
					if ( ! record ) {
						break;
					}
					const title = record.title && ( record.title.rendered || record.title.raw );
					trail.unshift( { label: decode( title ), link: true } );
					parent = record.parent;
				}

				return trail;
			},
			[ context.postId, context.postType ]
		);
	}

	function Edit( { attributes, setAttributes, context } ) {
		const align = [ 'center', 'right' ].includes( attributes.align ) ? attributes.align : 'left';
		const homeLabel = ( attributes.homeLabel || '' ).trim() || __( 'Home', 'puppy' );
		const trail = useTrail( context ) || [
			{ label: __( 'Trang cha', 'puppy' ), link: true },
			{ label: __( 'Trang hiện tại', 'puppy' ) },
		];
		const items = [ { label: homeLabel, link: true }, ...trail ];
		const last = items.length - 1;

		const blockProps = useBlockProps( { className: `breadcrumb-block breadcrumb-block--${ align }` } );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Breadcrumb', 'puppy' ) },
				el( TextControl, {
					label: __( 'Nhãn mục đầu', 'puppy' ),
					help: __( 'Trống = "Home". Các mục sau tự lấy theo trang: trang cha / trang hiện tại.', 'puppy' ),
					value: attributes.homeLabel,
					onChange: ( value ) => setAttributes( { homeLabel: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( 'div', { style: { marginTop: '16px' } },
					el( Choice, {
						label: __( 'Căn lề', 'puppy' ),
						value: align,
						options: [
							{ label: __( 'Trái', 'puppy' ), value: 'left' },
							{ label: __( 'Giữa', 'puppy' ), value: 'center' },
							{ label: __( 'Phải', 'puppy' ), value: 'right' },
						],
						onChange: ( value ) => setAttributes( { align: value } ),
					} )
				)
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
					'nav',
					{ className: 'breadcrumb', 'aria-label': 'Breadcrumb' },
					el(
						'ol',
						{ className: 'breadcrumb__list' },
						items.map( ( item, index ) =>
							el(
								'li',
								{ key: index, className: 'breadcrumb__item' },
								index === last
									? el( 'span', { className: 'breadcrumb__current', 'aria-current': 'page' }, item.label )
									: el( 'a', { className: 'breadcrumb__link', href: '#', onClick: ( event ) => event.preventDefault() }, item.label )
							)
						)
					)
				)
			)
		);
	}

	registerBlockType( 'puppy/breadcrumb', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
