<?php
/**
 * The search guard: checks each search query before WordPress acts on it.
 * See section 8.7 of the implementation plan. assets/search-guard.js has the
 * same rules for the static copy of the site.
 *
 * WordPress core runs the search with prepared database queries, so the guard is
 * a second layer. It also keeps attack text out of the search-terms report.
 */

defined( 'ABSPATH' ) || exit;

const QDT_GUARD_MAX_CHARS   = 100;
const QDT_GUARD_MAX_WORDS   = 12;
const QDT_GUARD_LIMIT       = 10;   // refusals from one source...
const QDT_GUARD_WINDOW      = 600;  // ...in 10 minutes...
const QDT_GUARD_BLOCK_TIME  = 3600; // ...stop the source for 1 hour.

/** Decode an entry and change it to one standard form, so that encoded attacks are visible. */
function qdt_guard_normalize( $q ) {
	$q = (string) $q;
	for ( $i = 0; $i < 2; $i++ ) {
		$q = rawurldecode( $q );
	}
	$q = html_entity_decode( $q, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( class_exists( 'Normalizer' ) ) {
		$n = Normalizer::normalize( $q, Normalizer::FORM_KC );
		$q = false === $n ? $q : $n;
	}
	return strtolower( trim( preg_replace( '/\s+/u', ' ', $q ) ) );
}

/** The rules. Each rule has a name and a pattern. */
function qdt_guard_rules() {
	return array(
		'control-characters' => '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
		'database-command'   => '/\b(union(\s+all)?\s+select|select\s.+\sfrom|insert\s+into|update\s+\w+\s+set|delete\s+from|drop\s+(table|database)|alter\s+table|truncate\s+table|information_schema|xp_cmdshell|waitfor\s+delay|into\s+outfile|load_file\s*\(|sleep\s*\(|benchmark\s*\()/',
		'database-logic'     => '/([\'"`]\s*(or|and)\s+[\'"`\d])|(\bor\s+\d+\s*=\s*\d+)|(--\s*$)|(\/\*)|(;\s*(select|drop|insert|update|delete|shutdown)\b)/',
		'markup-or-script'   => '/(<\s*\/?\s*[a-z!?])|(javascript\s*:)|(vbscript\s*:)|(data\s*:\s*text\/html)|(\bon[a-z]+\s*=)/',
		'path-or-command'    => '/(\.\.[\/\\\\])|([\/\\\\]etc[\/\\\\]passwd)|(\$\()|(`)|(\|\s*(sh|bash|curl|wget|nc)\b)|(&&)|(\|\|)/',
		'template-marker'    => '/(\{\{|\}\}|\$\{|<%|%>)/',
	);
}

/**
 * Check one entry. Returns '' if the entry is acceptable, or the name of the rule that refused it.
 * Normal punctuation is acceptable: apostrophes in names, hyphens, ampersands and the number sign.
 */
function qdt_guard_check( $raw ) {
	$q = qdt_guard_normalize( $raw );
	if ( '' === $q ) {
		return '';
	}
	if ( mb_strlen( $q ) > QDT_GUARD_MAX_CHARS ) {
		return 'too-long';
	}
	if ( count( preg_split( '/\s+/u', $q ) ) > QDT_GUARD_MAX_WORDS ) {
		return 'too-many-words';
	}
	foreach ( qdt_guard_rules() as $name => $pattern ) {
		if ( preg_match( $pattern, $q ) ) {
			return $name;
		}
	}
	$special = preg_match_all( "/[^\p{L}\p{N}\s\-'&#.,]/u", $q );
	if ( $special > 3 && $special / max( 1, mb_strlen( $q ) ) > 0.2 ) {
		return 'special-characters';
	}
	return '';
}

/** A hashed address of the source. The site does not keep the full address. */
function qdt_guard_source() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 16 );
}

/** Record a refusal: the time, the rule and the hashed source. Keep the last 200. */
function qdt_guard_record( $rule ) {
	$log   = (array) get_option( 'qdt_guard_log', array() );
	$log[] = array( 'time' => time(), 'rule' => $rule, 'source' => qdt_guard_source() );
	update_option( 'qdt_guard_log', array_slice( $log, -200 ), false );
	$key   = 'qdt_guard_' . qdt_guard_source();
	$count = (int) get_transient( $key ) + 1;
	set_transient( $key, $count, QDT_GUARD_WINDOW );
	if ( $count >= QDT_GUARD_LIMIT ) {
		set_transient( 'qdt_guard_block_' . qdt_guard_source(), 1, QDT_GUARD_BLOCK_TIME );
	}
}

/** Stop a source that sent too many refused entries: no public pages for 1 hour. */
add_action(
	'init',
	function () {
		if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		if ( get_transient( 'qdt_guard_block_' . qdt_guard_source() ) ) {
			status_header( 429 );
			header( 'Retry-After: 3600' );
			exit( 'Too many requests. Try again later.' );
		}
	},
	1
);

/**
 * Only in the build (QDT_STATIC_EXPORT): ?qdt_guard_test=<entry> answers with the rule that
 * refuses the entry, and records nothing. tools/test_guard.py tests all the entries with it.
 * The static copy has no server, so this check never exists on a public site.
 */
add_action(
	'init',
	function () {
		if ( ! qdt_is_static() || ! isset( $_GET['qdt_guard_test'] ) ) {
			return;
		}
		wp_send_json( array( 'rule' => qdt_guard_check( wp_unslash( $_GET['qdt_guard_test'] ) ) ) ); // phpcs:ignore WordPress.Security
	},
	0
);

/** Check the search query before WordPress runs the search. */
add_action(
	'parse_request',
	function ( WP $wp ) {
		if ( is_admin() || ! isset( $wp->query_vars['s'] ) ) {
			return;
		}
		$rule = qdt_guard_check( $wp->query_vars['s'] );
		if ( '' === $rule ) {
			return;
		}
		qdt_guard_record( $rule );
		$GLOBALS['qdt_guard_refused'] = $rule;
		// Keep a search, with a harmless word and no results. WordPress never sees the refused entry.
		$wp->query_vars['s']        = 'refused';
		$wp->query_vars['post__in'] = array( 0 );
	}
);

/** A refused search answers with status 400 (after WordPress sends its own status). */
add_action(
	'template_redirect',
	function () {
		if ( qdt_guard_refused() ) {
			status_header( 400 );
			nocache_headers();
		}
	}
);

/** The page title of a refused search does not show the placeholder word. */
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( qdt_guard_refused() ) {
			$parts['title'] = 'Search';
		}
		return $parts;
	}
);

/** Is the current search refused? The search template shows a short message, not the entry. */
function qdt_guard_refused() {
	return ! empty( $GLOBALS['qdt_guard_refused'] );
}

/** A daily summary of the refusals for the person on call. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'qdt_guard_summary' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 07:00' ), 'daily', 'qdt_guard_summary' );
		}
	}
);
add_action(
	'qdt_guard_summary',
	function () {
		$since = time() - DAY_IN_SECONDS;
		$rows  = array_filter( (array) get_option( 'qdt_guard_log', array() ), fn( $r ) => $r['time'] >= $since );
		if ( ! $rows ) {
			return;
		}
		$by_rule = array_count_values( array_column( $rows, 'rule' ) );
		$lines   = array();
		foreach ( $by_rule as $rule => $n ) {
			$lines[] = "$rule: $n";
		}
		wp_mail( get_option( 'admin_email' ), 'QDT County: refused search entries in the last 24 hours', implode( "\n", $lines ) );
	}
);

/** A dashboard box with the refusals of the last 7 days. */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'qdt_guard',
			'Search guard',
			function () {
				$since = time() - WEEK_IN_SECONDS;
				$rows  = array_filter( (array) get_option( 'qdt_guard_log', array() ), fn( $r ) => $r['time'] >= $since );
				printf( '<p>%d refused search entries in the last 7 days.</p>', count( $rows ) );
			}
		);
	}
);
