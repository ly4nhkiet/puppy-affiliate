/**
 * Panel "Tiêu đề trang" trong sidebar editor (chỉ cho page): bật/tắt tiêu đề H1 mặc định.
 * Lưu vào post meta `puppy_hide_title` (inc/page-title.php). JS thuần, không cần build.
 */
( function ( wp ) {
	const { registerPlugin } = wp.plugins;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const { useSelect } = wp.data;
	const { useEntityProp } = wp.coreData;
	const { ToggleControl } = wp.components;
	const PluginDocumentSettingPanel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! PluginDocumentSettingPanel ) {
		return;
	}

	function PageTitlePanel() {
		const { postType, hasHero } = useSelect( ( select ) => {
			const editor = select( 'core/editor' );
			const blockEditor = select( 'core/block-editor' );

			return {
				postType: editor.getCurrentPostType(),
				hasHero: blockEditor.getGlobalBlockCount( 'puppy/hero-banner' ) > 0,
			};
		}, [] );

		const [ meta, setMeta ] = useEntityProp( 'postType', 'page', 'meta' );

		if ( postType !== 'page' ) {
			return null;
		}

		const hidden = hasHero || !! ( meta && meta.puppy_hide_title );

		return el(
			PluginDocumentSettingPanel,
			{ name: 'puppy-page-title', title: __( 'Tiêu đề trang', 'puppy' ) },
			el( ToggleControl, {
				label: __( 'Ẩn tiêu đề trang (H1) ở frontend', 'puppy' ),
				checked: hidden,
				disabled: hasHero,
				help: hasHero
					? __( 'Trang có block Puppy Hero Banner nên tiêu đề luôn được ẩn.', 'puppy' )
					: __( 'Bật khi nội dung trang đã có tiêu đề riêng.', 'puppy' ),
				onChange: ( value ) => setMeta( { ...meta, puppy_hide_title: value } ),
				__nextHasNoMarginBottom: true,
			} )
		);
	}

	registerPlugin( 'puppy-page-title', { render: PageTitlePanel } );
} )( window.wp );
