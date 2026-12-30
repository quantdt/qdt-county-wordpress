<?php
/**
 * Register the content types, their fields and the department author role.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'qdt_register_types', 5 );
function qdt_register_types() {
	foreach ( qdt_schema() as $type => $def ) {
		if ( 'post' !== $type ) {
			register_post_type(
				$type,
				array(
					'labels'             => array(
						'name'          => $def['plural'],
						'singular_name' => $def['singular'],
						'add_new_item'  => 'Add ' . strtolower( $def['singular'] ),
						'edit_item'     => 'Edit ' . strtolower( $def['singular'] ),
						'all_items'     => 'All ' . strtolower( $def['plural'] ),
					),
					'public'             => $def['public'],
					'publicly_queryable' => $def['public'],
					'show_ui'            => true,
					'show_in_rest'       => true,
					'has_archive'        => $def['public'] ? $def['slug'] : false,
					'rewrite'            => $def['public'] ? array( 'slug' => $def['slug'], 'with_front' => false ) : false,
					'menu_icon'          => $def['icon'],
					'supports'           => array( 'title', 'editor', 'excerpt', 'revisions', 'custom-fields', 'author' ),
					'capability_type'    => 'post',
					'map_meta_cap'       => true,
				)
			);
		}
		foreach ( $def['fields'] as $key => $field ) {
			$is_number = 'number' === $field[1];
			register_post_meta(
				$type,
				$key,
				array(
					'type'              => $is_number ? 'integer' : 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'default'           => $is_number ? 0 : '',
					'sanitize_callback' => qdt_sanitizer( $field[1] ),
					'auth_callback'     => function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}

/** A sanitize callback for each kind of control. */
function qdt_sanitizer( $control ) {
	switch ( $control ) {
		case 'url':
			return function ( $v ) {
				return esc_url_raw( (string) $v, array( 'http', 'https' ) );
			};
		case 'email':
			return 'sanitize_email';
		case 'number':
			return 'absint';
		case 'textarea':
			return 'sanitize_textarea_field';
		case 'date':
			return function ( $v ) {
				$v = sanitize_text_field( (string) $v );
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
			};
		case 'datetime':
			return 'qdt_normalize_datetime';
		default:
			return 'sanitize_text_field';
	}
}

/** The department author role: writes content and sends it for review. An editor publishes it. */
add_action( 'init', 'qdt_roles', 6 );
function qdt_roles() {
	if ( get_role( 'department_author' ) ) {
		return;
	}
	$caps                 = get_role( 'contributor' ) ? get_role( 'contributor' )->capabilities : array( 'read' => true );
	$caps['upload_files'] = true;
	add_role( 'department_author', 'Department author', $caps );
}

/** Pretty addresses: news items at /news/name/ and pages in folders. */
add_action( 'init', 'qdt_permalinks', 7 );
function qdt_permalinks() {
	if ( '/news/%postname%/' !== get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/news/%postname%/' );
		flush_rewrite_rules( false );
	}
}

/** The site keeps 25 revisions of each item (staff can restore an earlier version). */
add_filter(
	'wp_revisions_to_keep',
	function () {
		return 25;
	}
);

/**
 * Store each date and time in one format, in the site time zone: Y-m-d\TH:i:s.
 * Values with an offset (for example from the import) change to the site time zone.
 * So a text comparison of two values gives the correct order.
 */
function qdt_normalize_datetime( $v ) {
	$v = sanitize_text_field( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	try {
		$has_zone = (bool) preg_match( '/(Z|[+-]\d{2}:?\d{2})$/', $v );
		$d        = $has_zone ? new DateTimeImmutable( $v ) : new DateTimeImmutable( $v, wp_timezone() );
		return $d->setTimezone( wp_timezone() )->format( 'Y-m-d\TH:i:s' );
	} catch ( Exception $e ) {
		return '';
	}
}
