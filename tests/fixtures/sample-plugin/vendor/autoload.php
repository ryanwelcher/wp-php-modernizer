<?php

// Simulates a Composer autoloader that runs WordPress code at load time.
add_action( 'init', 'sample_vendor_boot' );
