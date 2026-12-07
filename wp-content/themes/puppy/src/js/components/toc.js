/**
 * Mục lục bài viết (template-parts/components/toc.php).
 *
 * - Dưới lg: gắn .is-collapsible, nút tiêu đề (data-toc-toggle) mở / đóng danh sách; bấm một mục thì đóng lại.
 * - Đánh dấu mục ứng với heading đang đọc bằng aria-current="location" (heading cuối cùng đã cuộn qua
 *   mép trên vùng đọc).
 * Cuộn mượt tới heading: CSS scroll-behavior (tắt khi prefers-reduced-motion); bù header sticky bằng scroll-margin-top.
 */

export function initToc() {
	document.querySelectorAll( '[data-toc]' ).forEach( setup );
}

function setup( toc ) {
	const toggle = toc.querySelector( '[data-toc-toggle]' );
	const links = Array.from( toc.querySelectorAll( 'a[href^="#"]' ) );
	const targets = links
		.map( ( link ) => document.getElementById( decodeURIComponent( link.hash.slice( 1 ) ) ) )
		.filter( Boolean );

	if ( toggle ) {
		toc.classList.add( 'is-collapsible' );
		toggle.addEventListener( 'click', () => setOpen( toc, toggle, toggle.getAttribute( 'aria-expanded' ) !== 'true' ) );
		links.forEach( ( link ) => link.addEventListener( 'click', () => setOpen( toc, toggle, false ) ) );
	}

	if ( ! targets.length ) {
		return;
	}

	let ticking = false;
	const update = () => {
		ticking = false;
		// Mép trên vùng đọc: dưới header sticky một chút.
		const line = window.innerHeight * 0.25;
		let current = null;

		targets.forEach( ( target ) => {
			if ( target.getBoundingClientRect().top - line <= 0 ) {
				current = target;
			}
		} );

		// Cuộn hết trang → mục cuối.
		if ( window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2 ) {
			current = targets[ targets.length - 1 ];
		}

		links.forEach( ( link ) => {
			const active = current && decodeURIComponent( link.hash.slice( 1 ) ) === current.id;
			if ( active ) {
				link.setAttribute( 'aria-current', 'location' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
	};

	const onScroll = () => {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	};

	window.addEventListener( 'scroll', onScroll, { passive: true } );
	window.addEventListener( 'resize', onScroll );
	update();
}

function setOpen( toc, toggle, open ) {
	toggle.setAttribute( 'aria-expanded', String( open ) );
	toc.classList.toggle( 'is-open', open );
}
