<?php
/**
 * Helper functions for Post Visibility Control.
 *
 * @package PostVisibilityControl
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get all visibility options.
 *
 * @since 1.0.0
 * @return array Array of visibility options with value => label.
 */
function ayudawp_pvc_get_visibility_options() {
	return array(
		'visible'      => __( 'Visible', 'post-visibility-control' ),
		'archive_only' => __( 'Archive only', 'post-visibility-control' ),
		'search_only'  => __( 'Search only', 'post-visibility-control' ),
		'hidden'       => __( 'Hidden', 'post-visibility-control' ),
	);
}

/**
 * Get visibility option descriptions.
 *
 * @since 1.0.0
 * @return array Array of visibility descriptions.
 */
function ayudawp_pvc_get_visibility_descriptions() {
	return array(
		'visible'      => __( 'Visible in archives and search results.', 'post-visibility-control' ),
		'archive_only' => __( 'Only in archives, hidden from search.', 'post-visibility-control' ),
		'search_only'  => __( 'Only in search results, hidden from archives.', 'post-visibility-control' ),
		'hidden'       => __( 'Hidden from archives and search. Accessible via direct link.', 'post-visibility-control' ),
	);
}

/**
 * Get supported post types.
 *
 * Excludes WooCommerce products as they have their own visibility control.
 *
 * @since 1.0.0
 * @return array Array of supported post type names.
 */
function ayudawp_pvc_get_supported_post_types() {
	$post_types = get_post_types(
		array(
			'public'       => true,
			'show_in_menu' => true,
		),
		'names'
	);

	// Exclude WooCommerce products (they have their own visibility control).
	unset( $post_types['product'] );

	// Exclude attachments.
	unset( $post_types['attachment'] );

	/**
	 * Filter supported post types.
	 *
	 * @since 1.0.0
	 * @param array $post_types Array of post type names.
	 */
	return apply_filters( 'ayudawp_pvc_supported_post_types', $post_types );
}

/**
 * Check if a post type is supported.
 *
 * @since 1.0.0
 * @param string|null $post_type The post type to check.
 * @return bool True if supported, false otherwise.
 */
function ayudawp_pvc_is_supported_post_type( $post_type ) {
	if ( ! is_string( $post_type ) ) {
		return false;
	}

	$supported = ayudawp_pvc_get_supported_post_types();
	return isset( $supported[ $post_type ] );
}

/**
 * Sanitize visibility value.
 *
 * @since 1.0.0
 * @param string $value The visibility value to sanitize.
 * @return string Sanitized visibility value.
 */
function ayudawp_pvc_sanitize_visibility( $value ) {
	$valid_options = array_keys( ayudawp_pvc_get_visibility_options() );

	if ( in_array( $value, $valid_options, true ) ) {
		return $value;
	}

	return 'visible';
}

/**
 * Get the visibility setting for a post.
 *
 * @since 1.0.0
 * @param int $post_id The post ID.
 * @return string The visibility setting.
 */
function ayudawp_pvc_get_post_visibility( $post_id ) {
	$visibility = get_post_meta( $post_id, '_ayudawp_visibility', true );

	if ( empty( $visibility ) ) {
		return 'visible';
	}

	return ayudawp_pvc_sanitize_visibility( $visibility );
}

/**
 * Get the visibility label for a post.
 *
 * @since 1.0.0
 * @param int $post_id The post ID.
 * @return string The visibility label.
 */
function ayudawp_pvc_get_post_visibility_label( $post_id ) {
	$visibility = ayudawp_pvc_get_post_visibility( $post_id );
	$options    = ayudawp_pvc_get_visibility_options();

	return isset( $options[ $visibility ] ) ? $options[ $visibility ] : $options['visible'];
}

/**
 * Check if we are in the block editor.
 *
 * @since 1.0.0
 * @return bool True if block editor, false otherwise.
 */
function ayudawp_pvc_is_block_editor() {
	global $current_screen;

	if ( ! $current_screen ) {
		return false;
	}

	return $current_screen->is_block_editor();
}

/**
 * Check if a post should be excluded from search.
 *
 * @since 1.0.0
 * @param int $post_id The post ID.
 * @return bool True if should be excluded from search.
 */
function ayudawp_pvc_is_excluded_from_search( $post_id ) {
	$visibility = ayudawp_pvc_get_post_visibility( $post_id );
	return in_array( $visibility, array( 'archive_only', 'hidden' ), true );
}

/**
 * Check if a post should be excluded from archives.
 *
 * @since 1.0.0
 * @param int $post_id The post ID.
 * @return bool True if should be excluded from archives.
 */
function ayudawp_pvc_is_excluded_from_archive( $post_id ) {
	$visibility = ayudawp_pvc_get_post_visibility( $post_id );
	return in_array( $visibility, array( 'search_only', 'hidden' ), true );
}

/**
 * Get the maximum number of post IDs the plugin will inline in a query.
 *
 * Above this number the query var path is skipped: the SQL string would grow
 * without bound, and the queries that reach posts_where are already covered by
 * the WHERE clause, which does not depend on how many posts are hidden.
 *
 * @since 1.2.0
 * @return int Maximum number of IDs.
 */
function ayudawp_pvc_max_inline_excluded_ids() {
	/**
	 * Filter the maximum number of post IDs inlined in a query.
	 *
	 * @since 1.2.0
	 * @param int $max Maximum number of IDs.
	 */
	return (int) apply_filters( 'ayudawp_pvc_max_inline_excluded_ids', 1000 );
}

/**
 * Get the current version of the excluded IDs cache.
 *
 * The version is bumped whenever the visibility meta changes, so a cached list
 * is never read after the data behind it moved.
 *
 * @since 1.2.0
 * @return int Cache version.
 */
function ayudawp_pvc_excluded_ids_version() {
	$version = (int) get_option( AYUDAWP_PVC_EXCLUDED_IDS_OPTION, 0 );

	if ( $version < 1 ) {
		$version = 1;

		/*
		 * In an option and not in the object cache, because a cache can evict it: with the version
		 * back to 1, a list cached under version 1 a long time ago would be served again. And
		 * autoloaded, never deleted, because this is read on every front request and an option
		 * that is not there costs a query on every request of every site without a persistent
		 * object cache: WordPress only remembers that an option is missing for the request that
		 * found out. Seeded on activation, so no request pays for it.
		 */
		update_option( AYUDAWP_PVC_EXCLUDED_IDS_OPTION, $version, true );
	}

	return $version;
}

/**
 * Bump the excluded IDs cache version when the visibility meta changes.
 *
 * Hooked on added_post_meta, updated_post_meta and deleted_post_meta, which
 * share the meta key in their third argument.
 *
 * @since 1.2.0
 * @param int|int[] $meta_id   ID of the metadata row, or IDs on deletion. Unused.
 * @param int       $object_id ID of the post. Unused.
 * @param string    $meta_key  Meta key that changed.
 */
function ayudawp_pvc_bump_excluded_ids_version( $meta_id, $object_id, $meta_key ) {
	if ( '_ayudawp_visibility' !== $meta_key ) {
		return;
	}

	// The reader creates the option when it is missing, so this always has a number to add to.
	update_option( AYUDAWP_PVC_EXCLUDED_IDS_OPTION, ayudawp_pvc_excluded_ids_version() + 1, true );
}

/**
 * Get the post IDs a context leaves out.
 *
 * Needed for the queries the posts_where clause cannot reach, which are the
 * ones run with suppress_filters such as get_posts(), and for the random
 * content queries of WordPress 7.2, whose pool cache key is the md5 of the SQL
 * without the sample clause: a WHERE clause that reads the same no matter which
 * posts are hidden would keep the pool serving a post that was just hidden.
 *
 * One query for both contexts, two columns, so a site with thousands of posts
 * does not pay for loading them.
 *
 * @since 1.2.0
 * @param string $context Either 'archive' or 'search'.
 * @return int[] Post IDs excluded from that context.
 */
function ayudawp_pvc_get_excluded_post_ids( $context ) {
	static $lists         = array();
	static $lists_version = array();

	if ( 'archive' !== $context && 'search' !== $context ) {
		return array();
	}

	/*
	 * The request scoped copy is kept per site. switch_to_blog() takes the object cache
	 * with it, so the cached list and its version are already separate, but a static is
	 * not, and two sites of a network both start at version 1: without the site in the
	 * key, the second site would be served the list of the first one.
	 */
	$blog_id = is_multisite() ? get_current_blog_id() : 0;
	$version = ayudawp_pvc_excluded_ids_version();

	/*
	 * A process that walks a whole network, such as a WP-CLI run with --network, would leave one
	 * list per site in the static. Past this many sites the one looked up first goes out: the cost
	 * is one query if it comes back, and the gain is that the memory does not follow the number of
	 * sites of the network.
	 */
	if ( ! isset( $lists[ $blog_id ] ) && count( $lists ) >= 10 ) {
		$primero = array_key_first( $lists );
		unset( $lists[ $primero ], $lists_version[ $primero ] );
	}

	// The request scoped copy follows the same version as the cached one.
	if ( ! isset( $lists_version[ $blog_id ] ) || $version !== $lists_version[ $blog_id ] ) {
		$lists[ $blog_id ]         = array();
		$lists_version[ $blog_id ] = $version;
	}

	if ( isset( $lists[ $blog_id ][ $context ] ) ) {
		return $lists[ $blog_id ][ $context ];
	}

	$cache_key = 'excluded_ids_' . $version;
	$cached    = wp_cache_get( $cache_key, 'ayudawp_pvc' );

	if ( is_array( $cached ) && isset( $cached['archive'], $cached['search'] ) ) {
		$lists[ $blog_id ] = $cached;
		return $lists[ $blog_id ][ $context ];
	}

	global $wpdb;

	/*
	 * Full SQL literal with no variables but the table name, as in exclude_posts_where().
	 * Two columns of postmeta by an indexed key, which is the whole point of not loading the
	 * posts themselves: a site that hides a handful of posts out of thousands pays for the
	 * handful. The result is cached a few lines above with wp_cache_get() and a version that
	 * follows the meta, so the NoCaching sniff has its answer and this one only has the
	 * direct call left.
	 */
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Two columns of an indexed postmeta key, cached above by wp_cache_get() with a version bumped on every write of the meta. A meta_query with NOT EXISTS was measured 6 times slower on 4 dic 2026 and does not move the random content pool cache key.
	$rows = $wpdb->get_results(
		"SELECT post_id, meta_value
		FROM {$wpdb->postmeta}
		WHERE meta_key = '_ayudawp_visibility'
		AND meta_value IN ( 'archive_only', 'search_only', 'hidden' )"
	);

	if ( '' !== $wpdb->last_error ) {
		/*
		 * The query failed. get_results() reports that as an empty result and not as null,
		 * because query() flushes last_result and last_error before running (class-wpdb.php:1921
		 * and :2214 in the 7.1.5), so the error is the only thing that tells a failure from a
		 * site with nothing hidden. Measured on 4 dic 2026: a failing query returns an array of
		 * zero rows with last_error set. Nothing is cached and nothing is kept for the request,
		 * so the next call tries again instead of leaving the exclusion switched off until the
		 * next write of the meta.
		 */
		return array();
	}

	$archive = array();
	$search  = array();

	foreach ( (array) $rows as $row ) {
		if ( ! isset( $row->post_id, $row->meta_value ) ) {
			/*
			 * Rows that this query did not produce. query() returns early without flushing when
			 * the connection is not ready (class-wpdb.php:2215), and last_result then still holds
			 * the rows of whatever ran before, which would turn into IDs of zero.
			 */
			return array();
		}

		$post_id = (int) $row->post_id;

		/*
		 * Lowercased because the IN of the query above does not tell case apart, the collation of
		 * the column being case insensitive, while PHP compares in strict mode: a row stored as
		 * Hidden with raw SQL is left out by the WHERE clause and would stay in here, and the two
		 * paths have to agree. The sanitize callback of the meta only writes these four in
		 * lowercase, so such a row is invalid data to begin with.
		 */
		$visibility = strtolower( (string) $row->meta_value );

		if ( 'hidden' === $visibility ) {
			$archive[] = $post_id;
			$search[]  = $post_id;
		} elseif ( 'search_only' === $visibility ) {
			$archive[] = $post_id;
		} elseif ( 'archive_only' === $visibility ) {
			$search[] = $post_id;
		}
	}

	$lists[ $blog_id ] = array(
		'archive' => $archive,
		'search'  => $search,
	);

	wp_cache_set( $cache_key, $lists[ $blog_id ], 'ayudawp_pvc' );

	return $lists[ $blog_id ][ $context ];
}

/**
 * Whether a user can write the visibility meta of one post.
 *
 * Registered as the auth_callback of the meta, which WordPress calls with six
 * arguments through auth_{$object_type}_meta_{$meta_key} (capabilities.php:497
 * and :518 in 7.1.5, registered with add_filter at meta.php:1531). The user
 * asked about is the one in $user_id, not necessarily the current one, so
 * user_can() is the right check here and current_user_can() would answer about
 * somebody else.
 *
 * @since 1.2.0
 * @param bool   $allowed  Whether the user can edit the meta. Unused: replaced by the check below.
 * @param string $meta_key Meta key. Unused.
 * @param int    $post_id  ID of the post the meta belongs to.
 * @param int    $user_id  ID of the user being checked.
 * @return bool True if that user can edit that post.
 */
function ayudawp_pvc_can_edit_visibility_meta( $allowed, $meta_key, $post_id, $user_id ) {
	return user_can( (int) $user_id, 'edit_post', (int) $post_id );
}
