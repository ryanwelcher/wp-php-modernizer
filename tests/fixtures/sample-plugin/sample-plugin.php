<?php
/**
 * Plugin Name: Sample Plugin
 * Requires PHP: 7.4
 */

function sample_plugin_has_needle( $haystack ) {
	return strpos( $haystack, 'needle' ) !== false;
}
