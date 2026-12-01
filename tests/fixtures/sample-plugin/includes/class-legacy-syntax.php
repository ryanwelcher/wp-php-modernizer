<?php

// Pre-8.0 modernizations (short arrays, arrow functions, ??) are out of scope.
function sample_legacy_syntax( $items, $args ) {
	$defaults = array( 'limit' => 10 );
	$doubled  = array_map( function ( $x ) { return $x * 2; }, $items );
	$limit    = isset( $args['limit'] ) ? $args['limit'] : $defaults['limit'];

	return array( $doubled, $limit );
}
