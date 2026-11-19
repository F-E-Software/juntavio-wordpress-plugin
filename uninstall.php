<?php
/**
 * Removes the plugin's data when it is deleted from the Plugins screen.
 *
 * Runs only on deletion (not on deactivation). Deletes the settings (including
 * the API key), the cache version counter, the admin notice and every cached
 * API response. On multisite, each site is cleaned.
 *
 * Cached responses stored in a persistent object cache (Redis, Memcached)
 * cannot be listed; they expire on their own within a day.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Deletes the plugin's options and transients for the current site.
 *
 * @return void
 */
function juntavio_events_uninstall_site() {
	global $wpdb;

	delete_option( 'juntavio_events_settings' );
	delete_option( 'juntavio_events_cache_version' );
	delete_transient( 'juntavio_events_notice' );

	// Cached API responses: transients named jv_ev_<hash> (see JV_Events_Cache).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup of this plugin's own rows.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_jv_ev_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_jv_ev_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	$juntavio_events_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0, // All sites, not the default first 100.
		)
	);
	foreach ( $juntavio_events_sites as $juntavio_events_site_id ) {
		switch_to_blog( $juntavio_events_site_id );
		juntavio_events_uninstall_site();
		restore_current_blog();
	}
} else {
	juntavio_events_uninstall_site();
}
