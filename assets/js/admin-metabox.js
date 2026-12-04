/**
 * Admin metabox JavaScript for Post Visibility Control.
 *
 * Injects visibility options into Classic Editor publish metabox.
 *
 * The options are built as nodes, never as a string of HTML, as block-editor.js
 * has done since 1.1.0. The labels come from the server and the values from an
 * allowlist, so nothing here was exploitable, but a string of HTML is a shape
 * worth not having twice: a radio value set as a property cannot turn into an
 * attribute, and a label added as a text node cannot turn into markup.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

( function( $ ) {
	'use strict';

	$( document ).ready( function() {
		var $visibilitySelect = $( '#post-visibility-select' );

		if ( ! $visibilitySelect.length ) {
			return;
		}

		var currentVisibility = $( '#ayudawp-pvc-current-visibility' ).val() || 'visible';
		var options = ayudawpPVCMetabox.options;
		var strings = ayudawpPVCMetabox.strings;

		var wrapper = document.createElement( 'div' );
		wrapper.id = 'ayudawp-pvc-options';
		wrapper.className = 'ayudawp-pvc-classic-options';

		var title = document.createElement( 'p' );
		title.className = 'ayudawp-pvc-title';
		title.appendChild( document.createTextNode( strings.title ) );
		wrapper.appendChild( title );

		var description = document.createElement( 'p' );
		description.className = 'ayudawp-pvc-description';
		description.appendChild( document.createTextNode( strings.description ) );
		wrapper.appendChild( description );

		$.each( options, function( value, label ) {
			var option = document.createElement( 'label' );
			var radio = document.createElement( 'input' );

			radio.type = 'radio';
			radio.name = 'ayudawp_pvc_visibility';
			radio.value = value;
			radio.checked = ( value === currentVisibility );

			option.appendChild( radio );
			option.appendChild( document.createTextNode( ' ' + label ) );
			wrapper.appendChild( option );
		} );

		$visibilitySelect.append( wrapper );
	} );
} )( jQuery );
