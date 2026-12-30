<?php
/**
 * Security hardening (1.0.91, 30 Dec 2026).
 *
 * - XML-RPC off: no password guessing through xmlrpc.php (one request can try
 *   hundreds of passwords there) and no pingbacks. Nothing on this site uses it.
 * - Failed logins are limited per visitor IP: 5 failures within 15 minutes
 *   locks that IP out of wp-login.php for 30 minutes. Hostinger web hosting puts
 *   the real visitor IP in REMOTE_ADDR, also behind Hostinger CDN.
 * - Login errors no longer say whether the username or the password was wrong.
 * - Plugins update themselves as soon as a new version is out.
 *
 * @package XpertMark
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- XML-RPC ---------- */

add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);

/* ---------- Failed login limit ---------- */

const XPERTMARK_LOGIN_MAX_FAILS = 5;
const XPERTMARK_LOGIN_WINDOW    = 15 * MINUTE_IN_SECONDS;
const XPERTMARK_LOGIN_LOCKOUT   = 30 * MINUTE_IN_SECONDS;

/**
 * The visitor's IP address, or '' when there is none.
 */
function xpertmark_login_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Transient key holding the failure count for one IP.
 *
 * @param string $ip Visitor IP.
 */
function xpertmark_login_key( $ip ) {
	return 'xm_login_fails_' . md5( $ip );
}

/**
 * Number of recent failed logins from this IP.
 *
 * @param string $ip Visitor IP.
 */
function xpertmark_login_fails( $ip ) {
	$count = get_transient( xpertmark_login_key( $ip ) );
	return is_numeric( $count ) ? (int) $count : 0;
}

/**
 * Refuse every login attempt from a locked-out IP, even with the right password.
 * Runs after WordPress has checked the password (priority 20), so it has the last word.
 *
 * @param WP_User|WP_Error|null $user     Result so far.
 * @param string                $username Submitted username.
 * @param string                $password Submitted password.
 */
function xpertmark_login_lockout( $user, $username, $password ) {
	if ( '' === (string) $username && '' === (string) $password ) {
		return $user;
	}
	$ip = xpertmark_login_ip();
	if ( '' !== $ip && xpertmark_login_fails( $ip ) >= XPERTMARK_LOGIN_MAX_FAILS ) {
		return new WP_Error(
			'xpertmark_locked',
			__( '<strong>Error:</strong> Too many failed login attempts from your connection. Please try again in 30 minutes.', 'xpertmark' )
		);
	}
	return $user;
}
add_filter( 'authenticate', 'xpertmark_login_lockout', 100, 3 );

/**
 * Count a failed login. Reaching the limit (or trying again while locked) starts a 30-minute lockout.
 */
function xpertmark_login_failed() {
	$ip = xpertmark_login_ip();
	if ( '' === $ip ) {
		return;
	}
	$count = xpertmark_login_fails( $ip ) + 1;
	$ttl   = $count >= XPERTMARK_LOGIN_MAX_FAILS ? XPERTMARK_LOGIN_LOCKOUT : XPERTMARK_LOGIN_WINDOW;
	set_transient( xpertmark_login_key( $ip ), $count, $ttl );
}
add_action( 'wp_login_failed', 'xpertmark_login_failed' );

/**
 * A successful login clears the count for that IP.
 */
function xpertmark_login_succeeded() {
	$ip = xpertmark_login_ip();
	if ( '' !== $ip ) {
		delete_transient( xpertmark_login_key( $ip ) );
	}
}
add_action( 'wp_login', 'xpertmark_login_succeeded' );

/**
 * Same message for a wrong username and a wrong password, so the login form
 * doesn't confirm which usernames exist. The lockout message stays as it is.
 *
 * @param string $message Login error HTML.
 */
function xpertmark_login_errors( $message ) {
	global $errors;
	if ( ! is_wp_error( $errors ) ) {
		return $message;
	}
	$codes = $errors->get_error_codes();
	if ( in_array( 'xpertmark_locked', $codes, true ) ) {
		return $message;
	}
	if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
		return __( '<strong>Error:</strong> The username or password is incorrect.', 'xpertmark' );
	}
	return $message;
}
add_filter( 'login_errors', 'xpertmark_login_errors' );

/* ---------- Automatic plugin updates ---------- */

add_filter( 'auto_update_plugin', '__return_true' );
