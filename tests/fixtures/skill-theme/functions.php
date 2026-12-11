<?php

set_exception_handler(
	function ( Exception $e ) {
		error_log( $e->getMessage() );
	}
);

function skill_theme_is_shop( $slug ) {
	if ( strpos( $slug, 'shop' ) !== false ) {
		return true;
	}
	return false;
}

function skill_theme_name( $raw ) {
	$name = utf8_encode( $raw );
	return $name;
}

function skill_theme_first( $items ) {
	$first = $items{0};
	return $first;
}

function skill_theme_pick( $items, $key ) {
	return $items{$key};
}
