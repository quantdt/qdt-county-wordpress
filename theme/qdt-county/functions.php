<?php
/**
 * QDT County theme: Design A, "Landscape and tasks".
 * The QDT County Core plugin gives the content types and the qdt/* blocks.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'style.css' );
		remove_theme_support( 'core-block-patterns' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$v = wp_get_theme()->get( 'Version' );
		wp_enqueue_style( 'qdt-county', get_stylesheet_uri(), array(), $v );
		wp_enqueue_script( 'qdt-search-guard', plugins_url( 'qdt-county-core/assets/search-guard.js' ), array(), $v, array( 'in_footer' => true ) );
		wp_enqueue_script( 'qdt-county', get_theme_file_uri( 'assets/js/site.js' ), array( 'qdt-search-guard' ), $v, array( 'in_footer' => true ) );
	}
);

/* The skip link is in the header part. The core skip link needs an inline script, which the Content Security Policy does not allow. */
remove_action( 'wp_footer', 'the_block_template_skip_link' );
add_action(
	'init',
	function () {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
	}
);

/* Site icons and the image for links in social media. */
add_action(
	'wp_head',
	function () {
		$b = get_theme_file_uri( 'assets/brand/' );
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $b . 'icon.svg' ) );
		printf( '<link rel="icon" href="%s" sizes="48x48">' . "\n", esc_url( $b . 'favicon.ico' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $b . 'apple-touch-icon.png' ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $b . 'social-card.png' ) );
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( 'QDT County, Virginia: a demonstration site for a fictional county.' ) );
	},
	2
);
