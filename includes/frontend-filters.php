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

		/*
		 * The exclusion by ID goes last on purpose. It writes post__in and post__not_in, and any
		 * callback hooked after this one would overwrite them, so it runs when there is nobody
		 * left: the same recipe the plugin folder uses for pre_get_document_title. The context is
		 * still marked at the default priority, which is what posts_where reads, and the random
		 * content of WordPress 7.2 hooks its own callback at 20.
		 */
		add_action( 'pre_get_posts', array( $this, 'exclude_queries_by_id' ), PHP_INT_MAX );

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
			$context = 'search';
		} elseif ( $query->is_archive() || $query->is_home() || $query->is_front_page() ) {
			$context = 'archive';
		} else {
			return;
		}

		$query->set( self::CONTEXT_QUERY_VAR, $context );
	}

	/**
	 * Apply the exclusion by post ID to the queries marked by filter_queries().
	 *
	 * Hooked last on pre_get_posts so no other callback can overwrite post__in or post__not_in
	 * after this one.
	 *
	 * @since 1.2.0
	 * @param WP_Query $query The WordPress query object.
	 */
	public function exclude_queries_by_id( $query ) {
		$context = $query->get( self::CONTEXT_QUERY_VAR );

		if ( 'archive' !== $context && 'search' !== $context ) {
			return;
		}

		$this->maybe_exclude_by_id( $query, $context );
	}

	/**
	 * Exclude by post ID the queries the WHERE clause cannot reach or does not cover.
	 *
	 * @since 1.2.0
	 * @param WP_Query $query   The WordPress query object.
	 * @param string   $context Either 'archive' or 'search'.
	 */
	private function maybe_exclude_by_id( $query, $context ) {
		if ( ! $this->needs_id_exclusion( $query ) ) {
			return;
		}

		$excluded = ayudawp_pvc_get_excluded_post_ids( $context );

		if ( empty( $excluded ) || count( $excluded ) > ayudawp_pvc_max_inline_excluded_ids() ) {
			return;
		}

		/*
		 * absint and not intval, which is what the core does to the same array a couple of lines
		 * later (class-wp-query.php:2254-2256 in the 7.1.5): a negative ID would survive the
		 * array_diff below and come back as positive in the SQL, so a post__in of -5 would return
		 * the hidden post 5.
		 */
		$post_in = array_map( 'absint', (array) $query->get( 'post__in' ) );

		/*
		 * WP_Query takes post__in and ignores post__not_in when both are set
		 * (class-wp-query.php:2261-2271 in 7.2), so the list the caller asked
		 * for is filtered instead of adding an exclusion that would be dropped.
		 */
		if ( ! empty( $post_in ) ) {
			$kept = array_values( array_diff( $post_in, $excluded ) );

			// An empty post__in would drop the clause and return everything.
			$query->set( 'post__in', empty( $kept ) ? array( 0 ) : $kept );
			return;
		}

		$post_not_in = array_map( 'absint', (array) $query->get( 'post__not_in' ) );

		$query->set( 'post__not_in', array_values( array_unique( array_merge( $post_not_in, $excluded ) ) ) );
	}

	/**
	 * Whether a query needs the exclusion by post ID.
	 *
	 * @since 1.2.0
	 * @param WP_Query $query The WordPress query object.
	 * @return bool True if the query needs the exclusion by ID.
	 */
	private function needs_id_exclusion( $query ) {
		$needs = $this->query_escapes_where( $query );

		/**
		 * Filter whether a query gets the exclusion by post ID.
		 *
		 * The queries that run with suppress_filters, such as the ones from
		 * get_posts(), honoured the visibility setting from 1.2.0 on. Returning
		 * false here leaves a single query out of that, which is the way back to
		 * the behaviour of 1.1.1 for a theme or plugin that needs it.
		 *
		 * @since 1.2.0
		 * @param bool     $needs Whether the query gets the exclusion by post ID.
		 * @param WP_Query $query The WordPress query object.
		 */
		return (bool) apply_filters( 'ayudawp_pvc_exclude_by_id', $needs, $query );
	}

	/**
	 * Whether a query runs out of reach of the posts_where clause, or beyond what it covers.
	 *
	 * @since 1.2.0
	 * @param WP_Query $query The WordPress query object.
	 * @return bool True if the exclusion by ID is the only one that gets there.
	 */
	private function query_escapes_where( $query ) {
		/*
		 * get_posts() defaults to suppress_filters, which skips posts_where
		 * (post.php:2636 and class-wp-query.php:2791 in 7.1.5), so the only
		 * exclusion that reaches those queries is the one set here.
		 */
		if ( $query->get( 'suppress_filters' ) ) {
			return true;
		}

		/*
		 * Random content of WordPress 7.2. Its fallback pool is cached for ten
		 * minutes under the md5 of the SQL without the sample clause
		 * (query.php:1660), and what comes out of that pool is only checked for
		 * status, password and post type (query.php:1668-1685), never against
		 * the WHERE clause. A WHERE that reads the same no matter which posts
		 * are hidden would keep that pool serving a post just hidden, so the
		 * IDs go into the SQL to move the key with them.
		 */
		if ( function_exists( 'wp_is_random_content_query' ) && wp_is_random_content_query( $query ) ) {
			return true;
		}

		return false;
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
