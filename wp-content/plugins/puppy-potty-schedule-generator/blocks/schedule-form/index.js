/**
 * Block ppsg/schedule-form "Puppy Schedule Form" — editor.
 *
 * Plain JS with the global `wp` (no build step). The block only stores formId; the form itself
 * (layout, defaults, texts) is configured in Puppy Schedule → Schedule Forms.
 * Preview = ServerSideRender of the frontend markup (scripts do not run in the editor).
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl, Placeholder, Spinner, ExternalLink } = wp.components;
	const { useSelect } = wp.data;
	const ServerSideRender = wp.serverSideRender;

	const config = window.ppsgScheduleForm || {};
	const postType = config.postType || 'ppsg_form';

	function useForms() {
		return useSelect(
			( select ) => {
				const query = { per_page: 100, status: 'publish', orderby: 'title', order: 'asc', context: 'view' };
				const core = select( 'core' );
				return {
					forms: core.getEntityRecords( 'postType', postType, query ),
					isLoading: core.isResolving( 'getEntityRecords', [ 'postType', postType, query ] ),
				};
			},
			[]
		);
	}

	function formTitle( form ) {
		const title = form.title && form.title.rendered ? form.title.rendered : '';
		const text = title.replace( /<[^>]*>/g, '' ).trim();
		return text || sprintf( __( '(no title) #%d', 'puppy-potty-schedule' ), form.id );
	}

	function FormSelect( { forms, value, onChange } ) {
		const options = [ { value: 0, label: __( '— Select a form —', 'puppy-potty-schedule' ) } ].concat(
			( forms || [] ).map( ( form ) => ( { value: form.id, label: `${ formTitle( form ) } (#${ form.id })` } ) )
		);

		return el( SelectControl, {
			label: __( 'Schedule form', 'puppy-potty-schedule' ),
			value,
			options,
			onChange: ( next ) => onChange( Number( next ) || 0 ),
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	function Links( { formId } ) {
		if ( ! config.canEdit ) {
			return null;
		}
		return el(
			'p',
			{ style: { display: 'flex', flexWrap: 'wrap', gap: '12px', marginTop: '12px' } },
			formId ? el( ExternalLink, { href: config.editUrl + formId }, __( 'Edit this form', 'puppy-potty-schedule' ) ) : null,
			el( ExternalLink, { href: config.newUrl }, __( 'Create a form', 'puppy-potty-schedule' ) ),
			el( ExternalLink, { href: config.listUrl }, __( 'All forms', 'puppy-potty-schedule' ) )
		);
	}

	function Edit( { attributes, setAttributes } ) {
		const { formId } = attributes;
		const { forms, isLoading } = useForms();
		const blockProps = useBlockProps();
		const setForm = ( value ) => setAttributes( { formId: value } );

		const inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Form', 'puppy-potty-schedule' ) },
				isLoading && ! forms ? el( Spinner ) : el( FormSelect, { forms, value: formId, onChange: setForm } ),
				el( Links, { formId } )
			)
		);

		if ( ! formId ) {
			return el(
				'div',
				blockProps,
				inspector,
				el(
					Placeholder,
					{
						icon: 'clock',
						label: __( 'Puppy Schedule Form', 'puppy-potty-schedule' ),
						instructions:
							forms && ! forms.length
								? __( 'No published schedule form yet. Create one in Puppy Schedule → Schedule Forms.', 'puppy-potty-schedule' )
								: __( 'Pick a form configured in Puppy Schedule → Schedule Forms.', 'puppy-potty-schedule' ),
					},
					isLoading && ! forms ? el( Spinner ) : el( FormSelect, { forms, value: formId, onChange: setForm } ),
					el( Links, { formId } )
				)
			);
		}

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				// Preview only: block clicks inside the rendered form so the block stays selectable.
				el(
					'div',
					{ style: { pointerEvents: 'none' } },
					el( ServerSideRender, { block: 'ppsg/schedule-form', attributes: { formId } } )
				)
			)
		);
	}

	registerBlockType( 'ppsg/schedule-form', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
