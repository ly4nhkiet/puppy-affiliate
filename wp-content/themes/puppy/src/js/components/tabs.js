/**
 * Tabs dùng chung (WAI-ARIA tabs pattern, tự kích hoạt khi di chuyển bằng phím).
 *
 * Markup:
 * <div data-tabs>
 *   <div role="tablist"> <button role="tab" aria-controls="panel-id" aria-selected="true|false"> … </div>
 *   <div role="tabpanel" id="panel-id" [hidden]> … </div>
 * </div>
 *
 * Phím: ↑/↓/←/→ chuyển tab, Home/End về đầu/cuối.
 * Trên màn hình nhỏ (panel nằm dưới danh sách tab), bấm tab sẽ cuộn tới panel nếu panel nằm ngoài màn hình.
 */

function activate( tabs, tab, { focus = false, scroll = false } = {} ) {
	tabs.forEach( ( item ) => {
		const selected = item === tab;
		const panel = document.getElementById( item.getAttribute( 'aria-controls' ) );

		item.setAttribute( 'aria-selected', String( selected ) );
		item.tabIndex = selected ? 0 : -1;

		if ( panel ) {
			panel.hidden = ! selected;
		}
	} );

	if ( focus ) {
		tab.focus();
	}

	if ( scroll ) {
		const panel = document.getElementById( tab.getAttribute( 'aria-controls' ) );
		const tabRect = tab.getBoundingClientRect();
		const panelRect = panel && panel.getBoundingClientRect();

		// Panel nằm dưới tab (layout xếp dọc) và chưa thấy được đầu panel → cuộn tới.
		if ( panelRect && panelRect.top > tabRect.bottom && panelRect.top > window.innerHeight * 0.75 ) {
			const reduceMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			panel.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' } );
		}
	}
}

function initTabGroup( root ) {
	const tabs = Array.from( root.querySelectorAll( '[role="tab"]' ) );

	if ( ! tabs.length ) {
		return;
	}

	tabs.forEach( ( tab, index ) => {
		tab.addEventListener( 'click', () => activate( tabs, tab, { scroll: true } ) );

		tab.addEventListener( 'keydown', ( event ) => {
			const keys = {
				ArrowDown: index + 1,
				ArrowRight: index + 1,
				ArrowUp: index - 1,
				ArrowLeft: index - 1,
				Home: 0,
				End: tabs.length - 1,
			};

			if ( ! ( event.key in keys ) ) {
				return;
			}

			event.preventDefault();
			const next = ( keys[ event.key ] + tabs.length ) % tabs.length;
			activate( tabs, tabs[ next ], { focus: true } );
		} );
	} );
}

export function initTabs() {
	document.querySelectorAll( '[data-tabs]' ).forEach( initTabGroup );
}
