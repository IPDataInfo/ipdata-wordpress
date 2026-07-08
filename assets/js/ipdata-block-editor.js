/**
 * Editor registration for the `ipdata/geo` block.
 *
 * Vanilla JS (wp.blocks / wp.element / wp.blockEditor / wp.components /
 * wp.serverSideRender) -- no JSX or build tooling required. The block is
 * rendered server-side (see includes/class-ipdata-block.php), so the
 * editor preview simply reuses ServerSideRender.
 */
( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;
	var ServerSideRender = serverSideRender;

	blocks.registerBlockType( 'ipdata/geo', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return el(
				element.Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'IPData.info Display Options', 'ipdatainfo' ) },
						el( ToggleControl, {
							label: __( 'Show country', 'ipdatainfo' ),
							checked: !! attributes.showCountry,
							onChange: function ( value ) {
								setAttributes( { showCountry: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show city', 'ipdatainfo' ),
							checked: !! attributes.showCity,
							onChange: function ( value ) {
								setAttributes( { showCity: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show flag emoji', 'ipdatainfo' ),
							checked: !! attributes.showFlag,
							onChange: function ( value ) {
								setAttributes( { showFlag: value } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show security badges (proxy/VPN/Tor/hosting)', 'ipdatainfo' ),
							checked: !! attributes.showSecurity,
							onChange: function ( value ) {
								setAttributes( { showSecurity: value } );
							},
						} )
					)
				),
				el( ServerSideRender, {
					block: 'ipdata/geo',
					attributes: attributes,
				} )
			);
		},
		save: function () {
			// Server-rendered block: nothing is saved into post_content markup.
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.i18n
);
