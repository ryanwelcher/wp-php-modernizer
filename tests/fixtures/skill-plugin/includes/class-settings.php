<?php

class Skill_Fixture_Settings {
	const STATUS_PENDING = 'pending';
	const STATUS_DONE    = 'done';

	private $option_name;
	private $per_page;

	public function __construct( $option_name, $per_page ) {
		$this->option_name = $option_name;
		$this->per_page    = $per_page;
	}

	function save() {
		update_option( 'skill_fixture_status', self::STATUS_PENDING );
	}

	public function label( $status ) {
		switch ( $status ) {
			case self::STATUS_PENDING:
				return __( 'Pending', 'skill-fixture' );
			case self::STATUS_DONE:
				return __( 'Done', 'skill-fixture' );
			default:
				return __( 'Unknown', 'skill-fixture' );
		}
	}

	public function find( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'skill_fixture';
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM ${table} WHERE id = %d", $id ) );
	}

	public function summary( $parts ) {
		return implode( $parts, ', ' );
	}
}
