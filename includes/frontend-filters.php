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
	 * Internal query var used to mark queries that need filtering.
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const CONTEXT_QUERY_VAR = 'ayudawp_pvc_context';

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
		add_filter( 'posts_where', array( $this, 'exclude_posts_where' ), 10, 2 );
	}

	/**
	 * Mark search and archive queries that need visibility filtering.
	 *
	 * The SQL is appended later by exclude_posts_where(), which only acts on
	 * queries marked here. This keeps the exclusion scoped to the query that
	 * triggered it instead of leaking into every later query of the request.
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

		if ( $query->is_search() ) {
			$query->set( self::CONTEXT_QUERY_VAR, 'search' );
		} elseif ( $query->is_archive() || $query->is_home() || $query->is_front_page() ) {
			$query->set( self::CONTEXT_QUERY_VAR, 'archive' );
		}
	}

	/**
	 * Append the visibility exclusion to queries marked in filter_queries().
	 *
	 * Both variants are full SQL literals on purpose: Plugin Check 2.0 flags
	 * any PHP variable interpolated inside a SQL string, so the two possible
	 * exclusion lists are written out instead of being built dynamically.
	 *
	 * @since 1.1.0
	 * @param string   $where The WHERE clause of the query.
	 * @param WP_Query $query The WordPress query object.
	 * @return string Filtered WHERE clause.
	 */
	public function exclude_posts_where( $where, $query ) {
		$context = $query->get( self::CONTEXT_QUERY_VAR );

		if ( 'search' !== $context && 'archive' !== $context ) {
			return $where;
		}

		global $wpdb;

		if ( 'search' === $context ) {
			// Exclude posts hidden from search.
			$where .= " AND {$wpdb->posts}.ID NOT IN (
				SELECT post_id
				FROM {$wpdb->postmeta}
				WHERE meta_key = '_ayudawp_visibility'
				AND meta_value IN ( 'archive_only', 'hidden' )
			)";
		} else {
			// Exclude posts hidden from archives.
			$where .= " AND {$wpdb->posts}.ID NOT IN (
				SELECT post_id
				FROM {$wpdb->postmeta}
				WHERE meta_key = '_ayudawp_visibility'
				AND meta_value IN ( 'search_only', 'hidden' )
			)";
		}

		return $where;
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
