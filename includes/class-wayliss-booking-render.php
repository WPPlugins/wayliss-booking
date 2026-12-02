<?php
/**
 * Front-end rendering shared by the shortcode, the block and the floating button.
 *
 * The markup reproduces the integration code given in the WAYLISS professional space:
 *   <script src="https://wayliss.com/widgets/booking.v1.js" async></script>
 *   <wayliss-booking data-booking="ADDRESS" data-mode="inline|button|float" data-label="Text"></wayliss-booking>
 * The script is loaded with wp_enqueue_script (never a raw tag) and only when the site is connected.
 *
 * @package WaylissBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the HTML of every display mode.
 */
class Wayliss_Booking_Render {

	const LOADER_HANDLE = 'wayliss-booking-loader';
	const STYLE_HANDLE  = 'wayliss-booking-frontend';

	/** Display modes of the plugin → data-mode of the loader (link = plain link, no remote script). */
	const MODES = array(
		'button' => 'button',
		'form'   => 'inline',
		'link'   => '',
		'float'  => 'float',
	);

	/**
	 * Registers the local stylesheet.
	 */
	public static function register_assets() {
		wp_register_style( self::STYLE_HANDLE, WAYLISS_BOOKING_URL . 'assets/css/frontend.css', array(), WAYLISS_BOOKING_VERSION );
	}

	/**
	 * Same cleaning as the professional space snippet (no <>&"), 60 characters at most.
	 *
	 * @param string $label Raw label.
	 * @return string
	 */
	public static function clean_label( $label ) {
		$label = trim( str_replace( array( '<', '>', '&', '"' ), '', (string) $label ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $label, 0, 60 ) : substr( $label, 0, 60 );
	}

	/**
	 * Default button label.
	 *
	 * @return string
	 */
	public static function default_label() {
		return __( 'Book my transfer', 'wayliss-booking' );
	}

	/**
	 * Whether the current request renders a block preview in the editor (ServerSideRender).
	 *
	 * @return bool
	 */
	public static function is_preview() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/**
	 * Renders one Booking Link.
	 *
	 * @param array $args { mode, link, lang, label, position (float only) }.
	 * @return string HTML.
	 */
	public static function render( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'mode'     => 'button',
				'link'     => '',
				'lang'     => '',
				'label'    => '',
				'position' => 'right',
			)
		);
		$mode = isset( self::MODES[ $args['mode'] ] ) ? $args['mode'] : 'button';

		$config = Wayliss_Booking_Api::config();
		if ( null === $config ) {
			return self::not_ready_notice();
		}

		wp_enqueue_style( self::STYLE_HANDLE );

		$label = self::clean_label( $args['label'] );
		if ( '' === $label ) {
			$label = self::default_label();
		}
		$code = self::active_link_code( $config, (string) $args['link'] );
		$lang = in_array( $args['lang'], $config['locales'], true ) ? $args['lang'] : '';
		$href = self::booking_url( $config, $code, $lang );

		if ( self::is_preview() ) {
			return self::preview( $mode, $label, $config, $href );
		}

		// Plain link, or the embedded form is not allowed for this site: local button, no remote script.
		$widget = 'link' !== $mode && $config['embed_allowed'] && '' !== $config['widget_script_url'];
		if ( ! $widget ) {
			$html = self::plain_link( $href, $label, $config['primary_color'], 'float' === $mode ? $args['position'] : '' );
			return 'float' === $mode ? $html : self::wrap( $html, $mode );
		}

		self::enqueue_loader( $config['widget_script_url'] );

		$attrs = array(
			'data-booking' => $config['handle'],
			'data-mode'    => self::MODES[ $mode ],
		);
		if ( '' !== $code ) {
			$attrs['data-code'] = $code;
		}
		if ( 'form' !== $mode ) {
			$attrs['data-label'] = $label;
		}
		$attrs['data-color'] = $config['primary_color'];
		if ( 'float' === $mode ) {
			// The loader places the floating button at the inline end: ltr = right, rtl = left.
			$attrs['dir'] = 'left' === $args['position'] ? 'rtl' : 'ltr';
		}

		$element = '<wayliss-booking';
		foreach ( $attrs as $name => $value ) {
			$element .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		$element .= '></wayliss-booking>';
		$element .= '<noscript>' . self::plain_link( $href, $label, $config['primary_color'], '' ) . '</noscript>';

		return 'float' === $mode ? $element : self::wrap( $element, $mode );
	}

	/**
	 * Smart Link code if it exists and is active, otherwise ''.
	 *
	 * @param array  $config Remote configuration.
	 * @param string $code   Requested code.
	 * @return string
	 */
	public static function active_link_code( $config, $code ) {
		if ( ! Wayliss_Booking_Api::is_link_code( $code ) ) {
			return '';
		}
		foreach ( $config['links'] as $link ) {
			if ( $link['code'] === $code && $link['active'] ) {
				return $code;
			}
		}
		return '';
	}

	/**
	 * Booking page URL: public_url[/code][/lang]?c=website (same path rules as the WAYLISS site).
	 *
	 * @param array  $config Remote configuration.
	 * @param string $code   Smart Link code or ''.
	 * @param string $lang   Locale or ''.
	 * @return string
	 */
	public static function booking_url( $config, $code, $lang ) {
		$url = $config['public_url'];
		if ( '' !== $code ) {
			$url .= '/' . rawurlencode( $code );
		}
		if ( '' !== $lang ) {
			$url .= '/' . rawurlencode( $lang );
		}
		return add_query_arg( 'c', 'website', $url );
	}

	/**
	 * Enqueues the remote loader (the only remote file, documented in readme.txt).
	 *
	 * @param string $url widget_script_url returned by WAYLISS.
	 */
	public static function enqueue_loader( $url ) {
		if ( ! wp_script_is( self::LOADER_HANDLE, 'registered' ) ) {
			wp_register_script(
				self::LOADER_HANDLE,
				$url,
				array(),
				WAYLISS_BOOKING_VERSION,
				array(
					'strategy'  => 'async',
					'in_footer' => true,
				)
			);
		}
		wp_enqueue_script( self::LOADER_HANDLE );
	}

	/**
	 * Local link styled as a button.
	 *
	 * @param string $href     URL.
	 * @param string $label    Text.
	 * @param string $color    #RRGGBB.
	 * @param string $position '' (in content) or left/right (floating).
	 * @return string
	 */
	private static function plain_link( $href, $label, $color, $position ) {
		$class = 'wayliss-booking__button';
		if ( '' !== $position ) {
			$class .= ' wayliss-booking-float wayliss-booking-float--' . ( 'left' === $position ? 'left' : 'right' );
		}
		return sprintf(
			'<a class="%1$s" href="%2$s" target="_blank" rel="noopener" style="--wayliss-booking-color:%3$s">%4$s</a>',
			esc_attr( $class ),
			esc_url( $href ),
			esc_attr( $color ),
			esc_html( $label )
		);
	}

	/**
	 * Wrapper for content modes, with the optional « Powered by WAYLISS » link (off by default).
	 *
	 * @param string $inner HTML.
	 * @param string $mode  Mode.
	 * @return string
	 */
	private static function wrap( $inner, $mode ) {
		$html     = '<div class="wayliss-booking wayliss-booking--' . esc_attr( $mode ) . '">' . $inner;
		$settings = Wayliss_Booking_Store::settings();
		if ( ! empty( $settings['powered_by'] ) ) {
			$html .= '<p class="wayliss-booking__powered"><a href="' . esc_url( 'https://wayliss.com' ) . '" target="_blank" rel="noopener">'
				. esc_html__( 'Powered by WAYLISS', 'wayliss-booking' ) . '</a></p>';
		}
		return $html . '</div>';
	}

	/**
	 * Static preview for the block editor (the remote loader is never loaded in the editor).
	 *
	 * @param string $mode   Mode.
	 * @param string $label  Label.
	 * @param array  $config Remote configuration.
	 * @param string $href   Booking URL.
	 * @return string
	 */
	private static function preview( $mode, $label, $config, $href ) {
		$names = array(
			'button' => __( 'Button (opens the form in a window)', 'wayliss-booking' ),
			'form'   => __( 'Embedded form', 'wayliss-booking' ),
			'link'   => __( 'Link', 'wayliss-booking' ),
			'float'  => __( 'Floating button', 'wayliss-booking' ),
		);
		$html = '<div class="wayliss-booking wayliss-booking--preview">';
		if ( 'form' === $mode && $config['embed_allowed'] ) {
			$html .= '<div class="wayliss-booking__form-placeholder" style="--wayliss-booking-color:' . esc_attr( $config['primary_color'] ) . '">'
				. esc_html( $config['display_name'] ) . '<br>' . esc_html__( 'The WAYLISS transfer request form will be displayed here.', 'wayliss-booking' ) . '</div>';
		} else {
			$html .= '<span class="wayliss-booking__button" style="--wayliss-booking-color:' . esc_attr( $config['primary_color'] ) . '">' . esc_html( $label ) . '</span>';
		}
		$html .= '<p class="wayliss-booking__caption">' . esc_html( sprintf( /* translators: %s: display mode. */ __( 'WAYLISS Booking — %s', 'wayliss-booking' ), $names[ $mode ] ) ) . '<br><code>' . esc_html( $href ) . '</code></p>';
		if ( 'form' === $mode && ! $config['embed_allowed'] ) {
			$html .= '<p class="wayliss-booking__caption wayliss-booking__caption--warning">'
				. esc_html__( 'This site is not allowed to embed the form: a button opening the booking page is displayed instead.', 'wayliss-booking' ) . '</p>';
		}
		return $html . '</div>';
	}

	/**
	 * Message for administrators only when nothing can be displayed (not connected, revoked, inactive).
	 *
	 * @return string
	 */
	private static function not_ready_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		wp_enqueue_style( self::STYLE_HANDLE );
		$state = Wayliss_Booking_Store::connection()['remote_state'];
		if ( ! Wayliss_Booking_Store::is_connected() ) {
			$text = __( 'WAYLISS Booking: this site is not connected yet. Enter a pairing code in Settings → WAYLISS Booking.', 'wayliss-booking' );
		} elseif ( 'revoked' === $state ) {
			$text = __( 'WAYLISS Booking: the connection was revoked in the WAYLISS space. Connect the site again.', 'wayliss-booking' );
		} elseif ( 'inactive' === $state ) {
			$text = __( 'WAYLISS Booking: the Booking Link is not active for this property.', 'wayliss-booking' );
		} else {
			$text = __( 'WAYLISS Booking: the configuration cannot be loaded right now.', 'wayliss-booking' );
		}
		return '<p class="wayliss-booking__notice">' . esc_html( $text ) . ' <em>' . esc_html__( '(visible to administrators only)', 'wayliss-booking' ) . '</em></p>';
	}

	/**
	 * Shortcode [wayliss_booking mode="button|form|link" link="<code>" lang="fr|en|ar" label="..."].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'mode'  => 'button',
				'link'  => '',
				'lang'  => '',
				'label' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'wayliss_booking'
		);
		$mode = sanitize_key( $atts['mode'] );
		if ( 'float' === $mode || ! isset( self::MODES[ $mode ] ) ) {
			$mode = 'button';
		}
		return self::render(
			array(
				'mode'  => $mode,
				'link'  => sanitize_key( $atts['link'] ),
				'lang'  => sanitize_key( $atts['lang'] ),
				'label' => sanitize_text_field( $atts['label'] ),
			)
		);
	}

	/**
	 * Floating button (global option), printed in the footer as a custom element; the loader is enqueued.
	 */
	public static function print_float() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return;
		}
		$s = Wayliss_Booking_Store::settings();
		if ( empty( $s['float_enabled'] ) ) {
			return;
		}
		$config = Wayliss_Booking_Api::config();
		if ( null === $config ) {
			return;
		}
		$html = self::render(
			array(
				'mode'     => 'float',
				'link'     => $s['float_link'],
				'lang'     => $s['float_lang'],
				'label'    => $s['float_label'],
				'position' => $s['float_position'],
			)
		);
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in render().
	}
}
