/**
 * Editor: Group (core/group) có HTML element = <section> nhận class `block-section`
 * để preview giống frontend (inc/group-section.php). Container canh giữa được giả lập
 * bằng padding trong src/css/editor.css. JS thuần, không cần build.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement: el } = wp.element;

	const withSectionClass = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			if ( props.name !== 'core/group' || props.attributes.tagName !== 'section' ) {
				return el( BlockListBlock, props );
			}

			const className = [ props.className, 'block-section', 'is-group-section' ].filter( Boolean ).join( ' ' );

			return el( BlockListBlock, { ...props, className } );
		},
		'puppyGroupSectionClass'
	);

	addFilter( 'editor.BlockListBlock', 'puppy/group-section-class', withSectionClass );
} )( window.wp );
