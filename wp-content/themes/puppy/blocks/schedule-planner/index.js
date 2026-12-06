/**
 * Block puppy/schedule-planner — editor.
 *
 * JS thuần + global `wp` (không cần build), helper chung ở window.puppyBlockEditor.
 * Frontend render bằng render.php; markup preview ở đây phải khớp.
 *
 * - Sửa mọi text trực tiếp trên canvas (badge, tiêu đề, mô tả, label, nút, ghi chú, tiêu đề kết quả, callout, các mốc giờ mẫu).
 * - Mốc giờ mẫu: thêm / xóa / đổi thứ tự khi block được chọn.
 * - Sidebar: ẩn/hiện từng phần, giá trị mặc định của form, nơi đi vệ sinh, padding & màu nền.
 * Trên frontend, bấm nút sẽ tính lịch thật (src/js/components/schedule-planner.js).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __, _n, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl, TextControl, Button } = wp.components;

	const { updateAt, removeAt, move, SectionControls, sectionStyle } = window.puppyBlockEditor;

	const MAX_ITEMS = 12;
	const AGE_OPTIONS = [ 8, 9, 10, 11, 12, 14, 16, 20, 24, 28, 32 ];
	const MEAL_OPTIONS = [ 2, 3, 4 ];

	const ageLabel = ( weeks ) => sprintf( _n( '%d week', '%d weeks', weeks, 'puppy' ), weeks );
	const mealLabel = ( meals ) => sprintf( _n( '%d meal', '%d meals', meals, 'puppy' ), meals );
	const isTime = ( value ) => /^([01]\d|2[0-3]):[0-5]\d$/.test( value || '' );

	function Edit( { attributes, setAttributes, isSelected } ) {
		const items = Array.isArray( attributes.items ) ? attributes.items : [];
		const setItems = ( value ) => setAttributes( { items: value } );
		const headingTag = attributes.headingLevel === 3 ? 'h3' : 'h2';
		const resultTag = headingTag === 'h2' ? 'h3' : 'h4';

		const blockProps = useBlockProps( {
			className: 'block-section schedule-planner',
			style: sectionStyle( attributes ),
		} );

		const text = ( key, tagName, className, placeholder, formats = [] ) =>
			el( RichText, {
				tagName,
				className,
				value: attributes[ key ],
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				placeholder,
				allowedFormats: formats,
			} );

		const toggle = ( key, label ) =>
			el( ToggleControl, {
				label,
				checked: attributes[ key ] !== false,
				onChange: ( value ) => setAttributes( { [ key ]: value } ),
				__nextHasNoMarginBottom: true,
			} );

		const addItem = () => setItems( [ ...items, { time: '', text: '', tag: '' } ] );

		/* ---------- Sidebar ---------- */

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Hiển thị', 'puppy' ) },
				toggle( 'showBadge', __( 'Badge trên tiêu đề', 'puppy' ) ),
				toggle( 'showHeading', __( 'Tiêu đề', 'puppy' ) ),
				toggle( 'showDescription', __( 'Mô tả', 'puppy' ) ),
				toggle( 'showNote', __( 'Ghi chú dưới nút', 'puppy' ) ),
				toggle( 'showResultBadge', __( 'Badge nhóm tuổi (cột phải)', 'puppy' ) ),
				toggle( 'showCallout', __( 'Hộp lưu ý (callout)', 'puppy' ) ),
				el( SelectControl, {
					label: __( 'Thẻ tiêu đề', 'puppy' ),
					help: __( 'Tiêu đề cột phải tự lấy cấp nhỏ hơn một bậc.', 'puppy' ),
					value: String( attributes.headingLevel ),
					options: [
						{ label: 'H2', value: '2' },
						{ label: 'H3', value: '3' },
					],
					onChange: ( value ) => setAttributes( { headingLevel: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Giá trị mặc định của form', 'puppy' ), initialOpen: false },
				el( SelectControl, {
					label: __( 'Tuổi', 'puppy' ),
					value: String( attributes.defaultAge ),
					options: AGE_OPTIONS.map( ( weeks ) => ( { label: ageLabel( weeks ), value: String( weeks ) } ) ),
					onChange: ( value ) => setAttributes( { defaultAge: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Số bữa mỗi ngày', 'puppy' ),
					value: String( attributes.defaultMeals ),
					options: MEAL_OPTIONS.map( ( meals ) => ( { label: mealLabel( meals ), value: String( meals ) } ) ),
					onChange: ( value ) => setAttributes( { defaultMeals: Number( value ) } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Giờ dậy', 'puppy' ),
					type: 'time',
					value: attributes.defaultWake,
					onChange: ( value ) => isTime( value ) && setAttributes( { defaultWake: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( TextControl, {
					label: __( 'Giờ ngủ', 'puppy' ),
					type: 'time',
					value: attributes.defaultBed,
					onChange: ( value ) => isTime( value ) && setAttributes( { defaultBed: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				el( SelectControl, {
					label: __( 'Nơi đi vệ sinh', 'puppy' ),
					help: __( 'Dùng cho câu mô tả các mốc giờ sau khi người dùng bấm nút.', 'puppy' ),
					value: attributes.pottyLocation,
					options: [
						{ label: __( 'Ngoài trời', 'puppy' ), value: 'outdoor' },
						{ label: __( 'Tấm lót trong nhà', 'puppy' ), value: 'indoor' },
						{ label: __( 'Cả hai', 'puppy' ), value: 'both' },
					],
					onChange: ( value ) => setAttributes( { pottyLocation: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Sau khi bấm nút', 'puppy' ), initialOpen: false },
				el( TextControl, {
					label: __( 'Tiêu đề cột phải', 'puppy' ),
					help: __( 'Thay cho tiêu đề mẫu khi đã tính lịch. Badge, callout, ghi chú và danh sách mốc giờ được tính tự động.', 'puppy' ),
					value: attributes.resultTitleUpdated,
					onChange: ( value ) => setAttributes( { resultTitleUpdated: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			el(
				PanelBody,
				{ title: __( 'Khung & nền', 'puppy' ), initialOpen: false },
				el( SectionControls, { attributes, setAttributes, defaultBg: 'paper-stone' } )
			),
			items.length < MAX_ITEMS &&
				el(
					PanelBody,
					{ title: __( 'Mốc giờ mẫu', 'puppy' ), initialOpen: false },
					el( Button, { variant: 'secondary', icon: 'plus', onClick: addItem }, __( 'Thêm mốc giờ', 'puppy' ) )
				)
		);

		/* ---------- Cột form ---------- */

		const fakeControl = ( value, isSelect ) => {
			const input = el( 'input', {
				className: 'field__control',
				type: 'text',
				value,
				readOnly: true,
				tabIndex: -1,
				'aria-hidden': true,
			} );
			return isSelect ? el( 'div', { className: 'field__select' }, input ) : input;
		};

		const field = ( labelKey, value, isSelect ) =>
			el(
				'div',
				{ className: 'field' },
				text( labelKey, 'span', 'field__label', __( 'Label…', 'puppy' ) ),
				fakeControl( value, isSelect )
			);

		const clock = ( hhmm ) => {
			if ( ! isTime( hhmm ) ) {
				return '';
			}
			const [ h, m ] = hhmm.split( ':' ).map( Number );
			return `${ String( h % 12 === 0 ? 12 : h % 12 ).padStart( 2, '0' ) }:${ String( m ).padStart( 2, '0' ) } ${ h >= 12 ? 'PM' : 'AM' }`;
		};

		const formCol = el(
			'div',
			{ className: 'schedule-planner__form-col' },
			attributes.showBadge !== false &&
				text( 'badge', 'span', 'badge schedule-planner__badge', __( 'Badge…', 'puppy' ) ),
			attributes.showHeading !== false &&
				text( 'heading', headingTag, 'schedule-planner__title', __( 'Tiêu đề…', 'puppy' ), [ 'core/italic' ] ),
			attributes.showDescription !== false &&
				text( 'description', 'p', 'schedule-planner__desc', __( 'Mô tả…', 'puppy' ), [ 'core/bold', 'core/italic', 'core/link' ] ),
			el(
				'div',
				{ className: 'schedule-planner__form' },
				el(
					'div',
					{ className: 'field-grid' },
					field( 'ageLabel', ageLabel( attributes.defaultAge ), true ),
					field( 'mealsLabel', mealLabel( attributes.defaultMeals ), true ),
					field( 'wakeLabel', clock( attributes.defaultWake ), false ),
					field( 'bedLabel', clock( attributes.defaultBed ), false )
				),
				el(
					'div',
					{ className: 'btn btn-primary btn-md schedule-planner__submit' },
					text( 'buttonText', 'span', '', __( 'Text nút…', 'puppy' ) )
				)
			),
			attributes.showNote !== false &&
				text( 'note', 'p', 'schedule-planner__note', __( 'Ghi chú…', 'puppy' ), [ 'core/bold', 'core/italic' ] )
		);

		/* ---------- Cột kết quả ---------- */

		const rows = items.map( ( item, index ) =>
			el(
				'li',
				{ key: index, className: 'schedule-planner__row' },
				el( RichText, {
					tagName: 'span',
					className: 'schedule-planner__time',
					value: item.time,
					onChange: ( value ) => setItems( updateAt( items, index, { time: value } ) ),
					placeholder: '00:00 AM',
					allowedFormats: [],
				} ),
				el( RichText, {
					tagName: 'span',
					className: 'schedule-planner__text',
					value: item.text,
					onChange: ( value ) => setItems( updateAt( items, index, { text: value } ) ),
					placeholder: __( 'Việc cần làm…', 'puppy' ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} ),
				el( RichText, {
					tagName: 'span',
					className: 'schedule-planner__tag',
					value: item.tag,
					onChange: ( value ) => setItems( updateAt( items, index, { tag: value } ) ),
					placeholder: __( 'Nhãn…', 'puppy' ),
					allowedFormats: [],
				} ),
				isSelected &&
					el(
						'div',
						{ className: 'schedule-planner__row-tools' },
						el( Button, {
							icon: 'arrow-up-alt2',
							size: 'small',
							label: __( 'Lên trên', 'puppy' ),
							disabled: index === 0,
							onClick: () => setItems( move( items, index, index - 1 ) ),
						} ),
						el( Button, {
							icon: 'arrow-down-alt2',
							size: 'small',
							label: __( 'Xuống dưới', 'puppy' ),
							disabled: index === items.length - 1,
							onClick: () => setItems( move( items, index, index + 1 ) ),
						} ),
						el( Button, {
							icon: 'trash',
							size: 'small',
							isDestructive: true,
							label: __( 'Xóa mốc giờ', 'puppy' ),
							onClick: () => setItems( removeAt( items, index ) ),
						} )
					)
			)
		);

		const resultCol = el(
			'div',
			{ className: 'schedule-planner__result-col' },
			el(
				'div',
				{ className: 'schedule-planner__result-head' },
				text( 'resultTitle', resultTag, 'schedule-planner__result-title', __( 'Tiêu đề danh sách…', 'puppy' ) ),
				attributes.showResultBadge !== false &&
					text( 'resultBadge', 'span', 'badge schedule-planner__result-badge', __( 'Badge…', 'puppy' ) )
			),
			attributes.showCallout !== false &&
				el(
					'p',
					{ className: 'schedule-planner__callout' },
					text( 'calloutLabel', 'strong', '', __( 'Nhãn…', 'puppy' ) ),
					' ',
					text( 'calloutText', 'span', '', __( 'Nội dung lưu ý…', 'puppy' ), [ 'core/bold', 'core/italic' ] )
				),
			el( 'ol', { className: 'schedule-planner__list' }, rows ),
			isSelected &&
				items.length < MAX_ITEMS &&
				el(
					'div',
					{ className: 'schedule-planner__add' },
					el( Button, { variant: 'secondary', size: 'small', icon: 'plus', onClick: addItem }, __( 'Thêm mốc giờ', 'puppy' ) )
				)
		);

		return el(
			Fragment,
			null,
			inspector,
			el(
				'section',
				blockProps,
				el( 'div', { className: 'site-container' }, el( 'div', { className: 'schedule-planner__card' }, formCol, resultCol ) )
			)
		);
	}

	registerBlockType( 'puppy/schedule-planner', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
