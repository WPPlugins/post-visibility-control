<?php
/**
 * Classic Editor integration for Post Visibility Control.
 *
 * Adds visibility options to the existing Visibility section in the Publish metabox.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to handle classic editor integration.
 *
 * @since 1.0.0
 */
class AyudaWP_PVC_Admin_Metabox {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'post_submitbox_misc_actions', array( $this, 'add_hidden_field' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_metabox_script' ) );
		add_action( 'save_post', array( $this, 'save_visibility' ), 10, 2 );
	}

	/**
	 * Add hidden field and nonce for saving.
	 *
	 * @since 1.0.0
	 * @param WP_Post $post The current post object.
	 */
	public function add_hidden_field( $post ) {
		// Check if this post type is supported.
		if ( ! ayudawp_pvc_is_supported_post_type( $post->post_type ) ) {
			return;
		}

		// Check if block editor is active.
		if ( ayudawp_pvc_is_block_editor() ) {
			return;
		}

		$visibility = ayudawp_pvc_get_post_visibility( $post->ID );

		wp_nonce_field( 'ayudawp_pvc_save_visibility', 'ayudawp_pvc_nonce' );
		?>
		<input type="hidden" id="ayudawp-pvc-current-visibility" value="<?php echo esc_attr( $visibility ); ?>" />
		<?php
	}

	/**
	 * Enqueue metabox script for Classic Editor.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_metabox_script( $hook_suffix ) {
		global $post;

		// Only on post edit screens.
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		// Check if post type is supported.
		if ( ! $post || ! ayudawp_pvc_is_supported_post_type( $post->post_type ) ) {
			return;
		}

		// Check if block editor is active.
		if ( ayudawp_pvc_is_block_editor() ) {
			return;
		}

		wp_enqueue_script(
			'ayudawp-pvc-admin-metabox',
			AYUDAWP_PVC_PLUGIN_URL . 'assets/js/admin-metabox.js',
			array( 'jquery' ),
			AYUDAWP_PVC_VERSION,
			true
		);

		wp_localize_script(
			'ayudawp-pvc-admin-metabox',
			'ayudawpPVCMetabox',
			array(
				'options' => ayudawp_pvc_get_visibility_options(),
				'strings' => array(
					'title'       => __( 'Visibility Control', 'post-visibility-control' ),
					'description' => __( 'Controls where this content appears in listings.', 'post-visibility-control' ),
				),
			)
		);
	}

	/**
	 * Save visibility on post save.
	 *
	 * @since 1.0.0
	 * @param int     $post_id The post ID.
	 * @param WP_Post $post    The post object.
	 */
	public function save_visibility( $post_id, $post ) {
		// Check nonce.
		if ( ! isset( $_POST['ayudawp_pvc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ayudawp_pvc_nonce'] ) ), 'ayudawp_pvc_save_visibility' ) ) {
			return;
		}

		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Check if post type is supported.
		if ( ! ayudawp_pvc_is_supported_post_type( $post->post_type ) ) {
			return;
		}

		// Save visibility.
		if ( isset( $_POST['ayudawp_pvc_visibility'] ) ) {
			$visibility = ayudawp_pvc_sanitize_visibility( sanitize_text_field( wp_unslash( $_POST['ayudawp_pvc_visibility'] ) ) );
			update_post_meta( $post_id, '_ayudawp_visibility', $visibility );
		}
	}
}

// Initialize the metabox class.
new AyudaWP_PVC_Admin_Metabox();