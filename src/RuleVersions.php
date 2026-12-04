<?php

declare(strict_types=1);

namespace WpPhpModernizer;

use Composer\InstalledVersions;

/**
 * Maps a Rector rule to the PHP version that introduced the feature it suggests,
 * read from Rector's per-version set files (config/set/php54.php and so on).
 */
final class RuleVersions
{
    /** Every PHP version Rector has a rule set for, up to the latest release (8.6, November 2026). */
    public const VERSIONS = ['5.2', '5.3', '5.4', '5.5', '5.6', '7.0', '7.1', '7.2', '7.3', '7.4', '8.0', '8.1', '8.2', '8.3', '8.4', '8.5', '8.6'];

    /** The PHP version wordpress.org/about/requirements recommends. Suggestions above it get a notice. */
    public const RECOMMENDED = '8.3';

    public static function isAboveRecommended(string $version): bool
    {
        return version_compare($version, self::RECOMMENDED, '>');
    }

    /** @var array<string, string>|null */
    private static ?array $map = null;

    /**
     * Rector set names for every supported version, such as 'php54'.
     *
     * @return list<string>
     */
    public static function setNames(): array
    {
        return array_map(static fn (string $version): string => 'php' . str_replace('.', '', $version), self::VERSIONS);
    }

    /**
     * Every rule the tool loads, mapped to the PHP version that introduced its feature.
     *
     * @return array<string, string>
     */
    public static function rules(): array
    {
        return self::map();
    }

    public static function versionOf(string $ruleClass): ?string
    {
        return self::map()[$ruleClass] ?? null;
    }

    /** @return array<string, string> */
    private static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $setDir = InstalledVersions::getInstallPath('rector/rector') . '/config/set';
        self::$map = [];

        foreach (self::VERSIONS as $i => $version) {
            $contents = (string) file_get_contents($setDir . '/' . self::setNames()[$i] . '.php');
            preg_match_all('/^use (Rector\\\\[\w\\\\]+Rector);$/m', $contents, $matches);

            foreach ($matches[1] as $rule) {
                self::$map[$rule] ??= $version;
            }
        }

        return self::$map;
    }
}
