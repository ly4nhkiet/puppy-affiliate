/**
 * Legacy block puppy/schedule-planner — editor.
 *
 * The block used to live in the puppy theme. It is kept (hidden from the inserter) so existing
 * content keeps working; the plugin renders it with the "checkpoints" layout. Editing its texts
 * is no longer possible: replace it with "Puppy Schedule Form" + a Schedule Form.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps } = wp.blockEditor;
	const { Notice } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	registerBlockType( 'puppy/schedule-planner', {
		edit( { attributes } ) {
			return el(
				'div',
				useBlockProps(),
				el(
					Notice,
					{ status: 'warning', isDismissible: false },
					__(
						'Legacy “Puppy Daily Schedule” block: it still shows on the site, but its texts can no longer be edited here. Create a form in Puppy Schedule → Schedule Forms (layout “Checkpoints”) and replace this block with “Puppy Schedule Form”.',
						'puppy-potty-schedule'
					)
				),
				el(
					'div',
					{ style: { pointerEvents: 'none' } },
					el( ServerSideRender, { block: 'puppy/schedule-planner', attributes, httpMethod: 'POST' } )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
