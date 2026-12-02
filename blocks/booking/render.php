<?php
/**
 * Server rendering of the « WAYLISS Booking » block.
 *
 * @package WaylissBooking
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wayliss_booking_mode = isset( $attributes['mode'] ) && in_array( $attributes['mode'], array( 'button', 'form', 'link' ), true ) ? $attributes['mode'] : 'button';
$wayliss_booking_html = Wayliss_Booking_Render::render(
	array(
		'mode'  => $wayliss_booking_mode,
		'link'  => isset( $attributes['link'] ) ? sanitize_key( $attributes['link'] ) : '',
		'lang'  => isset( $attributes['lang'] ) ? sanitize_key( $attributes['lang'] ) : '',
		'label' => isset( $attributes['label'] ) ? sanitize_text_field( $attributes['label'] ) : '',
	)
);

if ( '' !== $wayliss_booking_html ) {
	printf(
		'<div %1$s>%2$s</div>',
		get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core.
		$wayliss_booking_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in Wayliss_Booking_Render.
	);
}
