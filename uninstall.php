<?php
/**
 * Uninstall Post Visibility Control.
 *
 * Runs when the plugin is deleted from the Plugins screen, which WordPress only allows to someone
 * with the delete_plugins capability, a network administrator on a network. Everything the plugin
 * ever wrote goes: its two options and the visibility of every post, in every site of a network.
 * Deleting the plugin is not the same as deactivating it, and WordPress says that the data goes
 * before it does anything.
 *
 * @package PostVisibilityControl
 * @since 1.2.0
 */

// Nothing happens here unless WordPress is the one asking.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

define( 'AYUDAWP_PVC_UNINSTALL_BATCH', 500 );

/**
 * Removes everything the plugin wrote in the current site.
 *
 * @since 1.2.0
 */
function ayudawp_pvc_uninstall_site() {
	global $wpdb;

	delete_option( 'ayudawp_pvc_notice_dismissed' );
	delete_option( 'ayudawp_pvc_excluded_ids_version' );

	/*
	 * The visibility of every post, in batches. delete_post_meta_by_key() puts every meta_id of the
	 * site inside a single IN list (wp-includes/meta.php:514 in the 7.1.5), which on a site with
	 * hundreds of thousands of posts goes over max_allowed_packet, and then nothing is deleted and
	 * nobody is told. The ids are read before each DELETE only to drop their entry of the post_meta
	 * cache group, which a persistent object cache would otherwise keep serving.
	 */
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- No API deletes a meta key in batches, and this one is removing the cache, not using it. See the comment above.
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT %d",
				'_ayudawp_visibility',
				AYUDAWP_PVC_UNINSTALL_BATCH
			)
		);

		if ( ! $post_ids ) {
			break;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Same as above.
		$deleted = (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s LIMIT %d",
				'_ayudawp_visibility',
				AYUDAWP_PVC_UNINSTALL_BATCH
			)
		);

		foreach ( $post_ids as $post_id ) {
			wp_cache_delete( (int) $post_id, 'post_meta' );
		}

		/*
		 * While it makes progress. A failed query gives 0 here, so the loop ends instead of asking
		 * for the same rows for ever.
		 */
	} while ( $deleted > 0 );
}

if ( ! is_multisite() ) {
	ayudawp_pvc_uninstall_site();

	return;
}

/*
 * On a network this file runs once, in whichever site WordPress happens to be in, so every site is
 * visited. In batches too, because get_sites() without a limit brings every site into memory.
 */
$ayudawp_pvc_offset = 0;

do {
	$ayudawp_pvc_site_ids = get_sites(
		array(
			'fields'                 => 'ids',
			'number'                 => AYUDAWP_PVC_UNINSTALL_BATCH,
			'offset'                 => $ayudawp_pvc_offset,
			'orderby'                => 'id',
			'update_site_meta_cache' => false,
		)
	);

	foreach ( $ayudawp_pvc_site_ids as $ayudawp_pvc_site_id ) {
		switch_to_blog( (int) $ayudawp_pvc_site_id );
		ayudawp_pvc_uninstall_site();
		restore_current_blog();
	}

	$ayudawp_pvc_offset += AYUDAWP_PVC_UNINSTALL_BATCH;
} while ( count( $ayudawp_pvc_site_ids ) === AYUDAWP_PVC_UNINSTALL_BATCH );
