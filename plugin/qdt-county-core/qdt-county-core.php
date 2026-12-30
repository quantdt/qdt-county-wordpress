<?php
/**
 * Plugin Name: QDT County Core
 * Description: Content types, fields, FOIA dates, the search guard, security settings and the blocks of the QDT County demonstration site.
 * Version: 0.1.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Author: Quantitative Data Technologies
 * License: Apache-2.0
 * Text Domain: qdt-county
 *
 * QDT County is a fictional county. All the people, meetings, documents and numbers are invented.
 */

defined( 'ABSPATH' ) || exit;

define( 'QDT_CORE_DIR', __DIR__ );
define( 'QDT_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'QDT_CORE_VERSION', '0.1.0' );

require_once QDT_CORE_DIR . '/includes/schema.php';
require_once QDT_CORE_DIR . '/includes/content-types.php';
require_once QDT_CORE_DIR . '/includes/foia.php';
require_once QDT_CORE_DIR . '/includes/queries.php';
require_once QDT_CORE_DIR . '/includes/search-guard.php';
require_once QDT_CORE_DIR . '/includes/security.php';
require_once QDT_CORE_DIR . '/includes/blocks.php';
require_once QDT_CORE_DIR . '/includes/editor.php';
require_once QDT_CORE_DIR . '/includes/static-mode.php';
require_once QDT_CORE_DIR . '/includes/import.php';

/** Is this a static export build (the crawler makes the public demo from it)? */
function qdt_is_static() {
	return defined( 'QDT_STATIC_EXPORT' ) && QDT_STATIC_EXPORT;
}

/** A county setting from the imported data/site.json. */
function qdt_site( $key, $default = '' ) {
	$site = get_option( 'qdt_site', array() );
	return isset( $site[ $key ] ) ? $site[ $key ] : $default;
}
