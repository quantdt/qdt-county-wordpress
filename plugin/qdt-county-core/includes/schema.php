<?php
/**
 * The content types and their fields. The fields agree with docs/content-model.md
 * of the shared content (qdt-county-hugo).
 *
 * Field format: key => array( label, control, options ).
 * Controls: text, textarea, url, email, date, datetime, number, select, department.
 */

defined( 'ABSPATH' ) || exit;

function qdt_schema() {
	return array(
		'qdt_department' => array(
			'singular' => 'Department',
			'plural'   => 'Departments',
			'slug'     => 'departments',
			'icon'     => 'dashicons-building',
			'public'   => true,
			'fields'   => array(
				'office_type' => array( 'Office type', 'select', array( 'department', 'constitutional officer' ) ),
				'icon'        => array( 'Icon name', 'text' ),
				'services'    => array( 'Services (one on each line)', 'textarea' ),
				'phone'       => array( 'Telephone', 'text' ),
				'email'       => array( 'Email', 'email' ),
				'address'     => array( 'Address', 'text' ),
				'hours'       => array( 'Hours', 'text' ),
				'head'        => array( 'Head (file name of the staff contact)', 'text' ),
			),
		),
		'qdt_meeting'    => array(
			'singular' => 'Meeting',
			'plural'   => 'Meetings',
			'slug'     => 'meetings',
			'icon'     => 'dashicons-groups',
			'public'   => true,
			'fields'   => array(
				'body'             => array( 'Public body', 'select', array( 'Board of Supervisors', 'Planning Commission' ) ),
				'meeting_date'     => array( 'Date and time of the meeting', 'datetime' ),
				'location'         => array( 'Location', 'text' ),
				'notice_posted'    => array( 'Date the notice was posted', 'date' ),
				'agenda_posted'    => array( 'Date the agenda was posted', 'date' ),
				'agenda'           => array( 'Agenda (PDF address)', 'url' ),
				'packet'           => array( 'Packet (PDF address)', 'url' ),
				'minutes'          => array( 'Minutes (PDF address)', 'url' ),
				'minutes_approved' => array( 'Date the minutes were approved', 'date' ),
				'minutes_posted'   => array( 'Date the minutes were posted', 'date' ),
				'video'            => array( 'Video address', 'url' ),
			),
		),
		'qdt_document'   => array(
			'singular' => 'Document',
			'plural'   => 'Documents',
			'slug'     => 'documents',
			'icon'     => 'dashicons-media-document',
			'public'   => true,
			'fields'   => array(
				'doc_type'   => array( 'Document type', 'select', array( 'Budget', 'Fee schedule', 'Form', 'Guide', 'Map', 'Ordinance', 'Plan', 'Policy', 'Report' ) ),
				'department' => array( 'Department', 'department' ),
				'doc_date'   => array( 'Date of the document', 'date' ),
				'file'       => array( 'File (PDF address)', 'url' ),
				'pages'      => array( 'Number of pages', 'number' ),
			),
		),
		'qdt_event'      => array(
			'singular' => 'Event',
			'plural'   => 'Events',
			'slug'     => 'events',
			'icon'     => 'dashicons-calendar-alt',
			'public'   => true,
			'fields'   => array(
				'start'      => array( 'Start', 'datetime' ),
				'end'        => array( 'End', 'datetime' ),
				'location'   => array( 'Location', 'text' ),
				'department' => array( 'Department', 'department' ),
				'cost'       => array( 'Cost', 'text' ),
			),
		),
		'qdt_job'        => array(
			'singular' => 'Job',
			'plural'   => 'Jobs',
			'slug'     => 'jobs',
			'icon'     => 'dashicons-businessperson',
			'public'   => true,
			'fields'   => array(
				'department' => array( 'Department', 'department' ),
				'job_type'   => array( 'Job type', 'select', array( 'Full time', 'Part time' ) ),
				'pay'        => array( 'Pay', 'text' ),
				'closes'     => array( 'Last day to apply', 'date' ),
				'expires'    => array( 'End date on the site', 'datetime' ),
			),
		),
		'qdt_alert'      => array(
			'singular' => 'Alert',
			'plural'   => 'Alerts',
			'slug'     => 'alerts',
			'icon'     => 'dashicons-warning',
			'public'   => false,
			'fields'   => array(
				'level'   => array( 'Level', 'select', array( 'info', 'warning', 'emergency' ) ),
				'link'    => array( 'Link to more information', 'text' ),
				'expires' => array( 'End time', 'datetime' ),
			),
		),
		'qdt_staff'      => array(
			'singular' => 'Staff contact',
			'plural'   => 'Staff directory',
			'slug'     => 'staff',
			'icon'     => 'dashicons-id',
			'public'   => false,
			'fields'   => array(
				'role'       => array( 'Job title or office', 'text' ),
				'department' => array( 'Department', 'department' ),
				'district'   => array( 'District (Board members only)', 'text' ),
				'phone'      => array( 'Telephone', 'text' ),
				'email'      => array( 'Email', 'email' ),
			),
		),
		'post'           => array(
			'fields' => array(
				'news_type'  => array( 'Type', 'select', array( 'news', 'notice', 'press release' ) ),
				'department' => array( 'Department', 'department' ),
				'expires'    => array( 'End date (for a public notice)', 'datetime' ),
			),
		),
	);
}

/** The content types that have an end date (the site hides them after it). */
function qdt_expiring_types() {
	return array( 'qdt_alert', 'qdt_job', 'post' );
}
