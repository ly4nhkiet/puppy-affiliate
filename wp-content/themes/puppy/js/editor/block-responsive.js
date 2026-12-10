/**
 * Editor: panel "Hiển thị theo thiết bị" (tab Styles).
 * - Mọi block: ẩn trên Mobile / Tablet / Desktop (puppyHide*). Trong editor block chỉ mờ đi.
 * - Row (core/group flex ngang): trên mobile xếp dọc, đảo thứ tự, căn ngang, khoảng cách.
 * Frontend: inc/block-responsive.php, CSS src/css/responsive.css. JS thuần, không cần build.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, RangeControl, BaseControl } = wp.components;

	const HIDE = [
		[ 'puppyHideMobile', 'puppy-hide-mobile', __( 'Ẩn trên Mobile (< 768px)', 'puppy' ) ],
		[ 'puppyHideTablet', 'puppy-hide-tablet', __( 'Ẩn trên Tablet (768–1023px)', 'puppy' ) ],
		[ 'puppyHideDesktop', 'puppy-hide-desktop', __( 'Ẩn trên Desktop (≥ 1024px)', 'puppy' ) ],
	];

	const isRow = ( props ) =>
		props.name === 'core/group' &&
		props.attributes?.layout?.type === 'flex' &&
		props.attributes?.layout?.orientation !== 'vertical';

	const clamp = ( value ) => Math.max( 0, Math.min( 200, Number( value ) || 0 ) );

	// Khớp puppy_block_row_mobile() trong PHP.
	const rowClasses = ( a ) => {
		const classes = [];
		if ( a.puppyMobileStack ) {
			classes.push( 'puppy-m-stack' );
		}
		if ( a.puppyMobileReverse ) {
			classes.push( 'puppy-m-reverse' );
		}
		if ( [ 'left', 'center', 'right', 'between' ].includes( a.puppyMobileJustify ) ) {
			classes.push( `puppy-m-justify-${ a.puppyMobileJustify }` );
		}
		if ( typeof a.puppyMobileGap === 'number' ) {
			classes.push( 'puppy-m-gap' );
		}
		return classes;
	};

	addFilter( 'blocks.registerBlockType', 'puppy/block-responsive-attributes', ( settings, name ) => {
		const attributes = { ...settings.attributes };
		HIDE.forEach( ( [ key ] ) => {
			attributes[ key ] = { type: 'boolean' };
		} );
		if ( name === 'core/group' ) {
			attributes.puppyMobileStack = { type: 'boolean' };
			attributes.puppyMobileReverse = { type: 'boolean' };
			attributes.puppyMobileJustify = { type: 'string' };
			attributes.puppyMobileGap = { type: 'number' };
		}
		return { ...settings, attributes };
	} );

	const withControls = createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			const { attributes: a, setAttributes, isSelected } = props;

			if ( ! isSelected ) {
				return el( BlockEdit, props );
			}

			const toggle = ( key, label, help ) =>
				el( ToggleControl, {
					key,
					label,
					help,
					checked: !! a[ key ],
					onChange: ( value ) => setAttributes( { [ key ]: value || undefined } ),
					__nextHasNoMarginBottom: true,
				} );

			const rowControls = isRow( props )
				? [
						el(
							BaseControl,
							{ key: 'row-label', help: __( 'Chỉ áp dụng trên mobile (< 768px).', 'puppy' ), __nextHasNoMarginBottom: true },
							el( 'strong', null, __( 'Row trên mobile', 'puppy' ) )
						),
						toggle( 'puppyMobileStack', __( 'Xếp dọc (như Stack)', 'puppy' ) ),
						toggle( 'puppyMobileReverse', __( 'Đảo thứ tự', 'puppy' ) ),
						el( SelectControl, {
							key: 'justify',
							label: __( 'Căn ngang', 'puppy' ),
							value: a.puppyMobileJustify || '',
							options: [
								{ value: '', label: __( 'Như desktop', 'puppy' ) },
								{ value: 'left', label: __( 'Trái', 'puppy' ) },
								{ value: 'center', label: __( 'Giữa', 'puppy' ) },
								{ value: 'right', label: __( 'Phải', 'puppy' ) },
								{
									value: 'between',
									label: a.puppyMobileStack
										? __( 'Full width (kéo giãn)', 'puppy' )
										: __( 'Dàn đều', 'puppy' ),
								},
							],
							onChange: ( value ) => setAttributes( { puppyMobileJustify: value || undefined } ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( RangeControl, {
							key: 'gap',
							label: __( 'Khoảng cách (px)', 'puppy' ),
							value: a.puppyMobileGap,
							onChange: ( value ) =>
								setAttributes( { puppyMobileGap: typeof value === 'number' ? value : undefined } ),
							min: 0,
							max: 120,
							allowReset: true,
							resetFallbackValue: undefined,
							help: typeof a.puppyMobileGap === 'number' ? undefined : __( 'Như desktop.', 'puppy' ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( 'hr', { key: 'sep' } ),
				  ]
				: [];

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					{ group: 'styles' },
					el(
						PanelBody,
						{ title: __( 'Hiển thị theo thiết bị', 'puppy' ), initialOpen: false },
						el(
							'div',
							{ style: { display: 'grid', gap: '16px' } },
							...rowControls,
							...HIDE.map( ( [ key, , label ] ) => toggle( key, label ) )
						)
					)
				)
			);
		},
		'puppyBlockResponsiveControls'
	);

	addFilter( 'editor.BlockEdit', 'puppy/block-responsive-controls', withControls );

	const withPreview = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			const a = props.attributes || {};
			const classes = HIDE.filter( ( [ key ] ) => a[ key ] ).map( ( [ , cls ] ) => cls );
			const wrapperProps = props.wrapperProps || {};
			let style = wrapperProps.style;

			if ( isRow( props ) ) {
				classes.push( ...rowClasses( a ) );
				if ( typeof a.puppyMobileGap === 'number' ) {
					style = { ...( style || {} ), '--puppy-m-gap': `${ clamp( a.puppyMobileGap ) }px` };
				}
			}

			if ( ! classes.length ) {
				return el( BlockListBlock, props );
			}

			return el( BlockListBlock, {
				...props,
				className: [ props.className, ...classes ].filter( Boolean ).join( ' ' ),
				wrapperProps: { ...wrapperProps, style },
			} );
		},
		'puppyBlockResponsivePreview'
	);

	addFilter( 'editor.BlockListBlock', 'puppy/block-responsive-preview', withPreview );
} )( window.wp );
