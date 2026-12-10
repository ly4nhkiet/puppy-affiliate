/**
 * Site header: trạng thái sticky khi cuộn và menu mobile.
 *
 * Markup: header.php (data-site-header, data-menu-toggle, aria-controls → #site-navigation).
 */

const DESKTOP_QUERY = '(min-width: 64rem)';

function initStickyState( header ) {
	let ticking = false;

	const update = () => {
		header.classList.toggle( 'is-scrolled', window.scrollY > 4 );
		ticking = false;
	};

	window.addEventListener(
		'scroll',
		() => {
			if ( ! ticking ) {
				window.requestAnimationFrame( update );
				ticking = true;
			}
		},
		{ passive: true }
	);

	update();
}

function initMobileMenu( header ) {
	const toggle = header.querySelector( '[data-menu-toggle]' );
	const nav = toggle && document.getElementById( toggle.getAttribute( 'aria-controls' ) );

	if ( ! toggle || ! nav ) {
		return;
	}

	const desktop = window.matchMedia( DESKTOP_QUERY );

	const setOpen = ( open ) => {
		nav.classList.toggle( 'is-open', open );
		toggle.setAttribute( 'aria-expanded', String( open ) );
		header.classList.toggle( 'is-menu-open', open );
	};

	const isOpen = () => toggle.getAttribute( 'aria-expanded' ) === 'true';

	toggle.addEventListener( 'click', () => setOpen( ! isOpen() ) );

	// Đóng bằng phím Escape, trả focus về nút.
	document.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && isOpen() ) {
			setOpen( false );
			toggle.focus();
		}
	} );

	// Đóng khi click ra ngoài header.
	document.addEventListener( 'click', ( event ) => {
		if ( isOpen() && ! header.contains( event.target ) ) {
			setOpen( false );
		}
	} );

	// Đóng khi chuyển sang desktop.
	desktop.addEventListener( 'change', ( event ) => {
		if ( event.matches ) {
			setOpen( false );
		}
	} );
}

/**
 * Mobile / tablet: nút "+" mở / đóng menu con của mục cấp 1 (mặc định đóng).
 * Nút do JS thêm nên không có JS thì menu con vẫn hiện đủ.
 */
function initSubmenuToggles( header ) {
	const nav = header.querySelector( '.site-nav' );
	const items = nav ? nav.querySelectorAll( '.site-nav__menu > .menu-item-has-children:not(.menu-item--small)' ) : [];
	const labelTemplate = ( nav && nav.dataset.subToggleLabel ) || 'Show submenu: %s';

	items.forEach( ( item, index ) => {
		const link = item.querySelector( ':scope > a' );
		const submenu = item.querySelector( ':scope > .sub-menu' );

		// Bỏ qua khi mọi mục con đều "chỉ desktop" (không có gì để mở trên mobile).
		const mobileChildren = submenu
			? submenu.querySelectorAll( ':scope > li:not(.menu-item--desktop-only):not(.site-nav__view-all)' )
			: [];

		if ( ! link || ! submenu || ! mobileChildren.length ) {
			return;
		}

		if ( ! submenu.id ) {
			submenu.id = `site-nav-submenu-${ index + 1 }`;
		}

		const label = ( link.querySelector( '.site-nav__label' ) || link ).textContent.trim();
		const button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'site-nav__sub-toggle';
		button.setAttribute( 'aria-expanded', 'false' );
		button.setAttribute( 'aria-controls', submenu.id );
		button.setAttribute( 'aria-label', labelTemplate.replace( '%s', label ) );
		button.innerHTML =
			'<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true" focusable="false">' +
			'<circle cx="10" cy="10" r="9" class="site-nav__sub-toggle-ring" />' +
			'<path d="M6.5 10h7" /><path d="M10 6.5v7" class="site-nav__sub-toggle-v" />' +
			'</svg>';

		const setSubOpen = ( open ) => {
			button.setAttribute( 'aria-expanded', String( open ) );
			item.classList.toggle( 'is-sub-open', open );
		};

		button.addEventListener( 'click', () => {
			setSubOpen( button.getAttribute( 'aria-expanded' ) !== 'true' );
		} );

		// Trang đang xem là một mục con → mở sẵn menu con của mục cha.
		setSubOpen(
			!! submenu.querySelector(
				'.current-menu-item, .current-menu-ancestor, .current-menu-parent, a[aria-current="page"]'
			)
		);

		item.classList.add( 'has-sub-toggle' );
		link.after( button );
	} );
}

export function initHeader() {
	const header = document.querySelector( '[data-site-header]' );

	if ( ! header ) {
		return;
	}

	initStickyState( header );
	initMobileMenu( header );
	initSubmenuToggles( header );
}
