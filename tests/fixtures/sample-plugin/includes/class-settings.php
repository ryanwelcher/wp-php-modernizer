<?php

class Sample_Settings {
	private $option_name;
	private $defaults;

	public function __construct( string $option_name, array $defaults ) {
		$this->option_name = $option_name;
		$this->defaults    = $defaults;
	}

	public function label( string $key ): string {
		switch ( $key ) {
			case 'title':
				return 'Title';
			case 'color':
				return 'Color';
			default:
				return 'Unknown';
		}
	}
}
