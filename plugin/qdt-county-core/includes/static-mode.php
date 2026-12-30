<?php
/**
 * Settings for the static copy. The build defines QDT_STATIC_EXPORT, starts WordPress
 * and crawls it into static files for GitHub Pages and for the standby site.
 * In this mode the pages have no server links (REST, feeds, oEmbed, XML-RPC) and
 * no inline scripts. The search form goes to the static search page.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		if ( ! qdt_is_static() ) {
			return;
		}
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'wp_resource_hints', 2 );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		add_filter( 'emoji_svg_url', '__return_false' );
	}
);

/** The static copy cannot send headers, so the policy goes in a meta element. */
add_action(
	'wp_head',
	function () {
		if ( qdt_is_static() ) {
			echo "<meta http-equiv=\"Content-Security-Policy\" content=\"default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'wasm-unsafe-eval'; font-src 'self'; connect-src 'self'; base-uri 'self'; form-action 'self'\">\n";
		}
	},
	0
);

/** A fictional county site must not show in search results. */
add_action(
	'wp_head',
	function () {
		echo "<meta name=\"robots\" content=\"noindex, nofollow\">\n";
	},
	1
);
add_filter( 'wp_robots', '__return_empty_array', 99 );
