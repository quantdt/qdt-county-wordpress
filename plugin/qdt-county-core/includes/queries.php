<?php
/**
 * Queries: hide items after their end date, order meetings and events by their own date,
 * and helper functions for the blocks.
 */

defined( 'ABSPATH' ) || exit;

/** The meta query that hides an item after its end date. */
function qdt_not_expired_clause() {
	return array(
		'relation' => 'OR',
		array( 'key' => 'expires', 'compare' => 'NOT EXISTS' ),
		array( 'key' => 'expires', 'value' => '', 'compare' => '=' ),
		array( 'key' => 'expires', 'value' => qdt_now_iso(), 'compare' => '>', 'type' => 'CHAR' ),
	);
}

/** The current time in the site time zone, in the format of the date and time fields (Y-m-d\TH:i:s). */
function qdt_now_iso() {
	return wp_date( 'Y-m-d\TH:i:s' );
}

add_action(
	'pre_get_posts',
	function ( WP_Query $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		$type = $q->get( 'post_type' );
		if ( $q->is_home() || $q->is_post_type_archive( array( 'qdt_job' ) ) ) {
			$q->set( 'meta_query', array( qdt_not_expired_clause() ) );
		}
		if ( $q->is_post_type_archive( 'qdt_meeting' ) ) {
			$q->set( 'posts_per_page', -1 );
		}
		if ( $q->is_post_type_archive( array( 'qdt_document', 'qdt_department', 'qdt_event' ) ) ) {
			$q->set( 'posts_per_page', -1 );
			$q->set( 'orderby', 'title' );
			$q->set( 'order', 'ASC' );
		}
		unset( $type );
	}
);

/** Posts of a type, with optional meta order and filters. */
function qdt_posts( $type, $args = array() ) {
	return get_posts(
		array_merge(
			array(
				'post_type'        => $type,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'suppress_filters' => false,
			),
			$args
		)
	);
}

/** The next meetings (from today), by meeting date. */
function qdt_next_meetings( $limit = 3 ) {
	return qdt_posts(
		'qdt_meeting',
		array(
			'numberposts' => $limit,
			'meta_key'    => 'meeting_date',
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'meeting_date', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ),
		)
	);
}

/** News items of some types that have not expired. */
function qdt_news( $types, $limit = 3, $department = '' ) {
	$meta = array( qdt_not_expired_clause() );
	if ( $types ) {
		$meta[] = array( 'key' => 'news_type', 'value' => (array) $types, 'compare' => 'IN' );
	}
	if ( $department ) {
		$meta[] = array( 'key' => 'department', 'value' => $department );
	}
	return qdt_posts( 'post', array( 'numberposts' => $limit, 'meta_query' => $meta ) );
}

/** Events that end today or later, by start date. */
function qdt_upcoming_events( $limit = 3 ) {
	return qdt_posts(
		'qdt_event',
		array(
			'numberposts' => $limit,
			'meta_key'    => 'start',
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'end', 'value' => qdt_now_iso(), 'compare' => '>=' ) ),
		)
	);
}

/** Active alerts. */
function qdt_active_alerts() {
	return qdt_posts( 'qdt_alert', array( 'meta_query' => array( qdt_not_expired_clause() ), 'orderby' => 'date', 'order' => 'DESC' ) );
}

/** A post by its file name (post_name). */
function qdt_by_slug( $type, $slug ) {
	if ( ! $slug ) {
		return null;
	}
	$p = get_posts( array( 'post_type' => $type, 'name' => $slug, 'numberposts' => 1, 'post_status' => 'publish' ) );
	return $p ? $p[0] : null;
}

/** The Unix time of a date field. A value with no offset is in the site time zone. */
function qdt_ts( $iso ) {
	if ( ! $iso ) {
		return 0;
	}
	try {
		return ( new DateTimeImmutable( (string) $iso, wp_timezone() ) )->getTimestamp();
	} catch ( Exception $e ) {
		return 0;
	}
}

/** A date for people: "January 21, 2027". */
function qdt_long_date( $iso ) {
	$t = qdt_ts( $iso );
	return $t ? wp_date( 'F j, Y', $t ) : '';
}

/** A short date: "Jan 21". */
function qdt_short_date( $iso ) {
	$t = qdt_ts( $iso );
	return $t ? wp_date( 'M j', $t ) : '';
}

/** A time for people: "7:00 p.m.". */
function qdt_time( $iso ) {
	$t = qdt_ts( $iso );
	if ( ! $t ) {
		return '';
	}
	return str_replace( array( 'am', 'pm' ), array( 'a.m.', 'p.m.' ), wp_date( 'g:i a', $t ) );
}

/** Hide expired items automatically: once each hour, set them to draft. */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'qdt_expire_items' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'qdt_expire_items' );
		}
	}
);
add_action(
	'qdt_expire_items',
	function () {
		$old = get_posts(
			array(
				'post_type'   => qdt_expiring_types(),
				'post_status' => 'publish',
				'numberposts' => 200,
				'meta_query'  => array(
					array( 'key' => 'expires', 'value' => '', 'compare' => '!=' ),
					array( 'key' => 'expires', 'value' => qdt_now_iso(), 'compare' => '<=', 'type' => 'CHAR' ),
				),
			)
		);
		foreach ( $old as $p ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
		}
	}
);
