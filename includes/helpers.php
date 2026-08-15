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
