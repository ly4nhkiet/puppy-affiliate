/**
 * Editor: Columns (core/columns) — tab Styles → panel "Khoảng cách cột":
 * puppyColumnGap (ngang, giữa các cột) và puppyRowGap (dọc, khi cột xếp chồng trên mobile), đơn vị px.
 * Frontend: inc/columns-gap.php. JS thuần, không cần build.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl } = wp.components;

	const NAME = 'core/columns';
	const clamp = ( value ) => Math.max( 0, Math.min( 200, Number( value ) || 0 ) );

	// Khớp puppy_render_columns_gap() trong PHP.
	const gapStyle = ( attributes ) => {
		const style = {};
		if ( typeof attributes.puppyColumnGap === 'number' ) {
			style.columnGap = `${ clamp( attributes.puppyColumnGap ) }px`;
		}
		if ( typeof attributes.puppyRowGap === 'number' ) {
			style.rowGap = `${ clamp( attributes.puppyRowGap ) }px`;
		}
		return style;
	};

	addFilter( 'blocks.registerBlockType', 'puppy/columns-gap-attributes', ( settings, name ) => {
		if ( name !== NAME ) {
			return settings;
		}
		return {
			...settings,
			attributes: {
				...settings.attributes,
				puppyColumnGap: { type: 'number' },
				puppyRowGap: { type: 'number' },
			},
		};
	} );

	const withGapControls = createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( props.name !== NAME ) {
				return el( BlockEdit, props );
			}

			const { attributes, setAttributes } = props;
			const control = ( key, label, help ) =>
				el( RangeControl, {
					label,
					value: attributes[ key ],
					onChange: ( value ) => setAttributes( { [ key ]: typeof value === 'number' ? value : undefined } ),
					min: 0,
					max: 160,
					allowReset: true,
					resetFallbackValue: undefined,
					help: typeof attributes[ key ] === 'number' ? help : __( 'Đang dùng mặc định (2em ≈ 32px).', 'puppy' ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} );

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					{ group: 'styles' },
					el(
						PanelBody,
						{ title: __( 'Khoảng cách cột', 'puppy' ) },
						control( 'puppyColumnGap', __( 'Giữa các cột (px)', 'puppy' ), __( 'Khoảng cách ngang khi các cột nằm cạnh nhau.', 'puppy' ) ),
						el( 'div', { style: { marginTop: '16px' } },
							control( 'puppyRowGap', __( 'Khi xếp dọc trên mobile (px)', 'puppy' ), __( 'Khoảng cách giữa các cột khi xếp chồng (màn hình < 782px).', 'puppy' ) )
						)
					)
				)
			);
		},
		'puppyColumnsGapControls'
	);

	addFilter( 'editor.BlockEdit', 'puppy/columns-gap-controls', withGapControls );

	const withGapStyle = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			if ( props.name !== NAME ) {
				return el( BlockListBlock, props );
			}

			const style = gapStyle( props.attributes );
			if ( ! Object.keys( style ).length ) {
				return el( BlockListBlock, props );
			}

			const wrapperProps = props.wrapperProps || {};

			return el( BlockListBlock, {
				...props,
				wrapperProps: { ...wrapperProps, style: { ...( wrapperProps.style || {} ), ...style } },
			} );
		},
		'puppyColumnsGapStyle'
	);

	addFilter( 'editor.BlockListBlock', 'puppy/columns-gap-style', withGapStyle );
} )( window.wp );
