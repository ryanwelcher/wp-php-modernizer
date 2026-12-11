<?php

class Skill_Fixture_API extends WP_REST_Controller {
	protected $namespace = 'skill/v1';

	public function user_id( $id ) {
		$user = get_user_by( 'id', $id );
		return $user ? $user->ID : 0;
	}

	public function delete_post( $id ) {
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID = $id" );
	}
}
