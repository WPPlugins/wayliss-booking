<?php
/**
 * Plugin Name:       WAYLISS Booking
 * Plugin URI:        https://wayliss.com/fr/integrations
 * Description:       Add the WAYLISS Booking Link to your site: transfer request button, embedded form, link or floating button, connected with a pairing code from your WAYLISS space.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            WAYLISS
 * Author URI:        https://wayliss.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wayliss-booking
 * Domain Path:       /languages
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WAYLISS_BOOKING_VERSION', '1.0.0' );
define( 'WAYLISS_BOOKING_FILE', __FILE__ );
define( 'WAYLISS_BOOKING_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAYLISS_BOOKING_URL', plugin_dir_url( __FILE__ ) );

require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-store.php';
require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-api.php';
require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-render.php';
require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-cron.php';
require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-admin.php';
require_once WAYLISS_BOOKING_DIR . 'includes/class-wayliss-booking-plugin.php';

register_activation_hook( __FILE__, array( 'Wayliss_Booking_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Wayliss_Booking_Plugin', 'deactivate' ) );

Wayliss_Booking_Plugin::init();
