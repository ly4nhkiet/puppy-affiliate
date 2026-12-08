/**
 * Admin: builder field của form (Forms → Sửa form, meta box "Field của form" — inc/forms/admin.php).
 *
 * Danh sách field lưu dạng JSON trong <textarea name="puppy_form_fields_json"> (ẩn);
 * mọi thao tác (thêm, xóa, sửa, lên / xuống) ghi lại JSON. PHP làm sạch khi lưu
 * (puppy_form_sanitize_fields). JS thuần, không cần build.
 */
( function () {
	const root = document.querySelector( '[data-form-builder]' );
	const config = window.puppyFormBuilder;

	if ( ! root || ! config ) {
		return;
	}

	const list = root.querySelector( '[data-fb-list]' );
	const store = root.querySelector( '[data-fb-json]' );
	const s = config.strings;
	const CHOICE_TYPES = [ 'select', 'radio', 'checkbox' ];

	let fields = [];
	try {
		fields = JSON.parse( store.value || '[]' ) || [];
	} catch ( e ) {
		fields = [];
	}

	const open = new Set();
	let uid = 0;

	const save = () => {
		store.value = JSON.stringify( fields );
	};

	const el = ( tag, attrs = {}, children = [] ) => {
		const node = document.createElement( tag );
		Object.entries( attrs ).forEach( ( [ key, value ] ) => {
			if ( key === 'text' ) {
				node.textContent = value;
			} else if ( key.startsWith( 'on' ) ) {
				node.addEventListener( key.slice( 2 ), value );
			} else if ( value === true ) {
				node.setAttribute( key, '' );
			} else if ( value !== false && value !== undefined && value !== null ) {
				node.setAttribute( key, value );
			}
		} );
		( Array.isArray( children ) ? children : [ children ] ).forEach( ( child ) => child && node.append( child ) );
		return node;
	};

	const row = ( label, control, help ) => {
		const id = control.id || `puppy-fb-${ ++uid }`;
		control.id = id;
		return el( 'div', { class: 'puppy-fb__row' }, [
			el( 'label', { for: id, text: label } ),
			control,
			help ? el( 'p', { class: 'description', text: help } ) : null,
		] );
	};

	const update = ( index, patch, rerender = false ) => {
		Object.assign( fields[ index ], patch ); // giữ nguyên object để trạng thái mở / đóng (Set open) không mất
		save();
		if ( rerender ) {
			render();
		} else {
			const head = list.children[ index ]?.querySelector( '[data-fb-title]' );
			if ( head ) {
				head.replaceChildren( ...summary( fields[ index ] ) );
			}
		}
	};

	const summary = ( field ) => [
		el( 'strong', { text: field.label || s.newField } ),
		el( 'span', { class: 'puppy-fb__meta', text: ` — ${ config.types[ field.type ] || field.type }${ field.required ? ` · ${ s.reqMark }` : '' }` } ),
	];

	const move = ( from, to ) => {
		if ( to < 0 || to >= fields.length ) {
			return;
		}
		const [ item ] = fields.splice( from, 1 );
		fields.splice( to, 0, item );
		save();
		render();
	};

	function renderItem( field, index ) {
		const isOpen = open.has( field );
		const bodyId = `puppy-fb-body-${ index }`;

		const typeSelect = el(
			'select',
			{ onchange: ( e ) => update( index, { type: e.target.value }, true ) },
			Object.entries( config.types ).map( ( [ value, label ] ) => el( 'option', { value, selected: value === field.type, text: label } ) )
		);

		const text = ( key, attrs = {} ) =>
			el( 'input', {
				type: 'text',
				class: 'widefat',
				value: field[ key ] || '',
				oninput: ( e ) => update( index, { [ key ]: e.target.value } ),
				...attrs,
			} );

		const body = el( 'div', { class: 'puppy-fb__body', id: bodyId, hidden: ! isOpen }, [
			row( s.type, typeSelect ),
			row( s.label, text( 'label' ) ),
			row( s.key, text( 'key', { class: 'widefat code', pattern: '[a-z0-9_]*' } ), s.keyHelp ),
			field.type === 'radio' || ( field.type === 'checkbox' && ! ( field.options || [] ).length )
				? null
				: row( s.placeholder, text( 'placeholder' ) ),
			CHOICE_TYPES.includes( field.type )
				? row(
					s.options,
					el( 'textarea', {
						class: 'widefat',
						rows: 4,
						oninput: ( e ) => update( index, { options: e.target.value.split( '\n' ) } ),
						text: ( field.options || [] ).join( '\n' ),
					} )
				)
				: null,
			row( s.help, text( 'help' ) ),
			row(
				s.width,
				el(
					'select',
					{ onchange: ( e ) => update( index, { width: e.target.value } ) },
					[
						el( 'option', { value: 'full', selected: field.width !== 'half', text: s.full } ),
						el( 'option', { value: 'half', selected: field.width === 'half', text: s.half } ),
					]
				)
			),
			el( 'label', { class: 'puppy-fb__check' }, [
				el( 'input', {
					type: 'checkbox',
					checked: !! field.required,
					onchange: ( e ) => update( index, { required: e.target.checked } ),
				} ),
				' ' + s.required,
			] ),
		] );

		const toggle = el(
			'button',
			{
				type: 'button',
				class: 'puppy-fb__toggle',
				'aria-expanded': isOpen ? 'true' : 'false',
				'aria-controls': bodyId,
				onclick: () => {
					if ( open.has( field ) ) {
						open.delete( field );
					} else {
						open.add( field );
					}
					render();
				},
			},
			el( 'span', { 'data-fb-title': true }, summary( field ) )
		);

		const tools = el( 'span', { class: 'puppy-fb__tools' }, [
			el( 'button', { type: 'button', class: 'button button-small', disabled: index === 0, 'aria-label': `${ s.up }: ${ field.label }`, text: '↑', onclick: () => move( index, index - 1 ) } ),
			el( 'button', { type: 'button', class: 'button button-small', disabled: index === fields.length - 1, 'aria-label': `${ s.down }: ${ field.label }`, text: '↓', onclick: () => move( index, index + 1 ) } ),
			el( 'button', {
				type: 'button',
				class: 'button button-small button-link-delete',
				text: s.remove,
				onclick: () => {
					if ( window.confirm( s.confirm ) ) {
						fields.splice( index, 1 );
						save();
						render();
					}
				},
			} ),
		] );

		return el( 'li', { class: 'puppy-fb__item' + ( isOpen ? ' is-open' : '' ) }, [
			el( 'div', { class: 'puppy-fb__head' }, [ toggle, tools ] ),
			body,
		] );
	}

	function render() {
		list.replaceChildren(
			...( fields.length ? fields.map( renderItem ) : [ el( 'li', { class: 'puppy-fb__empty', text: s.empty } ) ] )
		);
	}

	root.querySelector( '[data-fb-add]' ).addEventListener( 'click', () => {
		const field = { key: '', type: 'text', label: s.newField, required: false, width: 'full', options: [] };
		fields.push( field );
		open.add( field );
		save();
		render();
		list.lastElementChild?.querySelector( '.puppy-fb__body input[type="text"]' )?.focus();
	} );

	save();
	render();
} )();
