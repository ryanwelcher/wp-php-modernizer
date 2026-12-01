<?php

final class Sample_Hooks {
	public function register(): void {
		add_action( 'init', array( $this, 'boot' ) );
		add_filter(
			'the_title',
			array( $this, 'title' )
		);
		$clean = array_map( 'trim', array( ' a ' ) );
	}

	public function boot(): void {}

	public function title( string $title ): string {
		return $title;
	}
}
