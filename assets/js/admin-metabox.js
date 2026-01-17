/**
 * Admin metabox JavaScript for Post Visibility Control.
 *
 * Injects visibility options into Classic Editor publish metabox.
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

		// Build the HTML for archive/search visibility options.
		var html = '<div id="ayudawp-pvc-options" class="ayudawp-pvc-classic-options">';
		html += '<p class="ayudawp-pvc-title">' + strings.title + '</p>';
		html += '<p class="ayudawp-pvc-description">' + strings.description + '</p>';

		$.each( options, function( value, label ) {
			var checked = ( value === currentVisibility ) ? ' checked="checked"' : '';
			html += '<label>';
			html += '<input type="radio" name="ayudawp_pvc_visibility" value="' + value + '"' + checked + ' /> ';
			html += label;
			html += '</label>';
		} );

		html += '</div>';

		// Append to the visibility select panel.
		$visibilitySelect.append( html );
	} );
} )( jQuery );