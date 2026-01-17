<?php
/**
 * Plugin Name: Post Visibility Control
 * Plugin URI: https://servicios.ayudawp.com
 * Description: Control visibility of posts, pages, and custom post types in archives and search results.
 * Version: 1.0.0
 * Author: Fernando Tellado
 * Author URI: https://ayudawp.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: post-visibility-control
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 6.9
 *
 * @package PostVisibilityControl
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'AYUDAWP_PVC_VERSION', '1.0.0' );
define( 'AYUDAWP_PVC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AYUDAWP_PVC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AYUDAWP_PVC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class.
 *
 * @since 1.0.0
 */
final class AyudaWP_Post_Visibility_Control {

	/**
	 * Single instance of the class.
	 *
	 * @var AyudaWP_Post_Visibility_Control
	 */
	private static $instance = null;

	/**
	 * Main Instance.
	 *
	 * Ensures only one instance of the class is loaded.
	 *
	 * @since 1.0.0
	 * @return AyudaWP_Post_Visibility_Control
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include required files.
	 *
	 * @since 1.0.0
	 */
	private function includes() {
		require_once AYUDAWP_PVC_PLUGIN_DIR . 'includes/helpers.php';
		require_once AYUDAWP_PVC_PLUGIN_DIR . 'includes/admin-metabox.php';
		require_once AYUDAWP_PVC_PLUGIN_DIR . 'includes/block-editor.php';
		require_once AYUDAWP_PVC_PLUGIN_DIR . 'includes/frontend-filters.php';
		require_once AYUDAWP_PVC_PLUGIN_DIR . 'includes/admin-notices.php';
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_admin_styles( $hook_suffix ) {
		// Only load on post edit screens.
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_style(
			'ayudawp-pvc-admin',
			AYUDAWP_PVC_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			AYUDAWP_PVC_VERSION
		);
	}

	/**
	 * Register post meta for visibility.
	 *
	 * @since 1.0.0
	 */
	public function register_meta() {
		$post_types = ayudawp_pvc_get_supported_post_types();

		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				'_ayudawp_visibility',
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => 'visible',
					'sanitize_callback' => 'ayudawp_pvc_sanitize_visibility',
					'auth_callback'     => function() {
						return current_user_can( 'edit_posts' );
					},
					'show_in_rest'      => true,
				)
			);
		}
	}

}

/**
 * Returns the main instance of the plugin.
 *
 * @since 1.0.0
 * @return AyudaWP_Post_Visibility_Control
 */
function ayudawp_pvc() {
	return AyudaWP_Post_Visibility_Control::instance();
}

// Initialize the plugin.
ayudawp_pvc();

// Handle activation.
register_activation_hook( __FILE__, 'ayudawp_pvc_activate' );

/**
 * Plugin activation callback.
 *
 * @since 1.0.0
 */
function ayudawp_pvc_activate() {
	delete_option( 'ayudawp_pvc_notice_dismissed' );
}
