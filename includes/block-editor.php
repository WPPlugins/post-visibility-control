<?php
/**
 * Block Editor integration for Post Visibility Control.
 *
 * Adds visibility options to the Status & Visibility modal in Gutenberg.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to handle block editor integration.
 *
 * @since 1.0.0
 */
class AyudaWP_PVC_Block_Editor {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
	}

	/**
	 * Enqueue block editor assets.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_block_editor_assets() {
		global $post_type;

		// Check if post type is supported.
		if ( ! ayudawp_pvc_is_supported_post_type( $post_type ) ) {
			return;
		}

		// Register and enqueue the block editor script.
		wp_enqueue_script(
			'ayudawp-pvc-block-editor',
			AYUDAWP_PVC_PLUGIN_URL . 'assets/js/block-editor.js',
			array(
				'wp-plugins',
				'wp-edit-post',
				'wp-element',
				'wp-components',
				'wp-data',
				'wp-dom-ready',
				'wp-i18n',
			),
			AYUDAWP_PVC_VERSION,
			true
		);

		// Pass data to the script.
		wp_localize_script(
			'ayudawp-pvc-block-editor',
			'ayudawpPVCBlock',
			array(
				'options' => ayudawp_pvc_get_visibility_options(),
				'metaKey' => '_ayudawp_visibility',
				'strings' => array(
					'title'       => __( 'Visibility Control', 'post-visibility-control' ),
					'description' => __( 'Controls where this content appears in listings.', 'post-visibility-control' ),
				),
			)
		);

		// Set translations.
		wp_set_script_translations( 'ayudawp-pvc-block-editor', 'post-visibility-control' );
	}
}

// Initialize the block editor class.
new AyudaWP_PVC_Block_Editor();
