<?php

declare(strict_types=1);

use Rector\ValueObject\PhpVersion;

require_once __DIR__ . '/shared.php';

return wp_php_modernizer_config()
    ->withPhpSets(php81: true)
    ->withPhpVersion(PhpVersion::PHP_81);
