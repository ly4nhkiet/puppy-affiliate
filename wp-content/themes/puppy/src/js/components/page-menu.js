/**
 * Block puppy/page-menu (template-parts/components/page-menu.php).
 *
 * Mobile / cửa sổ hẹp (< md, hàng tab cuộn ngang):
 * - Khi tải trang: cuộn mục hiện tại (aria-current="page") vào giữa tầm nhìn.
 * - Bọc danh sách trong .page-menu__scroller, thêm nút ‹ › (chỉ hiện với chuột — CSS
 *   `(hover: hover) and (pointer: fine)`) và mép mờ báo còn mục bị khuất; đặt
 *   data-overflow-start / data-overflow-end trên scroller theo vị trí cuộn.
 *   Nút là phần hỗ trợ chuột: aria-hidden + tabindex="-1" (bàn phím đã Tab qua từng link, trình
 *   duyệt tự cuộn theo; màn hình cảm ứng vuốt ngang).
 * Desktop (md+) danh sách dọc: CSS ẩn nút / mép mờ, JS không cần làm gì thêm.
 */

const CHEVRON =
	'<svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 3l5 5-5 5"/></svg>';

function createArrow( direction ) {
	const button = document.createElement( 'button' );
	button.type = 'button';
	button.className = `page-menu__arrow page-menu__arrow--${ direction }`;
	button.tabIndex = -1;
	button.setAttribute( 'aria-hidden', 'true' );
	button.innerHTML = CHEVRON;
	return button;
}

function initMenu( menu ) {
	const list = menu.querySelector( '.page-menu__list' );

	if ( ! list ) {
		return;
	}

	const scroller = document.createElement( 'div' );
	scroller.className = 'page-menu__scroller';
	list.before( scroller );
	scroller.append( list );

	const prev = createArrow( 'prev' );
	const next = createArrow( 'next' );
	scroller.append( prev, next );

	const update = () => {
		const max = list.scrollWidth - list.clientWidth;
		const start = list.scrollLeft > 1;
		const end = max > 1 && list.scrollLeft < max - 1;

		scroller.toggleAttribute( 'data-overflow-start', start );
		scroller.toggleAttribute( 'data-overflow-end', end );
	};

	const step = ( direction ) => {
		list.scrollBy( { left: direction * Math.max( 120, list.clientWidth * 0.7 ), behavior: 'smooth' } );
	};

	prev.addEventListener( 'click', () => step( -1 ) );
	next.addEventListener( 'click', () => step( 1 ) );
	list.addEventListener( 'scroll', update, { passive: true } );

	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( update ).observe( list );
	} else {
		window.addEventListener( 'resize', update );
	}

	// Mục hiện tại vào giữa tầm nhìn khi đang ở dạng cuộn ngang.
	const current = list.querySelector( '[aria-current="page"]' );
	if ( current && list.scrollWidth > list.clientWidth ) {
		const offset = current.offsetLeft - ( list.clientWidth - current.offsetWidth ) / 2;
		list.scrollLeft = Math.max( 0, offset );
	}

	update();
}

export function initPageMenu() {
	document.querySelectorAll( '[data-page-menu]' ).forEach( initMenu );
}
