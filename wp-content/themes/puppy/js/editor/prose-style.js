/**
 * Editor: block style "Nội dung bài viết" (is-style-prose, inc/prose-style.php) — Group / Column
 * nhận thêm class `prose` để preview giống frontend (style .prose của bài viết). JS thuần, không cần build.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement: el } = wp.element;

	const BLOCKS = [ 'core/group', 'core/column' ];

	const withProseClass = createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			const className = props.attributes.className || '';

			if ( ! BLOCKS.includes( props.name ) || ! /(^|\s)is-style-prose(\s|$)/.test( className ) ) {
				return el( BlockListBlock, props );
			}

			return el( BlockListBlock, { ...props, className: [ props.className, 'prose' ].filter( Boolean ).join( ' ' ) } );
		},
		'puppyProseStyleClass'
	);

	addFilter( 'editor.BlockListBlock', 'puppy/prose-style-class', withProseClass );
} )( window.wp );
