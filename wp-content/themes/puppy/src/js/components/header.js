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

export function initHeader() {
	const header = document.querySelector( '[data-site-header]' );

	if ( ! header ) {
		return;
	}

	initStickyState( header );
	initMobileMenu( header );
}
