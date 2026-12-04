<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Rector\Config\RectorConfig;

/**
 * Shared Rector setup: target plugin from the environment, its bundled
 * dependencies (at any depth), build output and tests skipped, any rules named
 * in WP_PHP_MODERNIZER_SKIP_RULES skipped, and WordPress stubs autoloaded so
 * Rector knows core classes.
 *
 * Rector's per-version set files are loaded directly (rather than through
 * withSets() or withPhpSets()) so each rule maps to one PHP version, and
 * because withSets() prints a deprecation notice that corrupts the JSON report.
 *
 * @param list<string> $versions Rector set names, such as ['php54', 'php80'].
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
            ...array_filter(explode(',', (string) getenv('WP_PHP_MODERNIZER_SKIP_RULES'))),
        ]);
        $config->autoloadPaths([InstalledVersions::getInstallPath('php-stubs/wordpress-stubs') . '/wordpress-stubs.php']);
    };
}
