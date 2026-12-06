<?php
/**
 * XpertMark theme functions.
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google Fonts used by the theme (Inter for body text, Space Grotesk for headings).
 */
function xpertmark_fonts_url() {
	return 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap';
}

/**
 * Front-end styles.
 */
function xpertmark_enqueue_styles() {
	wp_enqueue_style( 'xpertmark-fonts', xpertmark_fonts_url(), array(), null );
	wp_enqueue_style(
		'xpertmark-style',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'xpertmark_enqueue_styles' );

/**
 * Editor styles, so the Site Editor looks like the live site.
 */
function xpertmark_editor_styles() {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( xpertmark_fonts_url(), 'style.css' ) );
}
add_action( 'after_setup_theme', 'xpertmark_editor_styles' );

/**
 * Connect early to Google Fonts.
 */
function xpertmark_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'xpertmark_resource_hints', 10, 2 );

/**
 * Pattern category for the homepage sections.
 */
function xpertmark_pattern_categories() {
	register_block_pattern_category(
		'xpertmark',
		array( 'label' => __( 'XpertMark sections', 'xpertmark' ) )
	);
}
add_action( 'init', 'xpertmark_pattern_categories' );
