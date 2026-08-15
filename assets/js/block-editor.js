/**
 * Block Editor JavaScript for Post Visibility Control.
 *
 * Registers a panel in the Summary section of the document sidebar
 * using the official PluginPostStatusInfo API.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

( function( wp, config ) {
	'use strict';

	if ( ! wp || ! config ) {
		return;
	}

	// Prefer the wp.editor slot (WP 6.6+); fall back to wp.editPost on older versions.
	var slotPackage = ( wp.editor && wp.editor.PluginPostStatusInfo ) ? wp.editor : wp.editPost;

	if ( ! wp.plugins || ! slotPackage || ! slotPackage.PluginPostStatusInfo ) {
		return;
	}

	var el                   = wp.element.createElement;
	var PluginPostStatusInfo = slotPackage.PluginPostStatusInfo;
	var RadioControl         = wp.components.RadioControl;
	var compose              = wp.compose.compose;
	var withSelect           = wp.data.withSelect;
	var withDispatch         = wp.data.withDispatch;

	var radioOptions = Object.keys( config.options ).map( function( value ) {
		return { value: value, label: config.options[ value ] };
	} );

	/**
	 * Render the visibility options row.
	 *
	 * @param {Object} props Component props.
	 * @return {Object} Element.
	 */
	function VisibilityPanel( props ) {
		return el(
			PluginPostStatusInfo,
			{ className: 'ayudawp-pvc-block-options' },
			el(
				'div',
				{ className: 'ayudawp-pvc-block-options-inner' },
				el( RadioControl, {
					label: config.strings.title,
					help: config.strings.description,
					selected: props.visibility,
					options: radioOptions,
					onChange: props.setVisibility
				} )
			)
		);
	}

	var VisibilityPanelWithData = compose(
		withSelect( function( select ) {
			var meta = select( 'core/editor' ).getEditedPostAttribute( 'meta' );

			return {
				visibility: ( meta && meta[ config.metaKey ] ) ? meta[ config.metaKey ] : 'visible'
			};
		} ),
		withDispatch( function( dispatch ) {
			return {
				setVisibility: function( value ) {
					var meta = {};
					meta[ config.metaKey ] = value;
					dispatch( 'core/editor' ).editPost( { meta: meta } );
				}
			};
		} )
	)( VisibilityPanel );

	wp.plugins.registerPlugin( 'ayudawp-post-visibility-control', {
		render: VisibilityPanelWithData
	} );

} )( window.wp, window.ayudawpPVCBlock );
