<?php
/**
 * Client of the WAYLISS integration API (/hotel/api/integrations/v1).
 *
 * No request is ever sent before an administrator has entered a pairing code.
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTTP calls to WAYLISS and validation of every value received.
 */
class Wayliss_Booking_Api {

	/** Production API base. Override with the WAYLISS_BOOKING_API_BASE constant (wp-config.php) for pre-production. */
	const DEFAULT_BASE = 'https://app.wayliss.com/hotel/api/integrations/v1';

	/** Languages supported by the Booking Link. */
	const LOCALES = array( 'fr', 'en', 'ar' );

	/** Remote configuration cache lifetime. */
	const CONFIG_TTL = 600;

	/** Back-off after a temporary failure. */
	const BACKOFF_TTL = 120;

	/**
	 * API base URL without trailing slash.
	 *
	 * @return string
	 */
	public static function base() {
		if ( defined( 'WAYLISS_BOOKING_API_BASE' ) && is_string( WAYLISS_BOOKING_API_BASE ) && '' !== WAYLISS_BOOKING_API_BASE ) {
			return untrailingslashit( WAYLISS_BOOKING_API_BASE );
		}
		return self::DEFAULT_BASE;
	}

	/**
	 * Plain http is accepted only when a custom API base is defined on http (local tests).
	 *
	 * @return bool
	 */
	public static function allows_http() {
		return 0 === strpos( self::base(), 'http://' );
	}

	/**
	 * Whether a string is a WAYLISS integration token.
	 *
	 * @param string $token Value.
	 * @return bool
	 */
	public static function is_token( $token ) {
		return is_string( $token ) && 1 === preg_match( '/^wlit_[A-Za-z0-9_-]{20,128}$/', $token );
	}

	/**
	 * Smart Link code, as accepted by the booking.v1.js loader.
	 *
	 * @param string $code Value.
	 * @return bool
	 */
	public static function is_link_code( $code ) {
		return is_string( $code ) && 1 === preg_match( '/^[a-z0-9]{10}$/', $code );
	}

	/**
	 * Normalizes a pairing code typed by the administrator to XXXX-XXXX-XXXX, or returns ''.
	 *
	 * @param string $raw Typed value.
	 * @return string
	 */
	public static function normalize_pairing_code( $raw ) {
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $raw ) );
		if ( 1 !== preg_match( '/^[A-Z0-9]{12}$/', $code ) ) {
			return '';
		}
		return substr( $code, 0, 4 ) . '-' . substr( $code, 4, 4 ) . '-' . substr( $code, 8, 4 );
	}

	/**
	 * Origin of this site (scheme://host[:port]), sent as external_ref.
	 *
	 * @return string
	 */
	public static function site_origin() {
		$parts = wp_parse_url( home_url( '/' ) );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		$origin = strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );
		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . (int) $parts['port'];
		}
		return $origin;
	}

	/**
	 * Sends one request.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path under the API base.
	 * @param array|null $body   JSON body.
	 * @param string     $token  Bearer token ('' for /pair).
	 * @return array { code:int, data:array, error:string } — error is '' on success.
	 */
	public static function request( $method, $path, $body = null, $token = '' ) {
		$args = array(
			'method'      => $method,
			'timeout'     => 5,
			'redirection' => 0,
			'user-agent'  => 'WaylissBooking/' . WAYLISS_BOOKING_VERSION . '; WordPress',
			'headers'     => array( 'Accept' => 'application/json' ),
		);
		if ( '' !== $token ) {
			$args['headers']['Authorization'] = 'Bearer ' . $token;
		}
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$response = wp_remote_request( self::base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return array(
				'code'  => 0,
				'data'  => array(),
				'error' => 'unreachable',
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();

		if ( $code >= 200 && $code < 300 ) {
			return array(
				'code'  => $code,
				'data'  => $data,
				'error' => '',
			);
		}

		$map = array(
			400 => 'invalid_request',
			401 => 'revoked',
			403 => 'forbidden',
			404 => 'not_found',
			409 => 'inactive',
			429 => 'rate_limited',
		);
		return array(
			'code'  => $code,
			'data'  => $data,
			'error' => isset( $map[ $code ] ) ? $map[ $code ] : 'server_error',
		);
	}

	/**
	 * Exchanges a pairing code for a token. Stores the connection on success.
	 *
	 * @param string $code Normalized pairing code.
	 * @return string '' on success, otherwise an error code.
	 */
	public static function pair( $code ) {
		$origin = self::site_origin();
		$res    = self::request(
			'POST',
			'/pair',
			array(
				'code'         => $code,
				'kind'         => 'wordpress',
				'external_ref' => $origin,
				'label'        => self::site_label(),
			)
		);
		if ( '' !== $res['error'] ) {
			// 401 on /pair means a wrong, expired or burnt code.
			return 'revoked' === $res['error'] ? 'bad_code' : $res['error'];
		}
		$token = isset( $res['data']['token'] ) ? (string) $res['data']['token'] : '';
		if ( ! self::is_token( $token ) ) {
			return 'server_error';
		}
		$name = isset( $res['data']['property']['name'] ) ? sanitize_text_field( (string) $res['data']['property']['name'] ) : '';
		Wayliss_Booking_Store::save_connection( $token, $name, $origin );
		return '';
	}

	/**
	 * Site name, cut to the 80 characters accepted by WAYLISS.
	 *
	 * @return string
	 */
	public static function site_label() {
		$label = wp_strip_all_tags( html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) );
		$label = trim( preg_replace( '/\s+/', ' ', $label ) );
		if ( '' === $label ) {
			$label = 'WordPress';
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 80 ) : substr( $label, 0, 80 );
	}

	/**
	 * Revokes the connection on WAYLISS, then always forgets it locally.
	 *
	 * @return bool Whether WAYLISS confirmed (or the token was already invalid).
	 */
	public static function disconnect() {
		$token = Wayliss_Booking_Store::token();
		$ok    = true;
		if ( '' !== $token ) {
			$res = self::request( 'DELETE', '/connection', null, $token );
			$ok  = '' === $res['error'] || 'revoked' === $res['error'];
		}
		Wayliss_Booking_Store::clear_connection();
		Wayliss_Booking_Cron::unschedule();
		return $ok;
	}

	/**
	 * Remote configuration, from cache when possible.
	 *
	 * Returns null when the site is not connected, the connection was revoked or the module is inactive.
	 * On a temporary failure (network, 429, 5xx) the last valid configuration is served.
	 *
	 * @param bool $force Bypass the cache (admin « Refresh » button).
	 * @return array|null
	 */
	public static function config( $force = false ) {
		$token = Wayliss_Booking_Store::token();
		if ( '' === $token ) {
			return null;
		}

		if ( ! $force ) {
			$cached = get_transient( Wayliss_Booking_Store::TRANSIENT_CONFIG );
			if ( is_array( $cached ) ) {
				return $cached;
			}
			if ( false !== get_transient( Wayliss_Booking_Store::TRANSIENT_BACKOFF ) ) {
				return self::fallback_config();
			}
		}

		$res = self::request( 'GET', '/booking-link', null, $token );
		if ( '' === $res['error'] ) {
			$config = self::sanitize_config( $res['data'] );
			if ( null === $config ) {
				set_transient( Wayliss_Booking_Store::TRANSIENT_BACKOFF, 'invalid', self::BACKOFF_TTL );
				Wayliss_Booking_Store::set_remote_state( 'invalid' );
				return self::fallback_config();
			}
			$config['fetched_at'] = time();
			set_transient( Wayliss_Booking_Store::TRANSIENT_CONFIG, $config, self::CONFIG_TTL );
			delete_transient( Wayliss_Booking_Store::TRANSIENT_BACKOFF );
			Wayliss_Booking_Store::put( Wayliss_Booking_Store::OPT_CONFIG_LAST, $config );
			Wayliss_Booking_Store::set_remote_state( 'ok' );
			return $config;
		}

		Wayliss_Booking_Store::set_remote_state( $res['error'] );
		if ( in_array( $res['error'], array( 'revoked', 'forbidden', 'inactive' ), true ) ) {
			// Definitive answers: nothing is displayed to visitors until the situation changes.
			delete_transient( Wayliss_Booking_Store::TRANSIENT_CONFIG );
			delete_option( Wayliss_Booking_Store::OPT_CONFIG_LAST );
			set_transient( Wayliss_Booking_Store::TRANSIENT_BACKOFF, $res['error'], self::BACKOFF_TTL );
			return null;
		}
		set_transient( Wayliss_Booking_Store::TRANSIENT_BACKOFF, $res['error'], self::BACKOFF_TTL );
		return self::fallback_config();
	}

	/**
	 * Last valid configuration, unless the remote state says it must not be used.
	 *
	 * @return array|null
	 */
	private static function fallback_config() {
		$state = Wayliss_Booking_Store::connection()['remote_state'];
		if ( in_array( $state, array( 'revoked', 'forbidden', 'inactive' ), true ) ) {
			return null;
		}
		$last = get_option( Wayliss_Booking_Store::OPT_CONFIG_LAST, null );
		return is_array( $last ) ? $last : null;
	}

	/**
	 * Accepts only the expected shape; every value is validated.
	 *
	 * @param array $data Decoded JSON.
	 * @return array|null
	 */
	public static function sanitize_config( $data ) {
		if ( ! is_array( $data ) ) {
			return null;
		}
		$public_id = isset( $data['public_id'] ) ? (string) $data['public_id'] : '';
		if ( 1 !== preg_match( '/^[a-z0-9]{16}$/', $public_id ) ) {
			return null;
		}
		$handle = isset( $data['handle'] ) ? (string) $data['handle'] : '';
		if ( 1 !== preg_match( '/^[a-z0-9][a-z0-9-]{1,38}[a-z0-9]$/', $handle ) ) {
			$handle = $public_id;
		}

		$public_url = isset( $data['public_url'] ) ? self::clean_url( (string) $data['public_url'] ) : '';
		$script_url = isset( $data['widget_script_url'] ) ? self::clean_url( (string) $data['widget_script_url'] ) : '';
		if ( '' === $public_url ) {
			return null;
		}
		$script_path = (string) wp_parse_url( $script_url, PHP_URL_PATH );
		if ( '' !== $script_url && 1 !== preg_match( '#/widgets/booking\.v1\.js$#', $script_path ) ) {
			$script_url = '';
		}

		$color = isset( $data['primary_color'] ) ? (string) $data['primary_color'] : '';
		if ( 1 !== preg_match( '/^#[0-9A-Fa-f]{6}$/', $color ) ) {
			$color = '#1F535E';
		}

		$locales = array();
		if ( isset( $data['locales'] ) && is_array( $data['locales'] ) ) {
			foreach ( $data['locales'] as $locale ) {
				if ( is_string( $locale ) && in_array( $locale, self::LOCALES, true ) && ! in_array( $locale, $locales, true ) ) {
					$locales[] = $locale;
				}
			}
		}

		$links = array();
		if ( isset( $data['links'] ) && is_array( $data['links'] ) ) {
			foreach ( $data['links'] as $link ) {
				if ( ! is_array( $link ) || ! isset( $link['code'] ) || ! self::is_link_code( (string) $link['code'] ) ) {
					continue;
				}
				$links[] = array(
					'code'   => (string) $link['code'],
					'kind'   => isset( $link['kind'] ) ? sanitize_key( (string) $link['kind'] ) : '',
					'name'   => isset( $link['name'] ) ? sanitize_text_field( (string) $link['name'] ) : '',
					'active' => ! empty( $link['active'] ),
				);
				if ( count( $links ) >= 100 ) {
					break;
				}
			}
		}

		$services = array();
		if ( isset( $data['services'] ) && is_array( $data['services'] ) ) {
			foreach ( $data['services'] as $service ) {
				if ( is_string( $service ) ) {
					$services[] = sanitize_key( $service );
				}
			}
		}

		return array(
			'public_id'         => $public_id,
			'handle'            => $handle,
			'display_name'      => isset( $data['display_name'] ) ? sanitize_text_field( (string) $data['display_name'] ) : '',
			'primary_color'     => $color,
			'locales'           => $locales,
			'services'          => array_slice( array_unique( $services ), 0, 20 ),
			'links'             => $links,
			'public_url'        => untrailingslashit( $public_url ),
			'widget_script_url' => $script_url,
			'embed_allowed'     => ! empty( $data['embed_allowed'] ),
		);
	}

	/**
	 * Absolute https URL (http only in local tests), without query nor fragment, or ''.
	 *
	 * @param string $url Value.
	 * @return string
	 */
	private static function clean_url( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		$scheme = strtolower( $parts['scheme'] );
		if ( 'https' !== $scheme && ! ( 'http' === $scheme && self::allows_http() ) ) {
			return '';
		}
		$out = $scheme . '://' . strtolower( $parts['host'] ) . ( empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'] );
		$out .= isset( $parts['path'] ) ? $parts['path'] : '';
		return esc_url_raw( $out, array( 'http', 'https' ) );
	}

	/**
	 * Asks WAYLISS to check that the Booking Link is installed on the home page. Stores the result.
	 *
	 * @return array { status:string, reason:string, checked_at:int }
	 */
	public static function install_check() {
		$token = Wayliss_Booking_Store::token();
		if ( '' === $token ) {
			return array(
				'status'     => 'not_connected',
				'reason'     => '',
				'checked_at' => time(),
			);
		}
		$res = self::request( 'POST', '/install-check', array( 'page_url' => home_url( '/' ) ), $token );
		if ( '' === $res['error'] ) {
			// The WAYLISS API answers { install_status, reason } (apps/hotel/src/lib/integrations/api.ts); "status" kept as fallback.
			$raw    = isset( $res['data']['install_status'] ) ? $res['data']['install_status'] : ( isset( $res['data']['status'] ) ? $res['data']['status'] : '' );
			$status = sanitize_key( (string) $raw );
			if ( ! in_array( $status, array( 'detected', 'not_installed', 'config_error', 'unreachable' ), true ) ) {
				$status = 'unknown';
			}
			$reason = isset( $res['data']['reason'] ) ? sanitize_key( (string) $res['data']['reason'] ) : '';
		} else {
			Wayliss_Booking_Store::set_remote_state( $res['error'] );
			$status = 'error';
			$reason = $res['error'];
		}
		$result = array(
			'status'     => $status,
			'reason'     => substr( $reason, 0, 60 ),
			'checked_at' => time(),
		);
		Wayliss_Booking_Store::put( Wayliss_Booking_Store::OPT_INSTALL, $result );
		return $result;
	}
}
