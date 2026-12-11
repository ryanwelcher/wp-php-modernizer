<?php

function skill_fixture_vendor_walk( $items ) {
	while ( list( $key, $value ) = each( $items ) ) {
		echo $key;
	}
	return create_function( '$a', 'return $a;' );
}
