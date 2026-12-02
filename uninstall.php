<?php
/**
 * Uninstall: removes every option, transient and scheduled task of the plugin (each site of a multisite network).
 *
 * The connection is not revoked on WAYLISS from here (no remote call at uninstall): disconnect first, or revoke it in
 * the WAYLISS space (Integrations).
 *
 * @package WaylissBooking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes the data of the current site.
 */
function wayliss_booking_uninstall_site() {
	$options    = array(
		'wayliss_booking_token',
		'wayliss_booking_connection',
		'wayliss_booking_config_last',
		'wayliss_booking_install_status',
		'wayliss_booking_settings',
	);
	$transients = array( 'wayliss_booking_config', 'wayliss_booking_backoff' );
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	foreach ( $transients as $transient ) {
		delete_transient( $transient );
	}
	wp_clear_scheduled_hook( 'wayliss_booking_daily_check' );
}

if ( is_multisite() ) {
	$wayliss_booking_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wayliss_booking_site_ids as $wayliss_booking_site_id ) {
		switch_to_blog( (int) $wayliss_booking_site_id );
		wayliss_booking_uninstall_site();
		restore_current_blog();
	}
} else {
	wayliss_booking_uninstall_site();
}
