<?php
/**
 * Removes everything the plugin stored when it is deleted from the Plugins screen:
 * the settings, the monthly counts, the list of recent checks, the first-run
 * answers, the "do not show again" choices of each user and the one-time notices.
 * The short-lived rate-limit codes (transients) expire by themselves within 10 minutes.
 * On a multisite network, every site is cleaned up. The plugin stores nothing network-wide.
 *
 * @package EigyoGuard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$eigyo_guard_clean_site = static function () {
	delete_option( 'eigyo_guard_settings' );
	delete_option( 'eigyo_guard_stats' );
	delete_option( 'eigyo_guard_log' );
	delete_option( 'eigyo_guard_state' );
	foreach ( get_users(
		array(
			'capability' => 'manage_options',
			'fields'     => 'ID',
		)
	) as $eigyo_guard_user_id ) {
		delete_transient( 'eigyo_guard_learned_' . $eigyo_guard_user_id );
		delete_transient( 'eigyo_guard_notice_' . $eigyo_guard_user_id );
	}
};

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $eigyo_guard_site_id ) {
		switch_to_blog( (int) $eigyo_guard_site_id );
		$eigyo_guard_clean_site();
		restore_current_blog();
	}
} else {
	$eigyo_guard_clean_site();
}

// User meta is shared by all sites of a network: once is enough.
delete_metadata( 'user', 0, 'eigyo_guard_dismissed', '', true );
