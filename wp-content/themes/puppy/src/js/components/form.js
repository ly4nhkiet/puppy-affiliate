/**
 * Form builder của theme (template-parts/components/form.php, inc/forms/).
 *
 * [data-puppy-form]: chặn submit thường, gửi FormData tới admin-ajax.php (data-ajax-url).
 * - Lỗi (422): đánh dấu từng field (.has-error, aria-invalid, aria-describedby → .field__error)
 *   + error box "Quick fix needed" (role="alert") liệt kê lỗi, link tới field; focus error box.
 * - Thành công: hiện thông báo (role="status"), xóa nội dung form.
 * - Lỗi mạng / phiên hết hạn: error box với thông báo chung.
 * Không có JS: form POST tới admin-post.php, PHP render lại trạng thái.
 */

function setFieldError( form, wrapper, message ) {
	const error = wrapper.querySelector( '[data-field-error]' );
	const controls = wrapper.querySelectorAll( 'input, select, textarea' );
	const target = wrapper.tagName === 'FIELDSET' ? [ wrapper ] : controls;

	wrapper.classList.toggle( 'has-error', !! message );

	if ( error ) {
		error.textContent = message || '';
		error.hidden = ! message;
	}

	controls.forEach( ( control ) => {
		if ( message ) {
			control.setAttribute( 'aria-invalid', 'true' );
		} else {
			control.removeAttribute( 'aria-invalid' );
		}
	} );

	target.forEach( ( el ) => {
		const ids = ( el.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( ( id ) => id && id !== error?.id );
		if ( message && error ) {
			ids.push( error.id );
		}
		if ( ids.length ) {
			el.setAttribute( 'aria-describedby', ids.join( ' ' ) );
		} else {
			el.removeAttribute( 'aria-describedby' );
		}
	} );
}

function showErrors( form, title, errors ) {
	const box = form.querySelector( '[data-form-errors]' );
	const list = form.querySelector( '[data-form-errors-list]' );
	const heading = form.querySelector( '[data-form-errors-title]' );

	form.querySelectorAll( '[data-field]' ).forEach( ( wrapper ) => {
		setFieldError( form, wrapper, errors[ wrapper.dataset.field ] || '' );
	} );

	if ( ! box ) {
		return;
	}

	heading.textContent = title;
	list.replaceChildren();

	form.querySelectorAll( '[data-field]' ).forEach( ( wrapper ) => {
		const message = errors[ wrapper.dataset.field ];
		if ( ! message ) {
			return;
		}
		const control = wrapper.querySelector( 'input, select, textarea' );
		const item = document.createElement( 'li' );
		const link = document.createElement( 'a' );
		link.href = `#${ control ? control.id : '' }`;
		link.textContent = message;
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			control?.focus();
		} );
		item.append( link );
		list.append( item );
	} );

	list.hidden = ! list.children.length;
	box.hidden = false;
	box.setAttribute( 'role', 'alert' );
	box.focus();
}

function clearStatus( form ) {
	const box = form.querySelector( '[data-form-errors]' );
	const success = form.querySelector( '[data-form-success]' );

	if ( box ) {
		box.hidden = true;
		box.removeAttribute( 'role' );
	}
	if ( success ) {
		success.hidden = true;
	}
}

function initForm( form ) {
	const button = form.querySelector( 'button[type="submit"]' );
	const ajaxUrl = form.dataset.ajaxUrl;

	if ( ! ajaxUrl || ! button ) {
		return;
	}

	// Xóa lỗi của field khi người dùng sửa.
	form.addEventListener( 'input', ( event ) => {
		const wrapper = event.target.closest( '[data-field]' );
		if ( wrapper && wrapper.classList.contains( 'has-error' ) ) {
			setFieldError( form, wrapper, '' );
		}
	} );

	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();

		if ( form.getAttribute( 'aria-busy' ) === 'true' ) {
			return;
		}

		const label = button.innerHTML;
		form.setAttribute( 'aria-busy', 'true' );
		button.disabled = true;
		button.textContent = form.dataset.sendingText || '…';
		clearStatus( form );

		try {
			const response = await fetch( ajaxUrl, {
				method: 'POST',
				body: new FormData( form ),
				credentials: 'same-origin',
			} );
			const json = await response.json().catch( () => null );

			if ( json && json.success ) {
				const success = form.querySelector( '[data-form-success]' );
				const text = form.querySelector( '[data-form-success-text]' );
				if ( text && json.data?.message ) {
					text.textContent = json.data.message;
				}
				form.reset();
				form.querySelectorAll( '[data-field]' ).forEach( ( wrapper ) => setFieldError( form, wrapper, '' ) );
				if ( success ) {
					success.hidden = false;
					success.setAttribute( 'tabindex', '-1' );
					success.focus();
				}
			} else {
				const data = ( json && json.data ) || {};
				const errors = data.errors && typeof data.errors === 'object' ? data.errors : {};
				const title = Object.keys( errors ).length
					? form.dataset.errorTitle
					: data.message || form.dataset.networkError;
				showErrors( form, title, errors );
			}
		} catch ( error ) {
			showErrors( form, form.dataset.networkError, {} );
		} finally {
			form.removeAttribute( 'aria-busy' );
			button.disabled = false;
			button.innerHTML = label;
		}
	} );
}

export function initForms() {
	document.querySelectorAll( '[data-puppy-form]' ).forEach( initForm );
}
