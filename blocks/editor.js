/* Editor side of the Report a Place block: the form previewed from the server, wording in the sidebar. */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, ToggleControl, RangeControl, Placeholder, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const fields = [
		[ 'placeLabel', __( 'Place question', 'spotsend' ) ],
		[ 'placePlaceholder', __( 'Place example text', 'spotsend' ) ],
		[ 'placeHelp', __( 'Place hint', 'spotsend' ) ],
		[ 'locateLabel', __( 'Location button', 'spotsend' ) ],
		[ 'pickLabel', __( 'Map button', 'spotsend' ) ],
		[ 'mapHelp', __( 'Map hint', 'spotsend' ) ],
		[ 'categoriesLabel', __( 'Categories question', 'spotsend' ) ],
		[ 'descriptionLabel', __( 'Description question', 'spotsend' ) ],
		[ 'descriptionPlaceholder', __( 'Description example text', 'spotsend' ) ],
		[ 'descriptionHelp', __( 'Description hint', 'spotsend' ) ],
		[ 'photoLabel', __( 'Photos question', 'spotsend' ) ],
		[ 'reporterLabel', __( 'Name question', 'spotsend' ) ],
		[ 'reporterHelp', __( 'Name hint', 'spotsend' ) ],
		[ 'emailLabel', __( 'Email question', 'spotsend' ) ],
		[ 'emailHelp', __( 'Email hint', 'spotsend' ) ],
		[ 'submitLabel', __( 'Send button', 'spotsend' ) ],
		[ 'successMessage', __( 'Message after sending', 'spotsend' ) ],
		[ 'sendingMessage', __( 'Message while sending', 'spotsend' ) ],
		[ 'failedMessage', __( 'Message when sending fails', 'spotsend' ) ],
		[ 'locatingMessage', __( 'Message while finding the location', 'spotsend' ) ],
		[ 'locatedMessage', __( 'Message when the location is found', 'spotsend' ) ],
		[ 'noLocateMessage', __( 'Message when the location is not found', 'spotsend' ) ],
		[ 'pickedMessage', __( 'Message when a point is chosen on the map', 'spotsend' ) ],
	];

	registerBlockType( 'spotsend/form', {
		edit( { attributes: a, setAttributes: set } ) {
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Fields', 'spotsend' ) },
						el( ToggleControl, { label: __( 'Ask for photos', 'spotsend' ), checked: a.showPhoto, onChange: ( showPhoto ) => set( { showPhoto } ) } ),
						el( ToggleControl, { label: __( 'Ask for a name', 'spotsend' ), checked: a.showReporter, onChange: ( showReporter ) => set( { showReporter } ) } ),
						el( ToggleControl, {
							label: __( 'Ask for an email address', 'spotsend' ),
							help: __( 'Visitors who give one get a confirmation, set under Reports → Settings.', 'spotsend' ),
							checked: a.showEmail,
							onChange: ( showEmail ) => set( { showEmail } ),
						} ),
						el( 'p', { className: 'components-base-control__help' }, __( 'Categories, the recipient and limits are under Reports → Settings.', 'spotsend' ) )
					),
					el(
						PanelBody,
						{ title: __( 'Wording', 'spotsend' ), initialOpen: false },
						el( 'p', { className: 'components-base-control__help' }, __( 'Leave a field empty to use the default text.', 'spotsend' ) ),
						fields.map( ( [ key, label ] ) =>
							el( key.endsWith( 'Message' ) ? TextareaControl : TextControl, {
								key,
								label,
								value: a[ key ],
								onChange: ( value ) => set( { [ key ]: value } ),
							} )
						)
					)
				),
				el( 'div', useBlockProps(), el( Disabled, null, el( ServerSideRender, { block: 'spotsend/form', attributes: a } ) ) )
			);
		},
		save: () => null,
	} );

	// The map draws on the site only; the editor shows what it will hold.
	registerBlockType( 'spotsend/map', {
		edit( { attributes: a, setAttributes: set } ) {
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Map', 'spotsend' ) },
						el( RangeControl, { label: __( 'Height (px)', 'spotsend' ), min: 200, max: 1000, step: 10, value: a.height, onChange: ( height ) => set( { height } ) } ),
						el( ToggleControl, { label: __( 'Show photos', 'spotsend' ), help: __( 'The first photo sent with a report appears in its popup.', 'spotsend' ), checked: a.showPhoto, onChange: ( showPhoto ) => set( { showPhoto } ) } ),
						el( TextControl, { label: __( 'Map description for screen readers', 'spotsend' ), value: a.label, onChange: ( label ) => set( { label } ) } )
					)
				),
				el(
					'div',
					useBlockProps(),
					el( Placeholder, {
						icon: 'location-alt',
						label: __( 'Resolved Reports Map', 'spotsend' ),
						instructions: __( 'Resolved reports that have coordinates are shown here on the site, with the place, its categories and the day it was resolved. The description and who sent it stay private.', 'spotsend' ),
					} )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
