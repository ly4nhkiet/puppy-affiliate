/**
 * Schedule Form edit screen: show only the settings used by the selected layout.
 * Elements carry data-ppsg-layouts="checkpoints compact …" (empty = every layout).
 */
( function () {
	const root = document.querySelector( '[data-ppsg-form-config]' );
	const select = root && root.querySelector( '[data-ppsg-layout-select]' );

	if ( select ) {
		const sync = () => {
			root.querySelectorAll( '[data-ppsg-layouts]' ).forEach( ( el ) => {
				const layouts = el.getAttribute( 'data-ppsg-layouts' ).split( ' ' ).filter( Boolean );
				el.hidden = layouts.length > 0 && ! layouts.includes( select.value );
			} );
		};
		select.addEventListener( 'change', sync );
		sync();
	}

	document.querySelectorAll( '[data-ppsg-select-on-focus]' ).forEach( ( input ) => {
		input.addEventListener( 'focus', () => input.select() );
	} );
} )();
