<?php
/**
 * Free audit booking (1.0.90).
 *
 * - One place for the Cal.com audit link (event "Free Ad Account Audit").
 * - Old 30-minute links still saved in page and post content, or in Site Editor
 *   copies of templates, are swapped for the audit link when a page renders.
 * - On the free audit page, every booking button scrolls to the inline calendar.
 * - Block xpertmark/booking renders the inline Cal.com calendar (pattern xpertmark/booking).
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const XPERTMARK_BOOKING_URL  = 'https://cal.com/salmansaleem/free-ad-audit';
const XPERTMARK_BOOKING_LINK = 'salmansaleem/free-ad-audit';
const XPERTMARK_BOOKING_OLD  = 'https://cal.com/salmansaleem/30min';
const XPERTMARK_AUDIT_PAGE   = 'free-google-ads-audit';

/**
 * True on the free audit page, where the calendar sits at the foot of the page.
 */
function xpertmark_booking_on_audit_page() {
	return ! is_admin() && is_page( XPERTMARK_AUDIT_PAGE );
}

/**
 * Swap booking links in rendered blocks.
 *
 * Everywhere: the old 30-minute link becomes the audit link.
 * On the audit page: buttons and links to the audit link jump to #audit instead
 * (the fallback link under the calendar carries a query string, so it is left alone).
 *
 * @param string $block_content Rendered block HTML.
 * @return string
 */
function xpertmark_booking_swap_links( $block_content ) {
	if ( ! is_string( $block_content ) || false === strpos( $block_content, 'cal.com/salmansaleem/' ) ) {
		return $block_content;
	}
	$block_content = str_replace( XPERTMARK_BOOKING_OLD, XPERTMARK_BOOKING_URL, $block_content );

	if ( xpertmark_booking_on_audit_page() ) {
		$block_content = preg_replace_callback(
			'/<a\b([^>]*?)\shref="' . preg_quote( XPERTMARK_BOOKING_URL, '/' ) . '"([^>]*)>/i',
			function ( $m ) {
				$attrs = $m[1] . $m[2];
				$attrs = preg_replace( '/\s(target|rel)="[^"]*"/i', '', $attrs );
				return '<a' . $attrs . ' href="#audit">';
			},
			$block_content
		);
	}
	return $block_content;
}
add_filter( 'render_block', 'xpertmark_booking_swap_links', 20 );

/**
 * Inline Cal.com calendar. The Cal.com script loads only on pages that use the block.
 *
 * @return string
 */
function xpertmark_render_booking() {
	wp_enqueue_script(
		'xpertmark-booking',
		get_theme_file_uri( 'assets/js/booking.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	$wrapper = get_block_wrapper_attributes(
		array(
			'class'         => 'xm-booking__frame',
			'id'            => 'xm-cal-inline',
			'data-cal-link' => XPERTMARK_BOOKING_LINK,
		)
	);
	return sprintf(
		'<div %1$s><p class="xm-booking__loading">%2$s</p></div>',
		$wrapper,
		esc_html__( 'Loading available times…', 'xpertmark' )
	);
}

function xpertmark_register_booking() {
	wp_register_script(
		'xpertmark-booking-editor',
		get_theme_file_uri( 'assets/js/booking-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
	register_block_type(
		'xpertmark/booking',
		array(
			'api_version'     => 3,
			'editor_script'   => 'xpertmark-booking-editor',
			'render_callback' => 'xpertmark_render_booking',
			'attributes'      => array(
				'className' => array( 'type' => 'string' ),
			),
		)
	);
}
add_action( 'init', 'xpertmark_register_booking' );
