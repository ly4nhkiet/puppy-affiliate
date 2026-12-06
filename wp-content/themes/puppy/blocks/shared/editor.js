/**
 * Helper dùng chung cho editor của các block (handle `puppy-block-editor`, đăng ký trong inc/blocks.php).
 * Block dùng bằng cách thêm 'puppy-block-editor' vào dependencies trong index.asset.php
 * rồi đọc `window.puppyBlockEditor`.
 *
 * JS thuần + global `wp`, không cần build.
 */
( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useSettings, RichText } = wp.blockEditor;
	const {
		RangeControl,
		ColorPalette,
		BaseControl,
		SelectControl,
		ToggleControl,
		__experimentalToggleGroupControl: ToggleGroupControl,
		__experimentalToggleGroupControlOption: ToggleGroupControlOption,
	} = wp.components;

	/* ---------- Mảng: thao tác không đổi mảng gốc ---------- */

	const updateAt = ( list, index, patch ) =>
		list.map( ( item, i ) => ( i === index ? { ...item, ...patch } : item ) );
	const replaceAt = ( list, index, value ) => list.map( ( item, i ) => ( i === index ? value : item ) );
	const removeAt = ( list, index ) => list.filter( ( _, i ) => i !== index );
	const move = ( list, from, to ) => {
		if ( to < 0 || to >= list.length ) {
			return list;
		}
		const next = [ ...list ];
		const [ item ] = next.splice( from, 1 );
		next.splice( to, 0, item );
		return next;
	};

	/* ---------- UI ---------- */

	const arrowIcon = ( className = 'btn__icon' ) =>
		el(
			'svg',
			{
				className,
				width: 16,
				height: 16,
				viewBox: '0 0 16 16',
				fill: 'none',
				stroke: 'currentColor',
				strokeWidth: 1.6,
				strokeLinecap: 'round',
				strokeLinejoin: 'round',
				'aria-hidden': true,
			},
			el( 'path', { d: 'M3 8h10M9 4l4 4-4 4' } )
		);

	/**
	 * Chọn 1 trong vài giá trị (ToggleGroup nếu có, không thì Select).
	 */
	function Choice( { label, value, options, onChange } ) {
		if ( ToggleGroupControl && ToggleGroupControlOption ) {
			return el(
				ToggleGroupControl,
				{ label, value, onChange, isBlock: true, __next40pxDefaultSize: true, __nextHasNoMarginBottom: true },
				options.map( ( option ) =>
					el( ToggleGroupControlOption, { key: option.value, value: option.value, label: option.label } )
				)
			);
		}

		return el( SelectControl, {
			label,
			value,
			options,
			onChange,
			__next40pxDefaultSize: true,
			__nextHasNoMarginBottom: true,
		} );
	}

	/**
	 * Padding trên/dưới + màu nền (chỉ palette theme.json) cho block có class `block-section`.
	 */
	function SectionControls( { attributes, setAttributes, defaultBg = 'paper-white' } ) {
		const [ palette = [] ] = useSettings( 'color.palette' );
		const current = palette.find( ( color ) => color.slug === attributes.backgroundColor );

		const padding = ( key, label ) =>
			el( RangeControl, {
				label,
				value: attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value ?? 68 } ),
				min: 0,
				max: 200,
				allowReset: true,
				resetFallbackValue: 68,
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );

		return el(
			Fragment,
			null,
			padding( 'paddingTop', __( 'Padding trên (px)', 'puppy' ) ),
			padding( 'paddingBottom', __( 'Padding dưới (px)', 'puppy' ) ),
			el(
				BaseControl,
				{ label: __( 'Màu nền', 'puppy' ), __nextHasNoMarginBottom: true },
				el( ColorPalette, {
					colors: palette,
					value: current ? current.color : undefined,
					disableCustomColors: true,
					clearable: false,
					onChange: ( value ) => {
						const picked = palette.find( ( color ) => color.color === value );
						setAttributes( { backgroundColor: picked ? picked.slug : defaultBg } );
					},
				} )
			)
		);
	}

	/**
	 * Tiêu đề + mô tả đầu section (khớp template-parts/components/section-header.php).
	 * Đọc attributes: showHeading, showDescription, heading, description, headingLevel, headerAlign.
	 */
	function SectionHeader( { attributes, setAttributes } ) {
		const showHeading = attributes.showHeading !== false;
		const showDescription = attributes.showDescription !== false;

		if ( ! showHeading && ! showDescription ) {
			return null;
		}

		const className =
			'block-section__header' + ( attributes.headerAlign === 'center' ? ' block-section__header--center' : '' );

		return el(
			'div',
			{ className },
			showHeading &&
				el( RichText, {
					tagName: attributes.headingLevel === 3 ? 'h3' : 'h2',
					className: 'block-section__title',
					value: attributes.heading,
					onChange: ( value ) => setAttributes( { heading: value } ),
					placeholder: __( 'Tiêu đề section…', 'puppy' ),
					allowedFormats: [ 'core/italic' ],
				} ),
			showDescription &&
				el( RichText, {
					tagName: 'p',
					className: 'block-section__desc',
					value: attributes.description,
					onChange: ( value ) => setAttributes( { description: value } ),
					placeholder: __( 'Mô tả section…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
				} )
		);
	}

	/**
	 * Cài đặt cho SectionHeader: ẩn/hiện, thẻ tiêu đề, căn lề.
	 */
	function SectionHeaderControls( { attributes, setAttributes } ) {
		return el(
			Fragment,
			null,
			el( ToggleControl, {
				label: __( 'Hiện tiêu đề', 'puppy' ),
				checked: attributes.showHeading !== false,
				onChange: ( value ) => setAttributes( { showHeading: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( ToggleControl, {
				label: __( 'Hiện mô tả', 'puppy' ),
				checked: attributes.showDescription !== false,
				onChange: ( value ) => setAttributes( { showDescription: value } ),
				__nextHasNoMarginBottom: true,
			} ),
			el( SelectControl, {
				label: __( 'Thẻ tiêu đề', 'puppy' ),
				value: String( attributes.headingLevel || 2 ),
				options: [
					{ label: 'H2', value: '2' },
					{ label: 'H3', value: '3' },
				],
				onChange: ( value ) => setAttributes( { headingLevel: Number( value ) } ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} ),
			el( Choice, {
				label: __( 'Căn lề', 'puppy' ),
				value: attributes.headerAlign || 'left',
				options: [
					{ label: __( 'Trái', 'puppy' ), value: 'left' },
					{ label: __( 'Giữa', 'puppy' ), value: 'center' },
				],
				onChange: ( value ) => setAttributes( { headerAlign: value } ),
			} )
		);
	}

	/**
	 * Inline style cho `block-section` (khớp puppy_block_section_style() trong PHP).
	 */
	const sectionStyle = ( attributes ) => ( {
		'--section-pt': `${ attributes.paddingTop }px`,
		'--section-pb': `${ attributes.paddingBottom }px`,
		'--section-bg': `var(--wp--preset--color--${ attributes.backgroundColor })`,
	} );

	window.puppyBlockEditor = {
		updateAt,
		replaceAt,
		removeAt,
		move,
		arrowIcon,
		Choice,
		SectionControls,
		sectionStyle,
		SectionHeader,
		SectionHeaderControls,
	};
} )( window.wp );
