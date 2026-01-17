/**
 * Block Editor JavaScript for Post Visibility Control.
 *
 * Injects visibility options into the Status & Visibility popup.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

( function() {
	'use strict';

	var COMPONENT_ID = 'ayudawp-pvc-visibility-options';
	var currentVisibility = 'visible';

	/**
	 * Get current visibility from post meta.
	 */
	function getCurrentVisibility() {
		var meta = wp.data.select( 'core/editor' ).getEditedPostAttribute( 'meta' );
		if ( meta && meta[ ayudawpPVCBlock.metaKey ] ) {
			return meta[ ayudawpPVCBlock.metaKey ];
		}
		return 'visible';
	}

	/**
	 * Update visibility in post meta.
	 */
	function updateVisibility( newValue ) {
		var meta = {};
		meta[ ayudawpPVCBlock.metaKey ] = newValue;
		wp.data.dispatch( 'core/editor' ).editPost( { meta: meta } );
		currentVisibility = newValue;
	}

	/**
	 * Create the visibility options HTML.
	 */
	function createOptionsElement() {
		currentVisibility = getCurrentVisibility();

		var wrapper = document.createElement( 'div' );
		wrapper.id = COMPONENT_ID;
		wrapper.className = 'ayudawp-pvc-block-options';

		// Title.
		var title = document.createElement( 'div' );
		title.className = 'ayudawp-pvc-title';
		title.textContent = ayudawpPVCBlock.strings.title;
		wrapper.appendChild( title );

		// Description.
		var desc = document.createElement( 'p' );
		desc.className = 'ayudawp-pvc-description';
		desc.textContent = ayudawpPVCBlock.strings.description;
		wrapper.appendChild( desc );

		// Radio options.
		Object.keys( ayudawpPVCBlock.options ).forEach( function( value ) {
			var label = document.createElement( 'label' );

			var input = document.createElement( 'input' );
			input.type = 'radio';
			input.name = 'ayudawp_pvc_visibility';
			input.value = value;
			input.checked = ( value === currentVisibility );

			input.addEventListener( 'change', function( e ) {
				if ( e.target.checked ) {
					updateVisibility( e.target.value );
				}
			} );

			var text = document.createElement( 'span' );
			text.textContent = ayudawpPVCBlock.options[ value ];

			label.appendChild( input );
			label.appendChild( text );
			wrapper.appendChild( label );
		} );

		return wrapper;
	}

	/**
	 * Find the status popover and inject options.
	 */
	function injectOptions() {
		// Already injected?
		if ( document.getElementById( COMPONENT_ID ) ) {
			updateRadioSelection();
			return;
		}

		// Find the popover by looking for status radio buttons.
		// The popover contains radio buttons for Draft, Pending, Private, etc.
		var statusPopover = null;
		var popovers = document.querySelectorAll( '.components-popover__content' );
		
		popovers.forEach( function( popover ) {
			// Check if this popover contains the post status options.
			var hasStatusRadios = popover.querySelector( 'input[type="radio"]' );
			var hasPasswordCheckbox = popover.querySelector( 'input[type="checkbox"]' );
			
			// The status popover has both radio buttons and checkboxes.
			if ( hasStatusRadios && hasPasswordCheckbox ) {
				// Verify it's the status popover by checking for specific elements.
				var textContent = popover.textContent || '';
				if ( textContent.indexOf( 'Protegido' ) !== -1 || 
				     textContent.indexOf( 'Password' ) !== -1 ||
				     textContent.indexOf( 'Fijo' ) !== -1 ||
				     textContent.indexOf( 'Sticky' ) !== -1 ) {
					statusPopover = popover;
				}
			}
		} );

		if ( ! statusPopover ) {
			return;
		}

		// Find the password protection checkbox container.
		var checkboxes = statusPopover.querySelectorAll( 'input[type="checkbox"]' );
		var passwordCheckbox = null;
		
		checkboxes.forEach( function( checkbox ) {
			var container = checkbox.closest( '.components-base-control' ) || checkbox.closest( 'label' ) || checkbox.parentElement;
			if ( container ) {
				var text = container.textContent || '';
				if ( text.indexOf( 'Protegido' ) !== -1 || text.indexOf( 'Password' ) !== -1 || text.indexOf( 'contraseña' ) !== -1 ) {
					passwordCheckbox = container;
				}
			}
		} );

		// If we found the password checkbox, insert before it.
		if ( passwordCheckbox ) {
			var optionsElement = createOptionsElement();
			passwordCheckbox.parentElement.insertBefore( optionsElement, passwordCheckbox );
			return;
		}

		// Alternative: find the sticky checkbox and insert before it.
		checkboxes.forEach( function( checkbox ) {
			var container = checkbox.closest( '.components-base-control' ) || checkbox.closest( 'label' ) || checkbox.parentElement;
			if ( container ) {
				var text = container.textContent || '';
				if ( text.indexOf( 'Fijo' ) !== -1 || text.indexOf( 'Sticky' ) !== -1 ) {
					var optionsElement = createOptionsElement();
					container.parentElement.insertBefore( optionsElement, container );
				}
			}
		} );
	}

	/**
	 * Update radio selection if visibility changed externally.
	 */
	function updateRadioSelection() {
		var newVisibility = getCurrentVisibility();
		if ( newVisibility !== currentVisibility ) {
			var input = document.querySelector( '#' + COMPONENT_ID + ' input[value="' + newVisibility + '"]' );
			if ( input && ! input.checked ) {
				input.checked = true;
				currentVisibility = newVisibility;
			}
		}
	}

	/**
	 * Initialize.
	 */
	function init() {
		wp.domReady( function() {
			// Observe DOM for popover opening.
			var observer = new MutationObserver( function() {
				injectOptions();
			} );

			observer.observe( document.body, {
				childList: true,
				subtree: true
			} );

			// Subscribe to editor changes.
			wp.data.subscribe( function() {
				if ( document.getElementById( COMPONENT_ID ) ) {
					updateRadioSelection();
				}
			} );
		} );
	}

	init();

} )();
