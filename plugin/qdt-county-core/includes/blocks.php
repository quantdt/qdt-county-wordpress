<?php
/**
 * The QDT blocks. Each block is rendered on the server, so the templates and the
 * static copy show the current data. assets/editor.js gives each block a preview
 * in the editor.
 */

defined( 'ABSPATH' ) || exit;

/** The blocks: name => array( title, attributes ). */
function qdt_block_list() {
	$blocks = array(
		'demo-bar'           => array( 'Demo notice bar', array() ),
		'alert-bar'          => array( 'Alert bar', array() ),
		'site-header'        => array( 'Site header', array() ),
		'site-footer'        => array( 'Site footer', array() ),
		'hero-search'        => array( 'Hero image with search', array( 'image' => array( 'type' => 'string', 'default' => 'courthouse' ) ) ),
		'top-tasks'          => array( 'Top tasks', array() ),
		'next-meetings'      => array( 'Next meetings', array( 'limit' => array( 'type' => 'number', 'default' => 3 ) ) ),
		'latest-news'        => array(
			'Latest news',
			array(
				'types' => array( 'type' => 'string', 'default' => 'news,press release' ),
				'title' => array( 'type' => 'string', 'default' => 'Latest news' ),
				'limit' => array( 'type' => 'number', 'default' => 3 ),
				'more'  => array( 'type' => 'string', 'default' => '/news/' ),
			),
		),
		'upcoming-events'    => array( 'Upcoming events', array( 'limit' => array( 'type' => 'number', 'default' => 3 ) ) ),
		'meeting-details'    => array( 'Meeting details', array() ),
		'meeting-archive'    => array( 'Meeting archive', array() ),
		'department-list'    => array( 'Department list', array( 'compact' => array( 'type' => 'boolean', 'default' => false ) ) ),
		'department-details' => array( 'Department details', array() ),
		'document-library'   => array( 'Document library', array() ),
		'document-details'   => array( 'Document details', array() ),
		'event-details'      => array( 'Event details', array() ),
		'event-list'         => array( 'Event list', array() ),
		'job-list'           => array( 'Job list', array() ),
		'job-details'        => array( 'Job details', array() ),
		'news-meta'          => array( 'News item details', array() ),
		'news-list'          => array( 'News list', array() ),
		'staff-directory'    => array( 'Staff directory', array() ),
		'board-members'      => array( 'Board members', array() ),
		'section-nav'        => array( 'Section menu', array() ),
		'breadcrumbs'        => array( 'Breadcrumbs', array() ),
		'static-search'      => array( 'Static search', array() ),
		'search-message'     => array( 'Search message', array() ),
		'county-map'         => array( 'County map', array() ),
	);
	$out = array();
	foreach ( $blocks as $name => $b ) {
		$out[] = array( 'name' => 'qdt/' . $name, 'title' => $b[0], 'attributes' => $b[1] );
	}
	return $out;
}

add_action(
	'init',
	function () {
		foreach ( qdt_block_list() as $b ) {
			$fn = 'qdt_block_' . str_replace( '-', '_', substr( $b['name'], 4 ) );
			register_block_type(
				$b['name'],
				array(
					'api_version'     => 3,
					'title'           => $b['title'],
					'category'        => 'widgets',
					'attributes'      => $b['attributes'],
					'render_callback' => function ( $attrs ) use ( $fn ) {
						ob_start();
						call_user_func( $fn, $attrs );
						return ob_get_clean();
					},
				)
			);
		}
	}
);

/* ------------------------------------------------------------------ helpers */

function qdt_url( $path ) {
	return esc_url( home_url( $path ) );
}

/** An icon from the theme, as inline SVG that screen readers skip. */
function qdt_icon( $name, $size = 24 ) {
	$file = get_theme_file_path( 'assets/icons/' . sanitize_file_name( $name ) . '.svg' );
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$svg = preg_replace( '/\swidth="\d+"/', ' width="' . (int) $size . '"', $svg, 1 );
	$svg = preg_replace( '/\sheight="\d+"/', ' height="' . (int) $size . '"', $svg, 1 );
	$svg = str_replace( '<svg', '<svg focusable="false"', $svg );
	return $svg;
}

function qdt_meta( $id, $key ) {
	return get_post_meta( $id, $key, true );
}

function qdt_dept_title( $slug ) {
	$d = qdt_by_slug( 'qdt_department', $slug );
	return $d ? $d->post_title : '';
}

function qdt_dept_link( $slug ) {
	$d = qdt_by_slug( 'qdt_department', $slug );
	return $d ? sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $d ) ), esc_html( $d->post_title ) ) : '';
}

function qdt_pdf_link( $url, $label ) {
	if ( ! $url ) {
		return '';
	}
	return sprintf( '<a class="qdt-file" href="%s">%s<span class="qdt-file-type"> (PDF)</span></a>', esc_url( $url ), esc_html( $label ) );
}

function qdt_none( $text ) {
	printf( '<p class="qdt-none">%s</p>', esc_html( $text ) );
}

/* -------------------------------------------------------------- site blocks */

function qdt_block_demo_bar() {
	$hugo   = 'https://quantdt.github.io/qdt-county-hugo/';
	$editor = 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode( 'https://quantdt.github.io/qdt-county-wordpress/playground/blueprint.json' );
	printf(
		'<div class="qdt-demo-bar"><p>%s</p><p class="qdt-demo-links"><a href="%s">%s</a> <a href="%s">%s</a> <a href="%s">%s</a></p></div>',
		esc_html( qdt_site( 'notice', 'This is a demonstration site for a fictional county. It is not the website of a government.' ) ),
		qdt_url( '/about-this-demo/' ),
		'About this demo',
		esc_url( $hugo ),
		'Hugo version',
		esc_url( $editor ),
		'Try the editor'
	);
}

function qdt_block_alert_bar() {
	$alerts = qdt_active_alerts();
	if ( ! $alerts ) {
		return;
	}
	$words = array( 'info' => 'Notice', 'warning' => 'Warning', 'emergency' => 'Emergency' );
	$icons = array( 'info' => 'news', 'warning' => 'alert', 'emergency' => 'alert' );
	echo '<div class="qdt-alerts" role="region" aria-label="Alerts">';
	foreach ( $alerts as $a ) {
		$level = qdt_meta( $a->ID, 'level' ) ? qdt_meta( $a->ID, 'level' ) : 'info';
		$link  = qdt_meta( $a->ID, 'link' );
		printf(
			'<div class="qdt-alert qdt-alert--%1$s"><span class="qdt-alert-label">%2$s%3$s</span><p>%4$s%5$s</p></div>',
			esc_attr( $level ),
			qdt_icon( $icons[ $level ] ?? 'alert', 20 ),
			esc_html( $words[ $level ] ?? 'Notice' ),
			esc_html( $a->post_title ),
			$link ? sprintf( ' <a href="%s">More information</a>', qdt_url( $link ) ) : ''
		);
	}
	echo '</div>';
}

function qdt_menu_items() {
	$menu  = (array) get_option( 'qdt_menu', array() );
	$tasks = (array) get_option( 'qdt_top_tasks', array() );
	$how   = array(
		'label' => 'How do I',
		'url'   => '/residents/',
		'items' => array_map(
			fn( $t ) => array( 'label' => $t['label'], 'url' => $t['url'] ),
			$tasks
		),
	);
	return array_merge( $menu, array( $how ) );
}

function qdt_block_site_header() {
	$logo = get_theme_file_uri( 'assets/brand/logo.svg' );
	echo '<header class="qdt-header"><div class="qdt-header-inner">';
	printf( '<a class="qdt-logo" href="%s"><img src="%s" width="240" height="60" alt="QDT County, Virginia: home"></a>', qdt_url( '/' ), esc_url( $logo ) );
	echo '<nav class="qdt-nav" aria-label="Main"><button class="qdt-nav-toggle" type="button" aria-expanded="false" aria-controls="qdt-menu">Menu</button>';
	echo '<ul class="qdt-menu" id="qdt-menu">';
	foreach ( qdt_menu_items() as $i => $group ) {
		$id = 'qdt-sub-' . $i;
		printf(
			'<li class="qdt-menu-group"><button class="qdt-menu-button" type="button" aria-expanded="false" aria-controls="%1$s">%2$s</button><ul class="qdt-submenu" id="%1$s" hidden>',
			esc_attr( $id ),
			esc_html( $group['label'] )
		);
		printf( '<li><a href="%s">%s</a></li>', qdt_url( $group['url'] ), esc_html( 'All of ' . strtolower( $group['label'] ) ) );
		foreach ( $group['items'] as $item ) {
			printf( '<li><a href="%s">%s</a></li>', qdt_url( $item['url'] ), esc_html( $item['label'] ) );
		}
		echo '</ul></li>';
	}
	echo '</ul></nav></div></header>';
}

function qdt_search_action() {
	return qdt_is_static() ? home_url( '/site-search/' ) : home_url( '/' );
}

function qdt_search_form( $id, $label = 'Search the County website' ) {
	$name = qdt_is_static() ? 'q' : 's';
	printf(
		'<form class="qdt-search" role="search" action="%1$s" method="get"><label for="%2$s">%3$s</label><span class="qdt-search-row"><input id="%2$s" type="search" name="%4$s" maxlength="100" autocomplete="off" placeholder="For example: taxes, trash, agendas"><button type="submit">%5$s<span class="screen-reader-text">Search</span></button></span></form>',
		esc_url( qdt_search_action() ),
		esc_attr( $id ),
		esc_html( $label ),
		esc_attr( $name ),
		qdt_icon( 'search', 22 )
	);
}

function qdt_block_hero_search( $attrs ) {
	$image = sanitize_file_name( $attrs['image'] ?? 'courthouse' );
	printf(
		'<section class="qdt-hero" aria-labelledby="qdt-hero-title"><img class="qdt-hero-image" src="%s" alt="" width="1600" height="600" fetchpriority="high"><div class="qdt-hero-inner"><h1 id="qdt-hero-title">How can we help you today?</h1>',
		esc_url( get_theme_file_uri( 'assets/brand/' . $image . '.webp' ) )
	);
	qdt_search_form( 'qdt-hero-search', 'Search the County website' );
	echo '</div></section>';
}

function qdt_block_top_tasks() {
	$tasks = (array) get_option( 'qdt_top_tasks', array() );
	echo '<nav class="qdt-tasks" aria-label="Top tasks"><ul>';
	foreach ( $tasks as $t ) {
		printf( '<li><a href="%s">%s<span>%s</span></a></li>', qdt_url( $t['url'] ), qdt_icon( $t['icon'], 32 ), esc_html( $t['label'] ) );
	}
	echo '</ul></nav>';
}

/* ---------------------------------------------------------------- meetings */

function qdt_meeting_label( $m ) {
	return qdt_meta( $m->ID, 'body' );
}

function qdt_agenda_visible( $id ) {
	$posted = qdt_meta( $id, 'agenda_posted' );
	return qdt_meta( $id, 'agenda' ) && $posted && $posted <= wp_date( 'Y-m-d' );
}

function qdt_block_next_meetings( $attrs ) {
	echo '<section class="qdt-panel" aria-labelledby="qdt-next-meetings"><h2 id="qdt-next-meetings">Next meetings</h2>';
	$list = qdt_next_meetings( (int) ( $attrs['limit'] ?? 3 ) );
	if ( ! $list ) {
		qdt_none( 'No meetings are scheduled.' );
	} else {
		echo '<ul class="qdt-list">';
		foreach ( $list as $m ) {
			$date = qdt_meta( $m->ID, 'meeting_date' );
			printf(
				'<li class="qdt-dated"><span class="qdt-date-badge" aria-hidden="true"><span>%s</span><span>%s</span></span><span><a href="%s">%s</a><span class="qdt-small">%s, %s</span>%s</span></li>',
				esc_html( wp_date( 'M', qdt_ts( $date ) ) ),
				esc_html( wp_date( 'j', qdt_ts( $date ) ) ),
				esc_url( get_permalink( $m ) ),
				esc_html( qdt_meeting_label( $m ) ),
				esc_html( qdt_long_date( $date ) ),
				esc_html( qdt_time( $date ) ),
				qdt_agenda_visible( $m->ID ) ? '<span class="qdt-small">' . qdt_pdf_link( qdt_meta( $m->ID, 'agenda' ), 'Agenda' ) . '</span>' : ''
			);
		}
		echo '</ul>';
	}
	printf( '<p class="qdt-more"><a href="%s">All agendas and minutes</a></p></section>', qdt_url( '/meetings/' ) );
}

function qdt_foia_text( $f, $what ) {
	$labels = array(
		'ok'   => 'On time',
		'late' => 'Late',
		'due'  => 'Not posted yet',
	);
	return sprintf(
		'%s: last day %s. %s%s.',
		'notice' === $what ? 'Notice of the meeting' : 'Approved minutes on the website',
		qdt_long_date( $f['last'] ),
		$labels[ $f['status'] ],
		$f['posted'] ? ', posted ' . qdt_long_date( $f['posted'] ) : ''
	);
}

function qdt_block_meeting_details() {
	$id   = get_the_ID();
	$date = qdt_meta( $id, 'meeting_date' );
	echo '<div class="qdt-card qdt-meeting">';
	printf(
		'<dl class="qdt-facts"><div><dt>Date</dt><dd>%s</dd></div><div><dt>Time</dt><dd>%s</dd></div><div><dt>Location</dt><dd>%s</dd></div><div><dt>Public body</dt><dd>%s</dd></div></dl>',
		esc_html( qdt_long_date( $date ) ),
		esc_html( qdt_time( $date ) ),
		esc_html( qdt_meta( $id, 'location' ) ),
		esc_html( qdt_meta( $id, 'body' ) )
	);
	echo '<h2>Meeting files</h2><ul class="qdt-files">';
	$any = false;
	if ( qdt_agenda_visible( $id ) ) {
		echo '<li>' . qdt_pdf_link( qdt_meta( $id, 'agenda' ), 'Agenda' ) . '</li>';
		$any = true;
		if ( qdt_meta( $id, 'packet' ) ) {
			echo '<li>' . qdt_pdf_link( qdt_meta( $id, 'packet' ), 'Meeting packet' ) . '</li>';
		}
	}
	if ( qdt_meta( $id, 'minutes' ) ) {
		echo '<li>' . qdt_pdf_link( qdt_meta( $id, 'minutes' ), 'Approved minutes' ) . '</li>';
		$any = true;
	}
	if ( qdt_meta( $id, 'video' ) ) {
		printf( '<li><a href="%s">Video of the meeting</a></li>', esc_url( qdt_meta( $id, 'video' ) ) );
		$any = true;
	}
	echo '</ul>';
	if ( ! $any ) {
		qdt_none( 'The County posts the agenda at least five working days before the meeting.' );
	}
	echo '<h2>Virginia FOIA dates</h2><ul class="qdt-foia">';
	foreach ( qdt_foia_status( $id ) as $what => $f ) {
		printf( '<li class="qdt-foia--%s">%s</li>', esc_attr( $f['status'] ), esc_html( qdt_foia_text( $f, $what ) ) );
	}
	echo '</ul></div>';
}

function qdt_block_meeting_archive() {
	$all   = qdt_posts( 'qdt_meeting', array( 'meta_key' => 'meeting_date', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
	$today = wp_date( 'Y-m-d' );
	$next  = array_reverse( array_filter( $all, fn( $m ) => qdt_meta( $m->ID, 'meeting_date' ) >= $today ) );
	$past  = array_filter( $all, fn( $m ) => qdt_meta( $m->ID, 'meeting_date' ) < $today );
	foreach ( array( 'Next meetings' => array_slice( $next, 0, 6 ), 'Past meetings' => $past ) as $heading => $rows ) {
		printf( '<h2>%s</h2>', esc_html( $heading ) );
		if ( ! $rows ) {
			qdt_none( 'No meetings.' );
			continue;
		}
		echo '<table class="qdt-table"><thead><tr><th scope="col">Date</th><th scope="col">Public body</th><th scope="col">Agenda</th><th scope="col">Packet</th><th scope="col">Minutes</th></tr></thead><tbody>';
		foreach ( $rows as $m ) {
			$visible = qdt_agenda_visible( $m->ID );
			printf(
				'<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
				esc_url( get_permalink( $m ) ),
				esc_html( qdt_long_date( qdt_meta( $m->ID, 'meeting_date' ) ) ),
				esc_html( qdt_meta( $m->ID, 'body' ) ),
				$visible ? qdt_pdf_link( qdt_meta( $m->ID, 'agenda' ), 'Agenda' ) : '<span class="qdt-small">Not posted yet</span>',
				$visible && qdt_meta( $m->ID, 'packet' ) ? qdt_pdf_link( qdt_meta( $m->ID, 'packet' ), 'Packet' ) : '<span class="qdt-small">None</span>',
				qdt_meta( $m->ID, 'minutes' ) ? qdt_pdf_link( qdt_meta( $m->ID, 'minutes' ), 'Minutes' ) : '<span class="qdt-small">Not approved yet</span>'
			);
		}
		echo '</tbody></table>';
	}
}

/* ------------------------------------------------------------- departments */

function qdt_block_department_list( $attrs ) {
	$compact = ! empty( $attrs['compact'] );
	$list    = qdt_posts( 'qdt_department', array( 'orderby' => 'title', 'order' => 'ASC' ) );
	if ( $compact ) {
		echo '<table class="qdt-table"><thead><tr><th scope="col">Office</th><th scope="col">Telephone</th><th scope="col">Hours</th></tr></thead><tbody>';
		foreach ( $list as $d ) {
			printf( '<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td></tr>', esc_url( get_permalink( $d ) ), esc_html( $d->post_title ), esc_html( qdt_meta( $d->ID, 'phone' ) ), esc_html( qdt_meta( $d->ID, 'hours' ) ) );
		}
		echo '</tbody></table>';
		return;
	}
	echo '<ul class="qdt-cards">';
	foreach ( $list as $d ) {
		printf(
			'<li class="qdt-card"><h2 class="qdt-card-title">%s<a href="%s">%s</a></h2><p>%s</p><p class="qdt-small">%s</p></li>',
			qdt_icon( qdt_meta( $d->ID, 'icon' ), 28 ),
			esc_url( get_permalink( $d ) ),
			esc_html( $d->post_title ),
			esc_html( get_the_excerpt( $d ) ),
			esc_html( qdt_meta( $d->ID, 'phone' ) )
		);
	}
	echo '</ul>';
}

function qdt_block_department_details() {
	$id   = get_the_ID();
	$slug = get_post_field( 'post_name', $id );
	$head = qdt_by_slug( 'qdt_staff', qdt_meta( $id, 'head' ) );
	echo '<div class="qdt-card qdt-contact"><h2>Contact</h2><dl class="qdt-facts">';
	if ( $head ) {
		printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( qdt_meta( $head->ID, 'role' ) ), esc_html( $head->post_title ) );
	}
	printf(
		'<div><dt>Telephone</dt><dd>%s</dd></div><div><dt>Email</dt><dd>%s</dd></div><div><dt>Address</dt><dd>%s</dd></div><div><dt>Hours</dt><dd>%s</dd></div></dl>',
		esc_html( qdt_meta( $id, 'phone' ) ),
		esc_html( qdt_meta( $id, 'email' ) ),
		esc_html( qdt_meta( $id, 'address' ) ),
		esc_html( qdt_meta( $id, 'hours' ) )
	);
	echo '<p class="qdt-small">The telephone numbers and email addresses of this demonstration are not real.</p></div>';
	$services = array_filter( array_map( 'trim', explode( "\n", (string) qdt_meta( $id, 'services' ) ) ) );
	if ( $services ) {
		echo '<h2>Services</h2><ul class="qdt-services">';
		foreach ( $services as $s ) {
			printf( '<li>%s</li>', esc_html( $s ) );
		}
		echo '</ul>';
	}
	$docs = qdt_posts( 'qdt_document', array( 'meta_key' => 'department', 'meta_value' => $slug, 'orderby' => 'title', 'order' => 'ASC' ) );
	if ( $docs ) {
		echo '<h2>Documents and forms</h2><ul class="qdt-files">';
		foreach ( $docs as $doc ) {
			echo '<li>' . qdt_pdf_link( qdt_meta( $doc->ID, 'file' ), $doc->post_title ) . '</li>';
		}
		echo '</ul>';
	}
	$news = qdt_news( array(), 3, $slug );
	if ( $news ) {
		echo '<h2>News</h2><ul class="qdt-list">';
		foreach ( $news as $n ) {
			printf( '<li><a href="%s">%s</a> <span class="qdt-small">%s</span></li>', esc_url( get_permalink( $n ) ), esc_html( $n->post_title ), esc_html( get_the_date( 'F j, Y', $n ) ) );
		}
		echo '</ul>';
	}
}

/* --------------------------------------------------------------- documents */

function qdt_block_document_library() {
	$docs  = qdt_posts( 'qdt_document', array( 'orderby' => 'title', 'order' => 'ASC' ) );
	$types = array_unique( array_map( fn( $d ) => qdt_meta( $d->ID, 'doc_type' ), $docs ) );
	sort( $types );
	echo '<div class="qdt-filter" data-qdt-filter><label for="qdt-doc-type">Type of document</label><select id="qdt-doc-type"><option value="">All types</option>';
	foreach ( $types as $t ) {
		printf( '<option value="%1$s">%1$s</option>', esc_html( $t ) );
	}
	echo '</select><p class="qdt-small" aria-live="polite" data-qdt-count></p></div>';
	echo '<table class="qdt-table" data-qdt-rows><thead><tr><th scope="col">Document</th><th scope="col">Type</th><th scope="col">Department</th><th scope="col">Date</th></tr></thead><tbody>';
	foreach ( $docs as $d ) {
		printf(
			'<tr data-type="%s"><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_attr( qdt_meta( $d->ID, 'doc_type' ) ),
			qdt_pdf_link( qdt_meta( $d->ID, 'file' ), $d->post_title ),
			esc_html( qdt_meta( $d->ID, 'doc_type' ) ),
			qdt_dept_link( qdt_meta( $d->ID, 'department' ) ),
			esc_html( qdt_long_date( qdt_meta( $d->ID, 'doc_date' ) ) )
		);
	}
	echo '</tbody></table>';
}

function qdt_block_document_details() {
	$id    = get_the_ID();
	$pages = (int) qdt_meta( $id, 'pages' );
	echo '<div class="qdt-card">';
	printf(
		'<dl class="qdt-facts"><div><dt>Type</dt><dd>%s</dd></div><div><dt>Department</dt><dd>%s</dd></div><div><dt>Date</dt><dd>%s</dd></div><div><dt>Pages</dt><dd>%s</dd></div></dl>',
		esc_html( qdt_meta( $id, 'doc_type' ) ),
		qdt_dept_link( qdt_meta( $id, 'department' ) ),
		esc_html( qdt_long_date( qdt_meta( $id, 'doc_date' ) ) ),
		$pages ? esc_html( (string) $pages ) : ''
	);
	if ( qdt_meta( $id, 'file' ) ) {
		printf( '<p><a class="qdt-button" href="%s">Open the document<span class="qdt-file-type"> (PDF)</span></a></p>', esc_url( qdt_meta( $id, 'file' ) ) );
	}
	echo '</div>';
}

/* ------------------------------------------------------------ events, jobs */

function qdt_event_when( $id ) {
	$start = qdt_meta( $id, 'start' );
	$end   = qdt_meta( $id, 'end' );
	$same  = substr( $start, 0, 10 ) === substr( $end, 0, 10 );
	return $same
		? sprintf( '%s, %s to %s', qdt_long_date( $start ), qdt_time( $start ), qdt_time( $end ) )
		: sprintf( '%s to %s', qdt_long_date( $start ), qdt_long_date( $end ) );
}

function qdt_block_upcoming_events( $attrs ) {
	echo '<section class="qdt-panel" aria-labelledby="qdt-events"><h2 id="qdt-events">Events</h2>';
	$list = qdt_upcoming_events( (int) ( $attrs['limit'] ?? 3 ) );
	if ( ! $list ) {
		qdt_none( 'No events are scheduled.' );
	} else {
		echo '<ul class="qdt-list">';
		foreach ( $list as $e ) {
			printf( '<li><a href="%s">%s</a><span class="qdt-small">%s</span></li>', esc_url( get_permalink( $e ) ), esc_html( $e->post_title ), esc_html( qdt_event_when( $e->ID ) ) );
		}
		echo '</ul>';
	}
	printf( '<p class="qdt-more"><a href="%s">All events</a></p></section>', qdt_url( '/events/' ) );
}

function qdt_block_event_list() {
	$list = qdt_upcoming_events( 50 );
	if ( ! $list ) {
		qdt_none( 'No events are scheduled.' );
		return;
	}
	echo '<ul class="qdt-cards">';
	foreach ( $list as $e ) {
		printf(
			'<li class="qdt-card"><h2 class="qdt-card-title"><a href="%s">%s</a></h2><p class="qdt-small">%s · %s</p><p>%s</p></li>',
			esc_url( get_permalink( $e ) ),
			esc_html( $e->post_title ),
			esc_html( qdt_event_when( $e->ID ) ),
			esc_html( qdt_meta( $e->ID, 'location' ) ),
			esc_html( get_the_excerpt( $e ) )
		);
	}
	echo '</ul>';
}

function qdt_block_event_details() {
	$id = get_the_ID();
	printf(
		'<div class="qdt-card"><dl class="qdt-facts"><div><dt>When</dt><dd>%s</dd></div><div><dt>Where</dt><dd>%s</dd></div><div><dt>Cost</dt><dd>%s</dd></div><div><dt>Department</dt><dd>%s</dd></div></dl></div>',
		esc_html( qdt_event_when( $id ) ),
		esc_html( qdt_meta( $id, 'location' ) ),
		esc_html( qdt_meta( $id, 'cost' ) ),
		qdt_dept_link( qdt_meta( $id, 'department' ) )
	);
}

function qdt_block_job_list() {
	$jobs = qdt_posts( 'qdt_job', array( 'meta_query' => array( qdt_not_expired_clause() ), 'orderby' => 'title', 'order' => 'ASC' ) );
	if ( ! $jobs ) {
		qdt_none( 'The County has no open jobs at this time.' );
		return;
	}
	echo '<table class="qdt-table"><thead><tr><th scope="col">Job</th><th scope="col">Department</th><th scope="col">Type</th><th scope="col">Pay</th><th scope="col">Last day to apply</th></tr></thead><tbody>';
	foreach ( $jobs as $j ) {
		printf(
			'<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_url( get_permalink( $j ) ),
			esc_html( $j->post_title ),
			esc_html( qdt_dept_title( qdt_meta( $j->ID, 'department' ) ) ),
			esc_html( qdt_meta( $j->ID, 'job_type' ) ),
			esc_html( qdt_meta( $j->ID, 'pay' ) ),
			esc_html( qdt_long_date( qdt_meta( $j->ID, 'closes' ) ) )
		);
	}
	echo '</tbody></table>';
}

function qdt_block_job_details() {
	$id = get_the_ID();
	printf(
		'<div class="qdt-card"><dl class="qdt-facts"><div><dt>Department</dt><dd>%s</dd></div><div><dt>Type</dt><dd>%s</dd></div><div><dt>Pay</dt><dd>%s</dd></div><div><dt>Last day to apply</dt><dd>%s</dd></div></dl></div>',
		qdt_dept_link( qdt_meta( $id, 'department' ) ),
		esc_html( qdt_meta( $id, 'job_type' ) ),
		esc_html( qdt_meta( $id, 'pay' ) ),
		esc_html( qdt_long_date( qdt_meta( $id, 'closes' ) ) )
	);
}

/* -------------------------------------------------------------------- news */

function qdt_news_type_label( $id ) {
	$t = qdt_meta( $id, 'news_type' );
	return array( 'notice' => 'Public notice', 'press release' => 'Press release' )[ $t ] ?? 'News';
}

function qdt_block_latest_news( $attrs ) {
	$types = array_filter( array_map( 'trim', explode( ',', $attrs['types'] ?? '' ) ) );
	$title = $attrs['title'] ?? 'Latest news';
	$hid   = 'qdt-' . sanitize_title( $title );
	printf( '<section class="qdt-panel" aria-labelledby="%s"><h2 id="%s">%s</h2>', esc_attr( $hid ), esc_attr( $hid ), esc_html( $title ) );
	$list = qdt_news( $types, (int) ( $attrs['limit'] ?? 3 ) );
	if ( ! $list ) {
		qdt_none( 'No items at this time.' );
	} else {
		echo '<ul class="qdt-list">';
		foreach ( $list as $n ) {
			printf( '<li><a href="%s">%s</a><span class="qdt-small">%s · %s</span></li>', esc_url( get_permalink( $n ) ), esc_html( $n->post_title ), esc_html( qdt_news_type_label( $n->ID ) ), esc_html( get_the_date( 'F j, Y', $n ) ) );
		}
		echo '</ul>';
	}
	printf( '<p class="qdt-more"><a href="%s">%s</a></p></section>', qdt_url( $attrs['more'] ?? '/news/' ), esc_html( 'All news and notices' ) );
}

function qdt_block_news_list() {
	$list = qdt_news( array(), 50 );
	echo '<ul class="qdt-news">';
	foreach ( $list as $n ) {
		printf(
			'<li><span class="qdt-tag">%s</span><h2 class="qdt-card-title"><a href="%s">%s</a></h2><p class="qdt-small">%s</p><p>%s</p></li>',
			esc_html( qdt_news_type_label( $n->ID ) ),
			esc_url( get_permalink( $n ) ),
			esc_html( $n->post_title ),
			esc_html( get_the_date( 'F j, Y', $n ) ),
			esc_html( get_the_excerpt( $n ) )
		);
	}
	echo '</ul>';
}

function qdt_block_news_meta() {
	$id = get_the_ID();
	printf(
		'<p class="qdt-news-meta"><span class="qdt-tag">%s</span> %s%s</p>',
		esc_html( qdt_news_type_label( $id ) ),
		esc_html( get_the_date( 'F j, Y', $id ) ),
		qdt_meta( $id, 'department' ) ? ' · ' . qdt_dept_link( qdt_meta( $id, 'department' ) ) : ''
	);
}

/* --------------------------------------------------------------- people */

function qdt_block_staff_directory() {
	$staff = qdt_posts( 'qdt_staff', array( 'orderby' => 'title', 'order' => 'ASC' ) );
	echo '<table class="qdt-table"><thead><tr><th scope="col">Name</th><th scope="col">Job title or office</th><th scope="col">Department</th><th scope="col">Telephone</th><th scope="col">Email</th></tr></thead><tbody>';
	foreach ( $staff as $s ) {
		printf(
			'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( $s->post_title ),
			esc_html( qdt_meta( $s->ID, 'role' ) ),
			esc_html( qdt_dept_title( qdt_meta( $s->ID, 'department' ) ) ),
			esc_html( qdt_meta( $s->ID, 'phone' ) ),
			esc_html( qdt_meta( $s->ID, 'email' ) )
		);
	}
	echo '</tbody></table><p class="qdt-small">All the people in this directory are invented.</p>';
}

function qdt_block_board_members() {
	$members = array_filter( qdt_posts( 'qdt_staff', array( 'orderby' => 'title', 'order' => 'ASC' ) ), fn( $s ) => (bool) qdt_meta( $s->ID, 'district' ) );
	$rank    = fn( $s ) => str_starts_with( qdt_meta( $s->ID, 'role' ), 'Chair' ) ? 0 : ( str_starts_with( qdt_meta( $s->ID, 'role' ), 'Vice' ) ? 1 : 2 );
	usort( $members, fn( $a, $b ) => $rank( $a ) <=> $rank( $b ) ?: strcmp( $a->post_title, $b->post_title ) );
	echo '<ul class="qdt-cards qdt-people">';
	foreach ( $members as $m ) {
		$name     = $m->post_title;
		$initials = implode( '', array_map( fn( $w ) => mb_substr( $w, 0, 1 ), explode( ' ', $name ) ) );
		printf(
			'<li class="qdt-card"><span class="qdt-initials" aria-hidden="true">%s</span><h2 class="qdt-card-title">%s</h2><p>%s</p><p class="qdt-small">%s District · %s</p></li>',
			esc_html( $initials ),
			esc_html( $name ),
			esc_html( qdt_meta( $m->ID, 'role' ) ),
			esc_html( qdt_meta( $m->ID, 'district' ) ),
			esc_html( qdt_meta( $m->ID, 'email' ) )
		);
	}
	echo '</ul><p class="qdt-small">All the people on this page are invented.</p>';
}

/* ----------------------------------------------------------- navigation */

function qdt_block_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$crumbs = array( array( home_url( '/' ), 'Home' ) );
	$obj    = get_queried_object();
	if ( is_singular( 'page' ) && $obj ) {
		foreach ( array_reverse( get_post_ancestors( $obj ) ) as $pid ) {
			$crumbs[] = array( get_permalink( $pid ), get_the_title( $pid ) );
		}
	} elseif ( is_singular() && $obj ) {
		$type = get_post_type_object( $obj->post_type );
		if ( 'post' === $obj->post_type ) {
			$crumbs[] = array( home_url( '/news/' ), 'News and notices' );
		} elseif ( $type && $type->has_archive ) {
			$crumbs[] = array( get_post_type_archive_link( $obj->post_type ), $type->labels->name );
		}
	}
	echo '<nav class="qdt-breadcrumbs" aria-label="Breadcrumb"><ol>';
	foreach ( $crumbs as $c ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $c[0] ), esc_html( $c[1] ) );
	}
	echo '</ol></nav>';
}

function qdt_block_section_nav() {
	$obj = get_queried_object();
	if ( ! is_singular( 'page' ) || ! $obj ) {
		return;
	}
	$anc  = get_post_ancestors( $obj );
	$root = $anc ? end( $anc ) : $obj->ID;
	$kids = get_pages( array( 'child_of' => $root, 'sort_column' => 'menu_order,post_title' ) );
	if ( ! $kids ) {
		return;
	}
	printf( '<nav class="qdt-section-nav" aria-label="%s"><h2>%s</h2><ul>', esc_attr( get_the_title( $root ) ), esc_html( get_the_title( $root ) ) );
	foreach ( array_merge( array( get_post( $root ) ), $kids ) as $p ) {
		$current = $p->ID === $obj->ID ? ' aria-current="page"' : '';
		printf( '<li><a href="%s"%s>%s</a></li>', esc_url( get_permalink( $p ) ), $current, esc_html( $p->ID === $root ? 'Overview' : $p->post_title ) );
	}
	echo '</ul></nav>';
}

/* --------------------------------------------------------------- footer */

function qdt_block_site_footer() {
	echo '<footer class="qdt-footer"><div class="qdt-footer-inner">';
	printf(
		'<div class="qdt-footer-brand"><img src="%s" width="96" height="96" alt="Seal of QDT County, Virginia"><p><strong>QDT County, Virginia</strong><br>%s<br>%s<br>%s</p></div>',
		esc_url( get_theme_file_uri( 'assets/brand/seal-reverse.svg' ) ),
		esc_html( qdt_site( 'address' ) ),
		esc_html( 'Telephone ' . qdt_site( 'phone' ) ),
		esc_html( qdt_site( 'hours' ) )
	);
	echo '<nav aria-label="Footer"><ul>';
	foreach ( array( '/contact/' => 'Contact us', '/foia/' => 'Public records (FOIA)', '/accessibility/' => 'Accessibility', '/privacy/' => 'Privacy', '/about-this-demo/' => 'About this demonstration' ) as $u => $l ) {
		printf( '<li><a href="%s">%s</a></li>', qdt_url( $u ), esc_html( $l ) );
	}
	echo '</ul></nav>';
	echo '<p class="qdt-footer-note">For an emergency, call 911. QDT County is a fictional county. All the people, meetings, documents and numbers on this site are invented. Built by Quantitative Data Technologies (QDT).</p>';
	echo '</div></footer>';
}

/* --------------------------------------------------------------- search */

function qdt_block_static_search() {
	$base = trailingslashit( home_url( '/' ) );
	echo '<div class="qdt-static-search">';
	qdt_search_form( 'qdt-page-search', 'Search the County website' );
	printf( '<div id="qdt-search-results" aria-live="polite" data-pagefind-base="%s"></div>', esc_attr( $base . 'pagefind/' ) );
	echo '<p class="qdt-small qdt-search-refused" hidden>The search could not use these words. Use letters and numbers only.</p>';
	echo '</div>';
}

function qdt_block_search_message() {
	if ( qdt_guard_refused() ) {
		echo '<p class="qdt-search-refused">The search could not use these words. Use letters and numbers only.</p>';
		return;
	}
	global $wp_query;
	printf( '<p>%s</p>', esc_html( sprintf( '%d results for "%s".', (int) $wp_query->found_posts, get_search_query( false ) ) ) );
}

function qdt_block_county_map() {
	printf(
		'<figure class="qdt-map"><img src="%s" width="800" height="560" alt="%s"><figcaption>The five supervisor districts of QDT County. The map is invented.</figcaption></figure>',
		esc_url( get_theme_file_uri( 'assets/brand/county-map.svg' ) ),
		esc_attr( 'Map of QDT County with five districts: Courthouse in the center, Mill in the north, Fields in the east, River in the south and Pine in the west.' )
	);
}
