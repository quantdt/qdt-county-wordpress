<?php
/**
 * The block editor: a panel with the fields of each content type, and the
 * editor versions of the QDT blocks. assets/editor.js uses the WordPress
 * packages that the editor already loads, so the plugin needs no build step.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'enqueue_block_editor_assets',
	function () {
		wp_enqueue_script(
			'qdt-editor',
			QDT_CORE_URL . 'assets/editor.js',
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-blocks', 'wp-server-side-render' ),
			QDT_CORE_VERSION,
			true
		);
		$departments = array();
		foreach ( qdt_posts( 'qdt_department', array( 'orderby' => 'title', 'order' => 'ASC' ) ) as $d ) {
			$departments[] = array( 'value' => $d->post_name, 'label' => $d->post_title );
		}
		$schema = array();
		foreach ( qdt_schema() as $type => $def ) {
			$schema[ $type ] = array(
				'title'  => ( isset( $def['singular'] ) ? $def['singular'] : 'News item' ) . ' details',
				'fields' => $def['fields'],
			);
		}
		wp_add_inline_script(
			'qdt-editor',
			'window.qdtEditor = ' . wp_json_encode(
				array(
					'schema'      => $schema,
					'departments' => $departments,
					'blocks'      => qdt_block_list(),
				)
			) . ';',
			'before'
		);
	}
);
