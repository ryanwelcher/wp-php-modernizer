<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Rector\Config\RectorConfig;

/**
 * Shared Rector setup: target plugin from the environment, its bundled
 * dependencies (at any depth), build output and tests skipped, and WordPress
 * stubs autoloaded so Rector knows core classes.
 *
 * Only Rector's 8.0+ per-version sets are applied. The "up to" level sets would
 * also pull in older rules (short arrays, arrow functions), which are style
 * noise rather than modern features. The per-version set files are loaded
 * directly because passing them to withSets() prints a deprecation notice that
 * corrupts the JSON report.
 *
 * @param list<string> $versions Rector set names, such as ['php80', 'php81'].
 */
function wp_php_modernizer_config(array $versions, string $phpVersion): Closure
{
    return static function (RectorConfig $config) use ($versions, $phpVersion): void {
        $target = getenv('WP_PHP_MODERNIZER_TARGET');
        if ($target === false || $target === '') {
            throw new RuntimeException('WP_PHP_MODERNIZER_TARGET is not set.');
        }

        $rector = InstalledVersions::getInstallPath('rector/rector');
        foreach ($versions as $version) {
            (require "{$rector}/config/set/{$version}.php")($config);
        }

        $config->phpVersion(constant(\Rector\ValueObject\PhpVersion::class . '::' . $phpVersion));
        $config->paths([$target]);
        $config->skip([
            $target . '/build',
            $target . '/tests',
            $target . '/vendor',
            $target . '/node_modules',
            $target . '/*/vendor/*',
            $target . '/*/node_modules/*',
        ]);
        $config->autoloadPaths([InstalledVersions::getInstallPath('php-stubs/wordpress-stubs') . '/wordpress-stubs.php']);
    };
}
