<?php
/**
 * Frontend filters for Post Visibility Control.
 *
 * Filters to exclude posts from search results and archives.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class to handle frontend filtering.
 *
 * @since 1.0.0
 */
class AyudaWP_PVC_Frontend_Filters {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Don't filter in admin.
		if ( is_admin() ) {
			return;
		}

		add_action( 'pre_get_posts', array( $this, 'filter_queries' ) );
	}

	/**
	 * Filter posts from search and archive queries.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 */
	public function filter_queries( $query ) {
		// Don't filter admin queries.
		if ( is_admin() ) {
			return;
		}

		// Don't filter main single post queries.
		if ( $query->is_singular() ) {
			return;
		}

		// Don't filter REST API requests for the editor.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		// Get the post types being queried.
		$queried_post_types = $this->get_queried_post_types( $query );

		// Check if any supported post type is being queried.
		$supported_types = ayudawp_pvc_get_supported_post_types();
		$types_to_filter = array_intersect( $queried_post_types, array_keys( $supported_types ) );

		if ( empty( $types_to_filter ) ) {
			return;
		}

		// Build meta query to exclude hidden posts.
		$visibility_to_exclude = array();

		if ( $query->is_search() ) {
			// Exclude posts hidden from search.
			$visibility_to_exclude = array( 'archive_only', 'hidden' );
		} elseif ( $query->is_archive() || $query->is_home() || $query->is_front_page() ) {
			// Exclude posts hidden from archives.
			$visibility_to_exclude = array( 'search_only', 'hidden' );
		}

		if ( empty( $visibility_to_exclude ) ) {
			return;
		}

		// Use posts_where filter for better performance.
		add_filter(
			'posts_where',
			function( $where ) use ( $visibility_to_exclude ) {
				global $wpdb;

				$excluded = "'" . implode( "','", array_map( 'esc_sql', $visibility_to_exclude ) ) . "'";

				$where .= " AND {$wpdb->posts}.ID NOT IN (
					SELECT post_id 
					FROM {$wpdb->postmeta} 
					WHERE meta_key = '_ayudawp_visibility' 
					AND meta_value IN ({$excluded})
				)";

				return $where;
			},
			10,
			1
		);
	}

	/**
	 * Get post types being queried.
	 *
	 * @since 1.0.0
	 * @param WP_Query $query The WordPress query object.
	 * @return array Array of post type names.
	 */
	private function get_queried_post_types( $query ) {
		$post_type = $query->get( 'post_type' );

		if ( empty( $post_type ) ) {
			// Default to 'post' for blog pages and main queries.
			if ( $query->is_home() || $query->is_archive() ) {
				return array( 'post' );
			}
			// Search queries include multiple post types by default.
			if ( $query->is_search() ) {
				return array_keys( ayudawp_pvc_get_supported_post_types() );
			}
			return array( 'post' );
		}

		if ( is_array( $post_type ) ) {
			return $post_type;
		}

		if ( 'any' === $post_type ) {
			return array_keys( ayudawp_pvc_get_supported_post_types() );
		}

		return array( $post_type );
	}
}

// Initialize the frontend filters.
new AyudaWP_PVC_Frontend_Filters();