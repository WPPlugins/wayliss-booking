<?php
/**
 * Local storage: options, transients and settings of the plugin.
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every option and transient owned by the plugin lives here (also used by uninstall.php).
 */
class Wayliss_Booking_Store {

	/** Bearer token `wlit_…` (never autoloaded, never displayed again). */
	const OPT_TOKEN = 'wayliss_booking_token';

	/** Non secret connection facts: property name, token prefix, origin, connection date, remote state. */
	const OPT_CONNECTION = 'wayliss_booking_connection';

	/** Last valid remote configuration (served when the API is temporarily unreachable). */
	const OPT_CONFIG_LAST = 'wayliss_booking_config_last';

	/** Last installation check result. */
	const OPT_INSTALL = 'wayliss_booking_install_status';

	/** Display settings (Settings API). */
	const OPT_SETTINGS = 'wayliss_booking_settings';

	/** Cached remote configuration (10 minutes). */
	const TRANSIENT_CONFIG = 'wayliss_booking_config';

	/** Short back-off after an API failure (avoids one request per page view). */
	const TRANSIENT_BACKOFF = 'wayliss_booking_backoff';

	/**
	 * All option names, for uninstall.
	 *
	 * @return string[]
	 */
	public static function option_names() {
		return array( self::OPT_TOKEN, self::OPT_CONNECTION, self::OPT_CONFIG_LAST, self::OPT_INSTALL, self::OPT_SETTINGS );
	}

	/**
	 * All transient names, for uninstall.
	 *
	 * @return string[]
	 */
	public static function transient_names() {
		return array( self::TRANSIENT_CONFIG, self::TRANSIENT_BACKOFF );
	}

	/**
	 * Writes an option that must never be autoloaded.
	 *
	 * @param string $name  Option name.
	 * @param mixed  $value Value.
	 */
	public static function put( $name, $value ) {
		if ( false === get_option( $name, false ) ) {
			add_option( $name, $value, '', 'no' );
		} else {
			update_option( $name, $value, false );
		}
	}

	/**
	 * Bearer token, or empty string.
	 *
	 * @return string
	 */
	public static function token() {
		$token = get_option( self::OPT_TOKEN, '' );
		return is_string( $token ) && Wayliss_Booking_Api::is_token( $token ) ? $token : '';
	}

	/**
	 * Whether the site holds a token.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return '' !== self::token();
	}

	/**
	 * Connection facts (never the token).
	 *
	 * @return array
	 */
	public static function connection() {
		$c = get_option( self::OPT_CONNECTION, array() );
		return wp_parse_args(
			is_array( $c ) ? $c : array(),
			array(
				'property_name' => '',
				'token_prefix'  => '',
				'origin'        => '',
				'connected_at'  => 0,
				'remote_state'  => 'ok',
			)
		);
	}

	/**
	 * Updates the remote state: ok, revoked (401), forbidden (403), inactive (409), rate_limited (429), unreachable.
	 *
	 * @param string $state State.
	 */
	public static function set_remote_state( $state ) {
		$c = self::connection();
		if ( $c['remote_state'] === $state ) {
			return;
		}
		$c['remote_state'] = $state;
		self::put( self::OPT_CONNECTION, $c );
	}

	/**
	 * Saves a new connection.
	 *
	 * @param string $token         Bearer token.
	 * @param string $property_name Property name returned by WAYLISS.
	 * @param string $origin        Site origin sent as external_ref.
	 */
	public static function save_connection( $token, $property_name, $origin ) {
		self::put( self::OPT_TOKEN, $token );
		self::put(
			self::OPT_CONNECTION,
			array(
				'property_name' => $property_name,
				'token_prefix'  => substr( $token, 0, 8 ),
				'origin'        => $origin,
				'connected_at'  => time(),
				'remote_state'  => 'ok',
			)
		);
		self::forget_config();
		delete_option( self::OPT_CONFIG_LAST );
		delete_option( self::OPT_INSTALL );
	}

	/**
	 * Removes every local trace of the connection.
	 */
	public static function clear_connection() {
		delete_option( self::OPT_TOKEN );
		delete_option( self::OPT_CONNECTION );
		delete_option( self::OPT_CONFIG_LAST );
		delete_option( self::OPT_INSTALL );
		self::forget_config();
	}

	/**
	 * Drops the cached configuration.
	 */
	public static function forget_config() {
		delete_transient( self::TRANSIENT_CONFIG );
		delete_transient( self::TRANSIENT_BACKOFF );
	}

	/**
	 * Default display settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'float_enabled'    => 0,
			'float_position'   => 'right',
			'float_link'       => '',
			'float_lang'       => '',
			'float_label'      => '',
			'powered_by'       => 0,
			'auto_check'       => 1,
		);
	}

	/**
	 * Display settings merged with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPT_SETTINGS, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::default_settings() );
	}

	/**
	 * Sanitizes the settings form (register_setting callback).
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::default_settings();

		$out['float_enabled'] = empty( $input['float_enabled'] ) ? 0 : 1;
		$out['powered_by']    = empty( $input['powered_by'] ) ? 0 : 1;
		$out['auto_check']    = empty( $input['auto_check'] ) ? 0 : 1;

		$position              = isset( $input['float_position'] ) ? sanitize_key( $input['float_position'] ) : 'right';
		$out['float_position'] = in_array( $position, array( 'left', 'right' ), true ) ? $position : 'right';

		$link              = isset( $input['float_link'] ) ? sanitize_text_field( wp_unslash( $input['float_link'] ) ) : '';
		$out['float_link'] = Wayliss_Booking_Api::is_link_code( $link ) ? $link : '';

		$lang              = isset( $input['float_lang'] ) ? sanitize_key( $input['float_lang'] ) : '';
		$out['float_lang'] = in_array( $lang, Wayliss_Booking_Api::LOCALES, true ) ? $lang : '';

		$label              = isset( $input['float_label'] ) ? sanitize_text_field( wp_unslash( $input['float_label'] ) ) : '';
		$out['float_label'] = Wayliss_Booking_Render::clean_label( $label );

		return $out;
	}
}
