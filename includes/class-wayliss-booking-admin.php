<?php
/**
 * Settings page: pairing, remote configuration, installation check, floating button and display options.
 *
 * Connection actions go through admin-post.php (nonce + manage_options); the pairing code is never stored and the
 * token is never displayed again.
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Administration screens.
 */
class Wayliss_Booking_Admin {

	const PAGE  = 'wayliss-booking';
	const GROUP = 'wayliss_booking';

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'global_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WAYLISS_BOOKING_FILE ), array( __CLASS__, 'action_links' ) );
		foreach ( array( 'pair', 'disconnect', 'refresh', 'install_check' ) as $action ) {
			add_action( 'admin_post_wayliss_booking_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	/**
	 * Settings → WAYLISS Booking.
	 */
	public static function menu() {
		add_options_page(
			__( 'WAYLISS Booking', 'wayliss-booking' ),
			__( 'WAYLISS Booking', 'wayliss-booking' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Link « Settings » in the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'wayliss-booking' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin stylesheet, on the plugin page only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wayliss-booking-admin', WAYLISS_BOOKING_URL . 'assets/css/admin.css', array(), WAYLISS_BOOKING_VERSION );
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $message Optional message code.
	 * @return string
	 */
	public static function page_url( $message = '' ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );
		return '' === $message ? $url : add_query_arg( 'wayliss_booking_msg', $message, $url );
	}

	/**
	 * Display settings (Settings API).
	 */
	public static function register_settings() {
		register_setting(
			self::GROUP,
			Wayliss_Booking_Store::OPT_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Wayliss_Booking_Store', 'sanitize_settings' ),
				'default'           => Wayliss_Booking_Store::default_settings(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section( 'wayliss_booking_float', __( 'Floating button', 'wayliss-booking' ), array( __CLASS__, 'section_float' ), self::PAGE );
		add_settings_field( 'float_enabled', __( 'Display', 'wayliss-booking' ), array( __CLASS__, 'field_float_enabled' ), self::PAGE, 'wayliss_booking_float' );
		add_settings_field( 'float_position', __( 'Position', 'wayliss-booking' ), array( __CLASS__, 'field_float_position' ), self::PAGE, 'wayliss_booking_float' );
		add_settings_field( 'float_link', __( 'Smart Link', 'wayliss-booking' ), array( __CLASS__, 'field_float_link' ), self::PAGE, 'wayliss_booking_float' );
		add_settings_field( 'float_lang', __( 'Language', 'wayliss-booking' ), array( __CLASS__, 'field_float_lang' ), self::PAGE, 'wayliss_booking_float' );
		add_settings_field( 'float_label', __( 'Button label', 'wayliss-booking' ), array( __CLASS__, 'field_float_label' ), self::PAGE, 'wayliss_booking_float' );

		add_settings_section( 'wayliss_booking_options', __( 'Options', 'wayliss-booking' ), '__return_false', self::PAGE );
		add_settings_field( 'powered_by', __( 'Credit link', 'wayliss-booking' ), array( __CLASS__, 'field_powered_by' ), self::PAGE, 'wayliss_booking_options' );
		add_settings_field( 'auto_check', __( 'Daily check', 'wayliss-booking' ), array( __CLASS__, 'field_auto_check' ), self::PAGE, 'wayliss_booking_options' );
	}

	/**
	 * Name attribute of a settings field.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function name( $key ) {
		return Wayliss_Booking_Store::OPT_SETTINGS . '[' . $key . ']';
	}

	/** Floating section intro. */
	public static function section_float() {
		echo '<p>' . esc_html__( 'A button fixed in a corner of every page of the site.', 'wayliss-booking' ) . '</p>';
	}

	/** Field. */
	public static function field_float_enabled() {
		$s = Wayliss_Booking_Store::settings();
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( self::name( 'float_enabled' ) ),
			checked( 1, (int) $s['float_enabled'], false ),
			esc_html__( 'Show the floating button on every page', 'wayliss-booking' )
		);
	}

	/** Field. */
	public static function field_float_position() {
		$s       = Wayliss_Booking_Store::settings();
		$choices = array(
			'right' => __( 'Bottom right', 'wayliss-booking' ),
			'left'  => __( 'Bottom left', 'wayliss-booking' ),
		);
		echo '<select name="' . esc_attr( self::name( 'float_position' ) ) . '">';
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $s['float_position'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/** Field. */
	public static function field_float_link() {
		$s      = Wayliss_Booking_Store::settings();
		$config = Wayliss_Booking_Store::is_connected() ? Wayliss_Booking_Api::config() : null;
		echo '<select name="' . esc_attr( self::name( 'float_link' ) ) . '">';
		echo '<option value="">' . esc_html__( 'Main Booking Link', 'wayliss-booking' ) . '</option>';
		if ( $config ) {
			foreach ( $config['links'] as $link ) {
				if ( $link['active'] || $link['code'] === $s['float_link'] ) {
					echo '<option value="' . esc_attr( $link['code'] ) . '" ' . selected( $s['float_link'], $link['code'], false ) . '>' . esc_html( $link['name'] . ' (' . $link['code'] . ')' ) . '</option>';
				}
			}
		}
		echo '</select>';
	}

	/** Field. */
	public static function field_float_lang() {
		$s      = Wayliss_Booking_Store::settings();
		$config = Wayliss_Booking_Store::is_connected() ? Wayliss_Booking_Api::config() : null;
		self::lang_select( self::name( 'float_lang' ), $s['float_lang'], $config ? $config['locales'] : Wayliss_Booking_Api::LOCALES );
		echo '<p class="description">' . esc_html__( 'Applied to the booking page opened by the link. The embedded form follows the language set in your WAYLISS space.', 'wayliss-booking' ) . '</p>';
	}

	/**
	 * Language select.
	 *
	 * @param string   $name    Field name.
	 * @param string   $current Current value.
	 * @param string[] $locales Allowed locales.
	 */
	private static function lang_select( $name, $current, $locales ) {
		$names = self::locale_names();
		echo '<select name="' . esc_attr( $name ) . '">';
		echo '<option value="">' . esc_html__( 'Default language', 'wayliss-booking' ) . '</option>';
		foreach ( $locales as $locale ) {
			echo '<option value="' . esc_attr( $locale ) . '" ' . selected( $current, $locale, false ) . '>' . esc_html( $names[ $locale ] ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Locale names.
	 *
	 * @return array
	 */
	private static function locale_names() {
		return array(
			'fr' => __( 'French', 'wayliss-booking' ),
			'en' => __( 'English', 'wayliss-booking' ),
			'ar' => __( 'Arabic', 'wayliss-booking' ),
		);
	}

	/** Field. */
	public static function field_float_label() {
		$s = Wayliss_Booking_Store::settings();
		printf(
			'<input type="text" class="regular-text" maxlength="60" name="%1$s" value="%2$s" placeholder="%3$s">',
			esc_attr( self::name( 'float_label' ) ),
			esc_attr( $s['float_label'] ),
			esc_attr( Wayliss_Booking_Render::default_label() )
		);
	}

	/** Field. */
	public static function field_powered_by() {
		$s = Wayliss_Booking_Store::settings();
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( self::name( 'powered_by' ) ),
			checked( 1, (int) $s['powered_by'], false ),
			esc_html__( 'Show a « Powered by WAYLISS » link under the button and the form (off by default)', 'wayliss-booking' )
		);
	}

	/** Field. */
	public static function field_auto_check() {
		$s = Wayliss_Booking_Store::settings();
		printf(
			'<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>',
			esc_attr( self::name( 'auto_check' ) ),
			checked( 1, (int) $s['auto_check'], false ),
			esc_html__( 'Check the installation and refresh the configuration once a day (WP-Cron)', 'wayliss-booking' )
		);
	}

	/**
	 * Common guard of the admin-post handlers.
	 *
	 * @param string $action Action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wayliss-booking' ), 403 );
		}
		check_admin_referer( 'wayliss_booking_' . $action );
	}

	/**
	 * Redirects back to the page with a message.
	 *
	 * @param string $message Message code.
	 */
	private static function back( $message ) {
		wp_safe_redirect( self::page_url( $message ) );
		exit;
	}

	/** Pairing. */
	public static function handle_pair() {
		self::guard( 'pair' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by guard() (check_admin_referer).
		$raw  = isset( $_POST['wayliss_booking_code'] ) ? sanitize_text_field( wp_unslash( $_POST['wayliss_booking_code'] ) ) : '';
		$code = Wayliss_Booking_Api::normalize_pairing_code( $raw );
		if ( '' === $code ) {
			self::back( 'bad_format' );
		}
		if ( '' === Wayliss_Booking_Api::site_origin() ) {
			self::back( 'no_origin' );
		}
		$error = Wayliss_Booking_Api::pair( $code );
		if ( '' !== $error ) {
			self::back( 'pair_' . $error );
		}
		Wayliss_Booking_Cron::sync();
		Wayliss_Booking_Api::config( true );
		Wayliss_Booking_Api::install_check();
		self::back( 'paired' );
	}

	/** Disconnection. */
	public static function handle_disconnect() {
		self::guard( 'disconnect' );
		self::back( Wayliss_Booking_Api::disconnect() ? 'disconnected' : 'disconnected_local' );
	}

	/** Refresh of the remote configuration. */
	public static function handle_refresh() {
		self::guard( 'refresh' );
		$config = Wayliss_Booking_Api::config( true );
		$fresh  = null !== $config && 'ok' === Wayliss_Booking_Store::connection()['remote_state'];
		self::back( $fresh ? 'refreshed' : 'refresh_failed' );
	}

	/** Installation check on demand. */
	public static function handle_install_check() {
		self::guard( 'install_check' );
		Wayliss_Booking_Api::install_check();
		self::back( 'checked' );
	}

	/**
	 * Messages shown after an action (never a reflected value).
	 *
	 * @return array code => [type, text]
	 */
	private static function messages() {
		return array(
			'paired'                  => array( 'success', __( 'The site is connected to WAYLISS.', 'wayliss-booking' ) ),
			'disconnected'            => array( 'success', __( 'The site is disconnected and the access token was deleted.', 'wayliss-booking' ) ),
			'disconnected_local'      => array( 'warning', __( 'The site is disconnected locally, but WAYLISS could not be reached: also revoke the connection in your WAYLISS space (Integrations).', 'wayliss-booking' ) ),
			'refreshed'               => array( 'success', __( 'Configuration refreshed.', 'wayliss-booking' ) ),
			'refresh_failed'          => array( 'error', __( 'The configuration could not be loaded.', 'wayliss-booking' ) ),
			'checked'                 => array( 'info', __( 'Installation check done.', 'wayliss-booking' ) ),
			'bad_format'              => array( 'error', __( 'The pairing code has 12 characters (XXXX-XXXX-XXXX).', 'wayliss-booking' ) ),
			'no_origin'               => array( 'error', __( 'The address of this site could not be determined.', 'wayliss-booking' ) ),
			'pair_bad_code'           => array( 'error', __( 'This pairing code is invalid, expired or already used. Generate a new one in your WAYLISS space.', 'wayliss-booking' ) ),
			'pair_invalid_request'    => array( 'error', __( 'WAYLISS refused the request. Check that the site address uses https.', 'wayliss-booking' ) ),
			'pair_forbidden'          => array( 'error', __( 'This code does not allow connecting a WordPress site.', 'wayliss-booking' ) ),
			'pair_not_found'          => array( 'error', __( 'The WAYLISS service could not be found. Check the API address.', 'wayliss-booking' ) ),
			'pair_inactive'           => array( 'error', __( 'The Booking Link is not active for this property, or the connection limit is reached.', 'wayliss-booking' ) ),
			'pair_rate_limited'       => array( 'error', __( 'Too many attempts. Try again in an hour.', 'wayliss-booking' ) ),
			'pair_unreachable'        => array( 'error', __( 'WAYLISS could not be reached. Try again in a few minutes.', 'wayliss-booking' ) ),
			'pair_server_error'       => array( 'error', __( 'Unexpected answer from WAYLISS. Try again in a few minutes.', 'wayliss-booking' ) ),
		);
	}

	/**
	 * Remote state texts.
	 *
	 * @return array
	 */
	private static function state_texts() {
		return array(
			'revoked'      => __( 'The connection was revoked in the WAYLISS space: nothing is displayed to visitors. Disconnect, then connect again with a new pairing code.', 'wayliss-booking' ),
			'forbidden'    => __( 'This connection is not allowed to read the Booking Link: nothing is displayed to visitors.', 'wayliss-booking' ),
			'inactive'     => __( 'The Booking Link is not active (or suspended) for this property: nothing is displayed to visitors.', 'wayliss-booking' ),
			'rate_limited' => __( 'WAYLISS is limiting requests for now; the last known configuration is used.', 'wayliss-booking' ),
			'unreachable'  => __( 'WAYLISS cannot be reached right now; the last known configuration is used.', 'wayliss-booking' ),
			'server_error' => __( 'WAYLISS answered with an error; the last known configuration is used.', 'wayliss-booking' ),
			'invalid'      => __( 'The configuration received from WAYLISS is incomplete; the last known configuration is used.', 'wayliss-booking' ),
		);
	}

	/**
	 * Notice on the dashboard and plugins screens when the connection needs attention.
	 */
	public static function global_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! Wayliss_Booking_Store::is_connected() ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		$state = Wayliss_Booking_Store::connection()['remote_state'];
		if ( ! in_array( $state, array( 'revoked', 'forbidden', 'inactive' ), true ) ) {
			return;
		}
		$texts = self::state_texts();
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'WAYLISS Booking:', 'wayliss-booking' ),
			esc_html( $texts[ $state ] ),
			esc_url( self::page_url() ),
			esc_html__( 'Open the settings', 'wayliss-booking' )
		);
	}

	/**
	 * Button posting to admin-post.php.
	 *
	 * @param string $action  Action.
	 * @param string $label   Label.
	 * @param string $class   Button class.
	 * @param string $confirm Optional confirmation text.
	 */
	private static function action_button( $action, $label, $class = 'button', $confirm = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wayliss-booking-inline-form"';
		if ( '' !== $confirm ) {
			echo ' onsubmit="return window.confirm(this.dataset.confirm);" data-confirm="' . esc_attr( $confirm ) . '"';
		}
		echo '>';
		echo '<input type="hidden" name="action" value="' . esc_attr( 'wayliss_booking_' . $action ) . '">';
		wp_nonce_field( 'wayliss_booking_' . $action );
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button>';
		echo '</form>';
	}

	/**
	 * Settings page.
	 */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$connected = Wayliss_Booking_Store::is_connected();
		$conn      = Wayliss_Booking_Store::connection();
		$origin    = Wayliss_Booking_Api::site_origin();

		echo '<div class="wrap wayliss-booking-admin">';
		echo '<h1>' . esc_html__( 'WAYLISS Booking', 'wayliss-booking' ) . '</h1>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only, value checked against a fixed list.
		$msg      = isset( $_GET['wayliss_booking_msg'] ) ? sanitize_key( wp_unslash( $_GET['wayliss_booking_msg'] ) ) : '';
		$messages = self::messages();
		if ( isset( $messages[ $msg ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $msg ][0] ), esc_html( $messages[ $msg ][1] ) );
		}

		// 1. Connection.
		echo '<h2>' . esc_html__( 'Connection', 'wayliss-booking' ) . '</h2>';
		if ( ! $connected ) {
			echo '<p>' . esc_html__( 'In your WAYLISS space, open Integrations, choose WordPress and generate a pairing code (valid 10 minutes). Paste it below.', 'wayliss-booking' ) . '</p>';
			echo '<p class="description">' . esc_html__( 'No data is sent to WAYLISS before you connect the site.', 'wayliss-booking' ) . '</p>';
			if ( 0 !== strpos( $origin, 'https://' ) && ! Wayliss_Booking_Api::allows_http() ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site does not use https: WAYLISS only accepts https sites for the embedded form.', 'wayliss-booking' ) . '</p></div>';
			}
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="wayliss_booking_pair">';
			wp_nonce_field( 'wayliss_booking_pair' );
			echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="wayliss-booking-code">' . esc_html__( 'Pairing code', 'wayliss-booking' ) . '</label></th><td>';
			echo '<input type="text" id="wayliss-booking-code" name="wayliss_booking_code" class="regular-text code" autocomplete="off" spellcheck="false" maxlength="20" placeholder="XXXX-XXXX-XXXX" required>';
			/* translators: %s: site address. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Site connected: %s', 'wayliss-booking' ), $origin ) ) . '</p>';
			echo '</td></tr></table>';
			submit_button( __( 'Connect', 'wayliss-booking' ) );
			echo '</form>';
		} else {
			echo '<table class="widefat striped wayliss-booking-facts"><tbody>';
			self::fact( __( 'Property', 'wayliss-booking' ), '' !== $conn['property_name'] ? $conn['property_name'] : '—' );
			self::fact( __( 'Site', 'wayliss-booking' ), $conn['origin'] );
			self::fact( __( 'Access token', 'wayliss-booking' ), $conn['token_prefix'] . '••••••••••••' );
			self::fact( __( 'Connected on', 'wayliss-booking' ), $conn['connected_at'] ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $conn['connected_at'] ) : '—' );
			echo '</tbody></table>';
			$texts = self::state_texts();
			if ( isset( $texts[ $conn['remote_state'] ] ) ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html( $texts[ $conn['remote_state'] ] ) . '</p></div>';
			}
			echo '<p>';
			self::action_button( 'disconnect', __( 'Disconnect', 'wayliss-booking' ), 'button button-link-delete', __( 'Disconnect this site from WAYLISS? The Booking Link will no longer be displayed.', 'wayliss-booking' ) );
			echo '</p>';
		}

		if ( $connected ) {
			self::config_section();
			self::install_section();
		}

		// Display settings.
		echo '<form method="post" action="options.php">';
		settings_fields( self::GROUP );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';

		self::usage_section();
		echo '</div>';
	}

	/**
	 * Table row.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private static function fact( $label, $value ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}

	/**
	 * Remote configuration section.
	 */
	private static function config_section() {
		$config = Wayliss_Booking_Api::config();
		echo '<h2>' . esc_html__( 'Booking Link configuration', 'wayliss-booking' ) . '</h2>';
		if ( null === $config ) {
			echo '<p>' . esc_html__( 'The configuration is not available.', 'wayliss-booking' ) . '</p>';
		} else {
			$names   = self::locale_names();
			$locales = array();
			foreach ( $config['locales'] as $locale ) {
				$locales[] = $names[ $locale ];
			}
			echo '<table class="widefat striped wayliss-booking-facts"><tbody>';
			self::fact( __( 'Name', 'wayliss-booking' ), $config['display_name'] );
			echo '<tr><th scope="row">' . esc_html__( 'Colour', 'wayliss-booking' ) . '</th><td><span class="wayliss-booking-swatch" style="background:' . esc_attr( $config['primary_color'] ) . '"></span> <code>' . esc_html( $config['primary_color'] ) . '</code></td></tr>';
			self::fact( __( 'Languages', 'wayliss-booking' ), $locales ? implode( ', ', $locales ) : '—' );
			echo '<tr><th scope="row">' . esc_html__( 'Booking page', 'wayliss-booking' ) . '</th><td><a href="' . esc_url( $config['public_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $config['public_url'] ) . '</a></td></tr>';
			self::fact( __( 'Embedded form', 'wayliss-booking' ), $config['embed_allowed'] ? __( 'Allowed for this site', 'wayliss-booking' ) : __( 'Not allowed for this site', 'wayliss-booking' ) );
			self::fact( __( 'Last refresh', 'wayliss-booking' ), isset( $config['fetched_at'] ) ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $config['fetched_at'] ) : '—' );
			echo '</tbody></table>';

			if ( ! $config['embed_allowed'] ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site is not declared in the allowed sites of your Booking Link: the embedded form and the window are replaced by a button that opens the booking page. Add this site in your WAYLISS space (Booking Link → Website), then click Refresh.', 'wayliss-booking' ) . '</p></div>';
			}

			echo '<h3>' . esc_html__( 'Smart Links', 'wayliss-booking' ) . '</h3>';
			if ( ! $config['links'] ) {
				echo '<p>' . esc_html__( 'No Smart Link yet.', 'wayliss-booking' ) . '</p>';
			} else {
				echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Name', 'wayliss-booking' ) . '</th><th>' . esc_html__( 'Code', 'wayliss-booking' ) . '</th><th>' . esc_html__( 'Status', 'wayliss-booking' ) . '</th></tr></thead><tbody>';
				foreach ( $config['links'] as $link ) {
					echo '<tr><td>' . esc_html( $link['name'] ) . '</td><td><code>' . esc_html( $link['code'] ) . '</code></td><td>' . esc_html( $link['active'] ? __( 'Active', 'wayliss-booking' ) : __( 'Inactive', 'wayliss-booking' ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
			}
		}
		echo '<p>';
		self::action_button( 'refresh', __( 'Refresh', 'wayliss-booking' ) );
		echo '</p>';
	}

	/**
	 * Installation check section.
	 */
	private static function install_section() {
		$result = get_option( Wayliss_Booking_Store::OPT_INSTALL, array() );
		echo '<h2>' . esc_html__( 'Installation check', 'wayliss-booking' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'WAYLISS opens the home page of the site and looks for the button, the form or the floating button (the link mode alone is not detected).', 'wayliss-booking' ) . '</p>';
		if ( is_array( $result ) && ! empty( $result['status'] ) ) {
			$texts  = array(
				'detected'      => array( 'success', __( 'Installed: the Booking Link is detected on the home page.', 'wayliss-booking' ) ),
				'not_installed' => array( 'warning', __( 'Not detected on the home page. Add the block or the shortcode to the home page, or enable the floating button.', 'wayliss-booking' ) ),
				'config_error'  => array( 'warning', __( 'Incomplete code, or code of another address.', 'wayliss-booking' ) ),
				'unreachable'   => array( 'warning', __( 'WAYLISS could not open the home page (https, public address).', 'wayliss-booking' ) ),
				'error'         => array( 'error', __( 'The check could not be done.', 'wayliss-booking' ) ),
				'unknown'       => array( 'error', __( 'Unexpected answer.', 'wayliss-booking' ) ),
			);
			$status = isset( $texts[ $result['status'] ] ) ? $result['status'] : 'unknown';
			$when   = ! empty( $result['checked_at'] ) ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $result['checked_at'] ) : '';
			printf(
				'<div class="notice notice-%1$s inline"><p>%2$s %3$s</p></div>',
				esc_attr( $texts[ $status ][0] ),
				esc_html( $texts[ $status ][1] ),
				esc_html( trim( ( '' !== $result['reason'] ? '(' . $result['reason'] . ') ' : '' ) . $when ) )
			);
		}
		echo '<p>';
		self::action_button( 'install_check', __( 'Check the installation', 'wayliss-booking' ) );
		echo '</p>';
	}

	/**
	 * How to use.
	 */
	private static function usage_section() {
		echo '<h2>' . esc_html__( 'How to display the Booking Link', 'wayliss-booking' ) . '</h2>';
		echo '<ul class="ul-disc">';
		echo '<li>' . esc_html__( 'Block editor: add the « WAYLISS Booking » block and choose the mode, Smart Link, language and label.', 'wayliss-booking' ) . '</li>';
		echo '<li>' . esc_html__( 'Shortcode (classic editor, page builders):', 'wayliss-booking' ) . ' <code>[wayliss_booking mode="button"]</code> <code>[wayliss_booking mode="form"]</code> <code>[wayliss_booking mode="link" link="abcde12345" lang="en" label="Book a transfer"]</code></li>';
		echo '<li>' . esc_html__( 'Floating button: enable it above.', 'wayliss-booking' ) . '</li>';
		echo '</ul>';
		echo '<p class="description">' . esc_html__( 'If your site sends a Content-Security-Policy header, allow https://wayliss.com in script-src, frame-src and connect-src.', 'wayliss-booking' ) . '</p>';
	}
}
