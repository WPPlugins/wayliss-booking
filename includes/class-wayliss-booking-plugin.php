<?php
/**
 * Hooks of the plugin.
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap.
 */
class Wayliss_Booking_Plugin {

	const BLOCK = 'wayliss-booking/booking';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'on_init' ) );
		add_action( 'wp_footer', array( 'Wayliss_Booking_Render', 'print_float' ), 5 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_action( Wayliss_Booking_Cron::HOOK, array( 'Wayliss_Booking_Cron', 'run' ) );
		add_action( 'update_option_' . Wayliss_Booking_Store::OPT_SETTINGS, array( 'Wayliss_Booking_Cron', 'sync' ) );
		add_action( 'add_option_' . Wayliss_Booking_Store::OPT_SETTINGS, array( 'Wayliss_Booking_Cron', 'sync' ) );
		if ( is_admin() ) {
			Wayliss_Booking_Admin::init();
		}
	}

	/**
	 * Text domain, assets, block and shortcode.
	 */
	public static function on_init() {
		// Bundled French translation until translate.wordpress.org language packs take over.
		load_plugin_textdomain( 'wayliss-booking', false, dirname( plugin_basename( WAYLISS_BOOKING_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		Wayliss_Booking_Render::register_assets();
		register_block_type( WAYLISS_BOOKING_DIR . 'blocks/booking' );
		add_shortcode( 'wayliss_booking', array( 'Wayliss_Booking_Render', 'shortcode' ) );
	}

	/**
	 * Data for the block editor (Smart Links and languages from the cached configuration) and script translations.
	 */
	public static function editor_data() {
		$handle = generate_block_asset_handle( self::BLOCK, 'editorScript' );
		$config = Wayliss_Booking_Store::is_connected() ? Wayliss_Booking_Api::config() : null;
		$links  = array();
		if ( $config ) {
			foreach ( $config['links'] as $link ) {
				if ( $link['active'] ) {
					$links[] = array(
						'code' => $link['code'],
						'name' => $link['name'],
					);
				}
			}
		}
		$data = array(
			'connected'    => null !== $config,
			'embedAllowed' => $config ? (bool) $config['embed_allowed'] : false,
			'links'        => $links,
			'locales'      => $config ? $config['locales'] : array(),
			'settingsUrl'  => admin_url( 'options-general.php?page=wayliss-booking' ),
		);
		wp_add_inline_script( $handle, 'window.waylissBookingEditor = ' . wp_json_encode( $data ) . ';', 'before' );
		wp_set_script_translations( $handle, 'wayliss-booking', WAYLISS_BOOKING_DIR . 'languages' );
	}

	/**
	 * Activation: no remote call; the daily task is scheduled only for a connected site.
	 */
	public static function activate() {
		Wayliss_Booking_Cron::sync();
	}

	/**
	 * Deactivation: removes the daily task.
	 */
	public static function deactivate() {
		Wayliss_Booking_Cron::unschedule();
	}
}
