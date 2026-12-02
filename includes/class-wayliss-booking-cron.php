<?php
/**
 * Light daily WP-Cron task: installation check + configuration refresh (can be disabled).
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schedules and runs the daily check.
 */
class Wayliss_Booking_Cron {

	const HOOK = 'wayliss_booking_daily_check';

	/**
	 * Schedules the task when the site is connected and the option is on, removes it otherwise.
	 */
	public static function sync() {
		$settings = Wayliss_Booking_Store::settings();
		if ( Wayliss_Booking_Store::is_connected() && ! empty( $settings['auto_check'] ) ) {
			if ( ! wp_next_scheduled( self::HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
			}
		} else {
			self::unschedule();
		}
	}

	/**
	 * Removes the task.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Daily run.
	 */
	public static function run() {
		if ( ! Wayliss_Booking_Store::is_connected() ) {
			self::unschedule();
			return;
		}
		$settings = Wayliss_Booking_Store::settings();
		if ( empty( $settings['auto_check'] ) ) {
			self::unschedule();
			return;
		}
		Wayliss_Booking_Api::config( true );
		if ( Wayliss_Booking_Store::is_connected() ) {
			Wayliss_Booking_Api::install_check();
		}
	}
}
