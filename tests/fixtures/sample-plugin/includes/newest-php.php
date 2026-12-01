<?php

// Patterns that newer PHP (8.4, 8.5, 8.6) has a better way to write.
function sample_find_featured( array $posts ) {
	$found = null;
	foreach ( $posts as $post ) {
		if ( $post['featured'] ) {
			$found = $post;
			break;
		}
	}

	return $found;
}

function sample_first_post( array $posts ) {
	return $posts[ array_key_first( $posts ) ];
}

function sample_percent( int $value ) {
	return max( 0, min( 100, $value ) );
}
