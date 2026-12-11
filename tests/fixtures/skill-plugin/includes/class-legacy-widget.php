<?php

class Legacy_Widget extends WP_Widget {
	var $count = 0;

	function Legacy_Widget() {
		parent::WP_Widget( 'legacy', 'Legacy' );
	}

	public function widget( $args, $instance ) {
		echo $args['before_widget'];
		while ( list( $key, $value ) = each( $instance ) ) {
			echo esc_html( $key . ': ' . $value );
			$this->count++;
		}
		echo $args['after_widget'];
	}
}

add_action( 'widgets_init', create_function( '', 'register_widget( "Legacy_Widget" );' ) );
