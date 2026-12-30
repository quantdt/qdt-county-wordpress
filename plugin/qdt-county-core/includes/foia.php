<?php
/**
 * Virginia Freedom of Information Act dates for meetings.
 * - The notice of a meeting: at least 3 working days before it (Code of Virginia § 2.2-3707).
 * - Approved minutes on the website: within 7 working days of the approval (§ 2.2-3707.2).
 * Working days are Monday to Friday, except the holidays in the option qdt_holidays.
 */

defined( 'ABSPATH' ) || exit;

function qdt_holidays() {
	static $set = null;
	if ( null === $set ) {
		$set = array_flip( (array) get_option( 'qdt_holidays', array() ) );
	}
	return $set;
}

function qdt_is_working_day( DateTimeImmutable $d ) {
	return (int) $d->format( 'N' ) < 6 && ! isset( qdt_holidays()[ $d->format( 'Y-m-d' ) ] );
}

/** The date n working days after (n > 0) or before (n < 0) a date. */
function qdt_add_working_days( $date, $n ) {
	$d    = new DateTimeImmutable( substr( (string) $date, 0, 10 ) );
	$step = $n > 0 ? '+1 day' : '-1 day';
	$left = abs( $n );
	while ( $left > 0 ) {
		$d = $d->modify( $step );
		if ( qdt_is_working_day( $d ) ) {
			--$left;
		}
	}
	return $d->format( 'Y-m-d' );
}

/**
 * The FOIA dates and their status for a meeting.
 * Status values: ok, late, due (not posted yet, the last day is in the future), none.
 */
function qdt_foia_status( $post_id ) {
	$date     = get_post_meta( $post_id, 'meeting_date', true );
	$notice   = get_post_meta( $post_id, 'notice_posted', true );
	$approved = get_post_meta( $post_id, 'minutes_approved', true );
	$posted   = get_post_meta( $post_id, 'minutes_posted', true );
	$today    = wp_date( 'Y-m-d' );
	$out      = array();
	if ( $date ) {
		$last          = qdt_add_working_days( $date, -3 );
		$out['notice'] = array(
			'last'   => $last,
			'posted' => $notice,
			'status' => $notice ? ( $notice <= $last ? 'ok' : 'late' ) : ( $today <= $last ? 'due' : 'late' ),
		);
	}
	if ( $approved ) {
		$last           = qdt_add_working_days( $approved, 7 );
		$out['minutes'] = array(
			'last'   => $last,
			'posted' => $posted,
			'status' => $posted ? ( $posted <= $last ? 'ok' : 'late' ) : ( $today <= $last ? 'due' : 'late' ),
		);
	}
	return $out;
}

/** A warning in the editor when a FOIA date is late or near. */
add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'qdt_meeting' !== $screen->post_type || 'post' !== $screen->base || empty( $_GET['post'] ) ) {
			return;
		}
		$foia = qdt_foia_status( absint( $_GET['post'] ) );
		foreach ( $foia as $what => $f ) {
			if ( 'late' === $f['status'] || 'due' === $f['status'] ) {
				$label = 'notice' === $what ? 'notice of this meeting' : 'approved minutes';
				printf(
					'<div class="notice notice-%s"><p>%s</p></div>',
					'late' === $f['status'] ? 'error' : 'warning',
					esc_html( sprintf( 'Virginia FOIA: post the %s by %s.', $label, $f['last'] ) )
				);
			}
		}
	}
);
