<?php

// WPCS-conflicting modernizations: short ternary (5.3), new without parentheses (8.4).
function sample_wpcs_title( $title ) {
	$title = $title ? $title : 'Untitled';

	return ( new ArrayObject( array( $title ) ) )->count();
}
