<?php
/**
 * Admin notices for Post Visibility Control.
 *
 * Shows a dismissible notice after plugin activation.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to handle admin notices.
 *
 * @since 1.0.0
 */
class AyudaWP_PVC_Admin_Notices {

	/**
	 * Option name for tracking dismissed notice.
	 *
	 * @var string
	 */
	const DISMISSED_OPTION = 'ayudawp_pvc_notice_dismissed';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'show_activation_notice' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_notice_script' ) );
		add_action( 'wp_ajax_ayudawp_pvc_dismiss_notice', array( $this, 'dismiss_notice' ) );
	}

	/**
	 * Show activation notice.
	 *
	 * @since 1.0.0
	 */
	public function show_activation_notice() {
		// Only show on plugins page.
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}

		// Check if dismissed.
		if ( get_option( self::DISMISSED_OPTION ) ) {
			return;
		}

		// Check user capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="notice notice-success is-dismissible ayudawp-pvc-notice">
			<h3 style="margin-bottom: 8px;">
				<?php esc_html_e( 'Post Visibility Control is now active!', 'post-visibility-control' ); ?>
			</h3>
			<p>
				<?php esc_html_e( 'You can now control where your content appears in archives and search results.', 'post-visibility-control' ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Classic Editor:', 'post-visibility-control' ); ?></strong>
				<?php esc_html_e( 'Find the new options in the Visibility section of the Publish metabox.', 'post-visibility-control' ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Block Editor:', 'post-visibility-control' ); ?></strong>
				<?php esc_html_e( 'Click on the Status in the sidebar, then find Post Visibility Control options in the popup.', 'post-visibility-control' ); ?>
			</p>
			<p style="margin-top: 16px;">
				<?php
				printf(
					/* translators: %s: Link to WordPress.org reviews */
					esc_html__( 'Love the plugin? Please %s and help spread the word!', 'post-visibility-control' ),
					'<a href="https://wordpress.org/support/plugin/post-visibility-control/reviews/#new-post" target="_blank" rel="noopener noreferrer">' . esc_html__( 'leave us a review', 'post-visibility-control' ) . '</a>'
				);
				?>
			</p>
			<p style="margin-top: 12px; margin-bottom: 16px;">
				<a href="https://mantenimiento.ayudawp.com" target="_blank" rel="noopener noreferrer" class="button button-primary">
					<?php esc_html_e( 'Discover our WordPress Maintenance Services', 'post-visibility-control' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Enqueue notice dismiss script.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix The current admin page.
	 */
	public function enqueue_notice_script( $hook_suffix ) {
		// Only on plugins page.
		if ( 'plugins.php' !== $hook_suffix ) {
			return;
		}

		// Don't enqueue if already dismissed.
		if ( get_option( self::DISMISSED_OPTION ) ) {
			return;
		}

		// Check user capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script(
			'ayudawp-pvc-admin-notices',
			AYUDAWP_PVC_PLUGIN_URL . 'assets/js/admin-notices.js',
			array(),
			AYUDAWP_PVC_VERSION,
			true
		);

		wp_localize_script(
			'ayudawp-pvc-admin-notices',
			'ayudawpPVCNotice',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'ayudawp_pvc_dismiss_notice' ),
			)
		);
	}

	/**
	 * AJAX handler to dismiss notice.
	 *
	 * @since 1.0.0
	 */
	public function dismiss_notice() {
		check_ajax_referer( 'ayudawp_pvc_dismiss_notice', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		update_option( self::DISMISSED_OPTION, true, false );
		wp_die();
	}
}

// Initialize the notices class.
new AyudaWP_PVC_Admin_Notices();