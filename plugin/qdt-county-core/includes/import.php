<?php
/**
 * Import the shared content (tools/build_import.py makes import/content.json from
 * the shared-v1 files of qdt-county-hugo). The build and the Try the editor
 * blueprint call qdt_import() one time, on an empty site.
 *
 * The same importer is the base of the content migration for a real county.
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param string $json_path  The import file.
 * @param string $files_base The address of the folder with the PDF files (it replaces {FILES}).
 * @return array Counts by content type.
 */
function qdt_import( $json_path, $files_base ) {
	if ( ! defined( 'QDT_IMPORTING' ) ) {
		define( 'QDT_IMPORTING', true );
	}
	$data = json_decode( file_get_contents( $json_path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $data ) ) {
		return array( 'error' => 'The import file is not valid JSON.' );
	}

	update_option( 'timezone_string', 'America/New_York' );
	update_option( 'blogname', 'QDT County, Virginia' );
	update_option( 'blogdescription', 'A demonstration site for a fictional county' );
	update_option( 'date_format', 'F j, Y' );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );
	foreach ( array( 'site', 'menu', 'top_tasks', 'holidays' ) as $key ) {
		if ( isset( $data['options'][ $key ] ) ) {
			update_option( 'qdt_' . $key, $data['options'][ $key ], false );
		}
	}

	// Remove the sample content of a new WordPress site.
	foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'numberposts' => -1, 'post_status' => 'any' ) ) as $p ) {
		wp_delete_post( $p->ID, true );
	}

	$files_base = trailingslashit( $files_base );
	$counts     = array();
	$page_ids   = array();
	$items      = $data['items'];
	// Parent pages first.
	usort( $items, fn( $a, $b ) => substr_count( $a['path'] ?? '', '/' ) <=> substr_count( $b['path'] ?? '', '/' ) );

	foreach ( $items as $item ) {
		$type    = $item['type'];
		$content = str_replace( '{FILES}', $files_base, $item['content'] ?? '' );
		$date    = qdt_normalize_datetime( $item['date'] ?? '' );
		$status  = ( $date && qdt_ts( $date ) > time() ) ? 'future' : 'publish';
		$post    = array(
			'post_type'    => $type,
			'post_title'   => $item['title'],
			'post_name'    => $item['slug'],
			'post_content' => $content,
			'post_excerpt' => $item['excerpt'] ?? '',
			'post_status'  => $status,
			'menu_order'   => (int) ( $item['menu_order'] ?? 0 ),
			'post_author'  => 1,
		);
		if ( $date ) {
			$post['post_date']     = str_replace( 'T', ' ', $date );
			$post['post_date_gmt'] = get_gmt_from_date( $post['post_date'] );
		}
		if ( 'page' === $type && ! empty( $item['path'] ) ) {
			$parent = dirname( $item['path'] );
			if ( '.' !== $parent && isset( $page_ids[ $parent ] ) ) {
				$post['post_parent'] = $page_ids[ $parent ];
			}
		}
		$id = wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		if ( 'page' === $type && ! empty( $item['path'] ) ) {
			$page_ids[ $item['path'] ] = $id;
		}
		foreach ( (array) ( $item['meta'] ?? array() ) as $key => $value ) {
			if ( is_string( $value ) ) {
				$value = str_replace( '{FILES}', $files_base, $value );
			}
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
		$counts[ $type ] = ( $counts[ $type ] ?? 0 ) + 1;
	}

	// The news page and the front page.
	if ( isset( $page_ids['news'] ) ) {
		update_option( 'page_for_posts', $page_ids['news'] );
	}
	if ( isset( $page_ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids['home'] );
	}
	update_option( 'permalink_structure', '/news/%postname%/' );
	flush_rewrite_rules( false );
	return $counts;
}
