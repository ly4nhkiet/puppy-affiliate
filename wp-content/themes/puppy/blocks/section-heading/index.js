/**
 * Block puppy/section-heading — editor.
 *
 * Tiêu đề + mô tả dùng component chung puppyBlockEditor.SectionHeader (blocks/shared/editor.js),
 * khớp template-parts/components/section-header.php.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody } = wp.components;
	const { SectionControls, sectionStyle, SectionHeader, SectionHeaderControls } = window.puppyBlockEditor;

	function Edit( { attributes, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'block-section section-heading',
			style: sectionStyle( attributes ),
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
					el( SectionHeaderControls, { attributes, setAttributes } )
				),
				el(
					PanelBody,
					{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
					el( SectionControls, { attributes, setAttributes, defaultBg: 'paper-white' } )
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
