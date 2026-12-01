<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Rector\Config\RectorConfig;
use Rector\Configuration\RectorConfigBuilder;

/**
 * Shared Rector setup: target plugin from the environment, its bundled
 * dependencies (at any depth) skipped, and WordPress stubs autoloaded so Rector knows core classes.
 */
function wp_php_modernizer_config(): RectorConfigBuilder
{
    $target = getenv('WP_PHP_MODERNIZER_TARGET');
    if ($target === false || $target === '') {
        throw new RuntimeException('WP_PHP_MODERNIZER_TARGET is not set.');
    }

    $stubs = InstalledVersions::getInstallPath('php-stubs/wordpress-stubs') . '/wordpress-stubs.php';

    return RectorConfig::configure()
        ->withPaths([$target])
        ->withSkip([
            $target . '/vendor',
            $target . '/node_modules',
            $target . '/*/vendor/*',
            $target . '/*/node_modules/*',
        ])
        ->withAutoloadPaths([$stubs]);
}
