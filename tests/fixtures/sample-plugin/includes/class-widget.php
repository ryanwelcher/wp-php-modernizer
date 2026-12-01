<?php

class Sample_Widget extends WP_Widget {
	public function widget( $args, $instance ) {
		echo $args['before_widget'];
		echo esc_html( $instance['title'] );
		echo $args['after_widget'];
	}
}
