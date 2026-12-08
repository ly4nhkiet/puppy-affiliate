/**
 * Block puppy/section-heading — editor.
 *
 * Tiêu đề + mô tả dùng component chung puppyBlockEditor.SectionHeader (blocks/shared/editor.js),
 * khớp template-parts/components/section-header.php.
 * Không có nền (trong suốt); màu chữ tiêu đề / mô tả / link chọn từ palette (lưu slug).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl } = wp.components;
	const {
		SectionControls,
		sectionStyle,
		SectionHeader,
		SectionHeaderControls,
		SectionHeaderLinkControls,
		SectionHeaderColorControls,
		Choice,
	} = window.puppyBlockEditor;

	function Edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'block-section section-heading' + ( attributes.showDivider ? ' section-heading--divider' : '' ),
			style: sectionStyle( attributes ),
		} );

		const toggle = ( key, label, help ) =>
			el( ToggleControl, {
				label,
				help,
				checked: !! attributes[ key ],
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
					{ title: __( 'Tiêu đề', 'puppy' ) },
					toggle( 'showEyebrow', __( 'Hiện eyebrow (dòng nhỏ phía trên)', 'puppy' ) ),
					el( SectionHeaderControls, { attributes, setAttributes } ),
					el( Choice, {
						label: __( 'Cỡ tiêu đề', 'puppy' ),
						value: attributes.headingSize === 'sm' ? 'sm' : 'default',
						options: [
							{ label: __( 'Lớn (section)', 'puppy' ), value: 'default' },
							{ label: __( 'Nhỏ (trong cột)', 'puppy' ), value: 'sm' },
						],
						onChange: ( value ) => setAttributes( { headingSize: value } ),
					} ),
					toggle( 'wide', __( 'Rộng theo cột', 'puppy' ), __( 'Tắt: tiêu đề + mô tả rộng tối đa ~600px.', 'puppy' ) ),
					toggle( 'showDivider', __( 'Đường kẻ phía trên', 'puppy' ), __( 'Padding trên nằm phía trên đường kẻ; dưới đường kẻ cách 48px.', 'puppy' ) )
				),
				el(
					PanelBody,
					{ title: __( 'Link', 'puppy' ) },
					el( SectionHeaderLinkControls, { attributes, setAttributes } )
				),
				el(
					PanelBody,
					{ title: __( 'Màu chữ', 'puppy' ), initialOpen: false },
					el( SectionHeaderColorControls, { attributes, setAttributes } )
				),
				el(
					PanelBody,
					{ title: __( 'Khoảng cách', 'puppy' ), initialOpen: false },
					el( SectionControls, { attributes, setAttributes, background: false } )
				)
			),
			el(
				'div',
				blockProps,
				el( 'div', { className: 'site-container' }, el( SectionHeader, { attributes, setAttributes } ) )
			)
		);
	}

	registerBlockType( 'puppy/section-heading', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
