<?php

declare(strict_types=1);

require_once __DIR__ . '/shared.php';

// The Analyzer passes the set names (from RuleVersions) so the list lives in one place.
$sets = array_filter(explode(',', (string) getenv('WP_PHP_MODERNIZER_SETS')));

return wp_php_modernizer_config(array_values($sets), 'PHP_86');
