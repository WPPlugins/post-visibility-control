/**
 * Admin notices JavaScript for Post Visibility Control.
 *
 * Handles AJAX dismiss of activation notice.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

( function() {
	'use strict';

	var notice = document.querySelector( '.ayudawp-pvc-notice' );
	if ( ! notice ) {
		return;
	}

	notice.addEventListener( 'click', function( e ) {
		if ( e.target.classList.contains( 'notice-dismiss' ) || e.target.closest( '.notice-dismiss' ) ) {
			var xhr = new XMLHttpRequest();
			xhr.open( 'POST', ayudawpPVCNotice.ajaxUrl, true );
			xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
			xhr.send( 'action=ayudawp_pvc_dismiss_notice&nonce=' + ayudawpPVCNotice.nonce );
		}
	} );
} )();