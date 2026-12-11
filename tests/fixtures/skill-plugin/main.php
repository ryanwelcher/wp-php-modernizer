<?php
/**
 * Plugin Name: Skill Fixture
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

require dirname( __FILE__ ) . '/includes/class-api.php';
require dirname( __FILE__ ) . '/includes/class-settings.php';
require dirname( __FILE__ ) . '/includes/class-legacy-widget.php';
require dirname( __FILE__ ) . '/includes/class-queue.php';

define( 'SKILL_FIXTURE_DIR', plugin_dir_path( __FILE__ ) );

function skill_fixture_init() {
	register_post_type( 'skill_fixture' );
}
add_action( 'init', 'skill_fixture_init' );

$settings = new Skill_Fixture_Settings( 'skill_fixture', 10 );
add_action( 'admin_init', array( $settings, 'save' ) );

add_filter(
	'the_title',
	function ( $title ) {
		return strtoupper( $title );
	}
);

function skill_fixture_current_tab() {
	$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';
	return $tab;
}

function skill_fixture_is_draft_title( $title ) {
	if ( strpos( $title, 'Draft' ) !== false ) {
		return true;
	}
	return false;
}
