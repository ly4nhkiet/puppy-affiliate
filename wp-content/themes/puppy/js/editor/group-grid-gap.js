/**
 * Editor: Group dạng Grid (core/group, layout.type = grid) — panel "Khoảng cách lưới"
 * chỉnh khoảng cách giữa các cột (puppyColumnGap) và giữa các hàng (puppyRowGap), đơn vị px.
 * Frontend: inc/group-grid-gap.php. JS thuần, không cần build.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl } = wp.components;

	const isGrid = ( props ) => props.name === 'core/group' && props.attributes?.layout?.type === 'grid';
	const clamp = ( value ) => Math.max( 0, Math.min( 200, Number( value ) || 0 ) );

	// Khớp puppy_group_grid_gap_style() trong PHP.
	const gapStyle = ( attributes ) => {
		const style = {};
		if ( typeof attributes.puppyColumnGap === 'number' ) {
			style.columnGap = `${ clamp( attributes.puppyColumnGap ) }px`;
		}
		if ( typeof attributes.puppyRowGap === 'number' ) {
			style.rowGap = `${ clamp( attributes.puppyRowGap ) }px`;
		}
		// Số cột + độ rộng cột tối thiểu: tính lại grid-template-columns theo gap cột (như PHP).
		const layout = attributes.layout || {};
		const count = parseInt( layout.columnCount, 10 ) || 0;
		const minWidth = String( layout.minimumColumnWidth || '' );
		if ( typeof attributes.puppyColumnGap === 'number' && count > 1 && /^\d+(\.\d+)?(px|rem|em|%|vw)$/.test( minWidth ) ) {
			const gap = clamp( attributes.puppyColumnGap );
			style.gridTemplateColumns = `repeat(auto-fill, minmax(max(min(${ minWidth }, 100%), (100% - (${ gap }px * (${ count } - 1))) / ${ count }), 1fr))`;
		}
		return style;
	};

	addFilter( 'blocks.registerBlockType', 'puppy/group-grid-gap-attributes', ( settings, name ) => {
		if ( name !== 'core/group' ) {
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
			if ( ! isGrid( props ) ) {
				return el( BlockEdit, props );
			}

			const { attributes, setAttributes } = props;
			const control = ( key, label ) =>
				el( RangeControl, {
					label,
					value: attributes[ key ],
					onChange: ( value ) => setAttributes( { [ key ]: typeof value === 'number' ? value : undefined } ),
					min: 0,
					max: 120,
					allowReset: true,
					resetFallbackValue: undefined,
					help: typeof attributes[ key ] === 'number' ? undefined : __( 'Đang dùng mặc định.', 'puppy' ),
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
						{ title: __( 'Khoảng cách lưới', 'puppy' ) },
						control( 'puppyColumnGap', __( 'Giữa các cột (px)', 'puppy' ) ),
						control( 'puppyRowGap', __( 'Giữa các hàng (px)', 'puppy' ) )
					)
				)
			);
		},
		'puppyGroupGridGapControls'
	);

	addFilter( 'editor.BlockEdit', 'puppy/group-grid-gap-controls', withGapControls );

	const withGapStyle = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			if ( ! isGrid( props ) ) {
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
		'puppyGroupGridGapStyle'
	);

	addFilter( 'editor.BlockListBlock', 'puppy/group-grid-gap-style', withGapStyle );
} )( window.wp );
