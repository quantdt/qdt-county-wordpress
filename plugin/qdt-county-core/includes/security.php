<?php
/**
 * Security settings: no comments, no XML-RPC, security headers, limits for staff,
 * and an alert when a person adds an administrator or changes a role.
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------- no comments */
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
add_filter( 'comments_array', '__return_empty_array', 10 );
add_action(
	'init',
	function () {
		foreach ( get_post_types() as $type ) {
			remove_post_type_support( $type, 'comments' );
			remove_post_type_support( $type, 'trackbacks' );
		}
	},
	100
);
add_action(
	'admin_menu',
	function () {
		remove_menu_page( 'edit-comments.php' );
	}
);

/* ----------------------------------------------------------------- no XML-RPC */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);

/* ----------------------------------------------------------- security headers */
add_action(
	'send_headers',
	function () {
		if ( is_admin() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
		header( "Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'" );
	}
);

/* No inline speculation rules: the Content Security Policy allows only scripts from the site. */
add_filter( 'wp_speculation_rules_configuration', '__return_null' );

/* ------------------------------------------------------------ limits for staff */

/** Staff who are not administrators use only these blocks, so the pages keep their structure and colors. */
add_filter(
	'allowed_block_types_all',
	function ( $allowed, $context ) {
		if ( current_user_can( 'edit_theme_options' ) ) {
			return $allowed;
		}
		return array(
			'core/paragraph',
			'core/heading',
			'core/list',
			'core/list-item',
			'core/table',
			'core/image',
			'core/file',
			'core/quote',
			'core/separator',
			'core/buttons',
			'core/button',
		);
	},
	10,
	2
);

/* -------------------------------------------- alerts for administrator changes */

/** Record a security event, and send an email to the person on call. */
function qdt_security_event( $text ) {
	$log   = (array) get_option( 'qdt_security_log', array() );
	$log[] = array( 'time' => time(), 'text' => $text );
	update_option( 'qdt_security_log', array_slice( $log, -100 ), false );
	wp_mail( get_option( 'admin_email' ), 'QDT County security alert', $text . "\n\nTime: " . wp_date( 'Y-m-d H:i:s T' ) );
}

add_action(
	'set_user_role',
	function ( $user_id, $role, $old_roles ) {
		$user = get_userdata( $user_id );
		qdt_security_event( sprintf( 'The role of the account %s changed from %s to %s.', $user ? $user->user_login : $user_id, implode( ', ', (array) $old_roles ), $role ) );
	},
	10,
	3
);
add_action(
	'add_user_role',
	function ( $user_id, $role ) {
		if ( 'administrator' === $role ) {
			$user = get_userdata( $user_id );
			qdt_security_event( sprintf( 'The account %s got the administrator role.', $user ? $user->user_login : $user_id ) );
		}
	},
	10,
	2
);
add_action(
	'user_register',
	function ( $user_id ) {
		$user = get_userdata( $user_id );
		if ( $user && in_array( 'administrator', (array) $user->roles, true ) && ! ( defined( 'QDT_IMPORTING' ) && QDT_IMPORTING ) ) {
			qdt_security_event( sprintf( 'A new administrator account was made: %s.', $user->user_login ) );
		}
	}
);
