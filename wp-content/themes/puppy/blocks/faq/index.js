/**
 * Block puppy/faq — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php (<details>/<summary>); preview ở đây dùng <div> cùng class,
 * câu đang mở có class `is-open` (bấm icon để mở / đóng câu trả lời khi soạn).
 *
 * - Sửa câu hỏi / câu trả lời trực tiếp trên canvas.
 * - Khi block đang được chọn: mỗi câu có nút lên / xuống / Xóa, cuối danh sách có "Thêm câu hỏi".
 * - Sidebar panel "Câu hỏi (n)": danh sách câu hỏi + lên / xuống / Xóa, nút "Thêm câu hỏi".
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, Button } = wp.components;

	const { updateAt, removeAt, move, SectionControls, sectionStyle, Choice } = window.puppyBlockEditor;

	const MAX_ITEMS = 30;
	const plainText = ( value ) => String( value || '' ).replace( /<[^>]*>/g, '' ).trim();

	const plusIcon = () =>
		el(
			'span',
			{ className: 'faq__icon', 'aria-hidden': true },
			el(
				'svg',
				{ width: 12, height: 12, viewBox: '0 0 12 12', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round' },
				el( 'path', { d: 'M6 1.5v9' } ),
				el( 'path', { d: 'M1.5 6h9' } )
			)
		);

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const QuestionTag = [ 2, 3, 4 ].includes( attributes.questionLevel ) ? `h${ attributes.questionLevel }` : 'h3';

		// Câu đang mở trong editor (chỉ để soạn, không lưu).
		const [ open, setOpen ] = useState( attributes.openFirst ? [ 0 ] : [] );
		const isOpen = ( index ) => open.includes( index );
		const toggleOpen = ( index ) => {
			if ( isOpen( index ) ) {
				setOpen( open.filter( ( i ) => i !== index ) );
			} else {
				setOpen( attributes.allowMultiple ? [ ...open, index ] : [ index ] );
			}
		};

		const blockProps = useBlockProps( {
			className: 'block-section faq' + ( attributes.variant === 'boxed' ? ' faq--boxed' : '' ),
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

		const addItem = () => {
			setItems( [ ...items, { question: '', answer: '' } ] );
			setOpen( attributes.allowMultiple ? [ ...open, items.length ] : [ items.length ] );
		};

		// Nút lên / xuống / xóa một câu (dùng trên canvas và trong sidebar).
		const itemTools = ( index, className ) =>
			el(
				'div',
				{ className, style: className ? undefined : { display: 'flex', gap: '0.25rem' } },
				el( Button, {
					icon: 'arrow-up-alt2',
					size: 'small',
					label: __( 'Lên trên', 'puppy' ),
					disabled: index === 0,
					onClick: () => {
						setItems( move( items, index, index - 1 ) );
						setOpen( [] );
					},
				} ),
				el( Button, {
					icon: 'arrow-down-alt2',
					size: 'small',
					label: __( 'Xuống dưới', 'puppy' ),
					disabled: index === items.length - 1,
					onClick: () => {
						setItems( move( items, index, index + 1 ) );
						setOpen( [] );
					},
				} ),
				el(
					Button,
					{
						icon: 'trash',
						size: 'small',
						variant: 'tertiary',
						isDestructive: true,
						label: __( 'Xóa câu hỏi', 'puppy' ),
						showTooltip: true,
						onClick: () => {
							setItems( removeAt( items, index ) );
							setOpen( [] );
						},
					},
					__( 'Xóa', 'puppy' )
				)
			);

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cài đặt FAQ', 'puppy' ) },
				el( Choice, {
					label: __( 'Kiểu', 'puppy' ),
					value: attributes.variant === 'boxed' ? 'boxed' : 'default',
					options: [
						{ label: __( 'Đường kẻ', 'puppy' ), value: 'default' },
						{ label: __( 'Khung viền', 'puppy' ), value: 'boxed' },
					],
					onChange: ( value ) => setAttributes( { variant: value } ),
				} ),
				toggle( 'showLabel', __( 'Nhãn trước câu hỏi (vd. “Module 01”)', 'puppy' ) ),
				toggle( 'openFirst', __( 'Mở sẵn câu đầu tiên', 'puppy' ) ),
				toggle( 'allowMultiple', __( 'Cho mở nhiều câu cùng lúc', 'puppy' ), __( 'Tắt: mở câu này thì câu khác tự đóng.', 'puppy' ) ),
				toggle(
					'showSchema',
					__( 'Dữ liệu FAQ cho Google (schema FAQPage)', 'puppy' ),
					__( 'Chỉ bật cho một block FAQ chính trên mỗi trang.', 'puppy' )
				),
				el( SelectControl, {
					label: __( 'Thẻ câu hỏi', 'puppy' ),
					value: String( attributes.questionLevel || 3 ),
					options: [
						{ label: 'H2', value: '2' },
						{ label: 'H3', value: '3' },
						{ label: 'H4', value: '4' },
					],
					onChange: ( value ) => setAttributes( { questionLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
				el( SectionControls, { attributes, setAttributes } )
			),
			el(
				PanelBody,
				{ title: sprintf( /* translators: %d: số câu hỏi. */ __( 'Câu hỏi (%d)', 'puppy' ), items.length ) },
				el(
					'ol',
					{ style: { margin: '0 0 1rem', paddingLeft: '1.25rem' } },
					items.map( ( item, index ) =>
						el(
							'li',
							{ key: index, style: { marginBottom: '0.75rem' } },
							el(
								'span',
								{ style: { display: 'block', marginBottom: '0.25rem' } },
								plainText( item.question ) || __( '(Chưa có câu hỏi)', 'puppy' )
							),
							itemTools( index )
						)
					)
				),
				items.length < MAX_ITEMS &&
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm câu hỏi', 'puppy' ) )
			)
		);

		const list = el(
			'div',
			{ className: 'faq__list' },
			items.map( ( item, index ) =>
				el(
					'div',
					{ key: index, className: 'faq__item' + ( isOpen( index ) ? ' is-open' : '' ) },
					el(
						'div',
						{ className: 'faq__summary' },
						el(
							QuestionTag,
							{ className: 'faq__question' },
							attributes.showLabel &&
								el( RichText, {
									tagName: 'span',
									className: 'faq__label',
									value: item.label || '',
									onChange: ( value ) => setItems( updateAt( items, index, { label: value } ) ),
									placeholder: __( 'Nhãn…', 'puppy' ),
									allowedFormats: [],
								} ),
							el( RichText, {
								tagName: 'span',
								className: 'faq__question-text',
								value: item.question,
								onChange: ( value ) => setItems( updateAt( items, index, { question: value } ) ),
								placeholder: __( 'Câu hỏi…', 'puppy' ),
								allowedFormats: [ 'core/italic' ],
							} )
						),
						el(
							'button',
							{
								type: 'button',
								className: 'faq__toggle',
								style: { padding: 0, border: 0, background: 'none', cursor: 'pointer' },
								'aria-expanded': isOpen( index ),
								'aria-label': isOpen( index ) ? __( 'Đóng câu trả lời', 'puppy' ) : __( 'Mở câu trả lời', 'puppy' ),
								onClick: () => toggleOpen( index ),
							},
							plusIcon()
						)
					),
					( isOpen( index ) || ( isSelected && ! String( item.answer || '' ).trim() ) ) &&
						el(
							'div',
							{ className: 'faq__answer' },
							el( RichText, {
								tagName: 'p',
								value: item.answer,
								onChange: ( value ) => setItems( updateAt( items, index, { answer: value } ) ),
								placeholder: __( 'Câu trả lời…', 'puppy' ),
								allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
							} )
						),
					isSelected && itemTools( index, 'faq__tools' )
				)
			)
		);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'section',
				blockProps,
				el(
					'div',
					{ className: 'site-container' },
					list,
					isSelected &&
						items.length < MAX_ITEMS &&
						el(
							'div',
							{ className: 'faq__add' },
							el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addItem }, __( 'Thêm câu hỏi', 'puppy' ) )
						)
				)
			)
		);
	}

	registerBlockType( 'puppy/faq', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
