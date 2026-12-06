<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use WpPhpModernizer\RuleDescriptions;
use WpPhpModernizer\RuleVersions;

/**
 * Checks that every PHP manual link in the report loads. Needs the internet, so the
 * default run skips it: vendor/bin/phpunit --group network
 */
#[Group('network')]
final class ManualLinksTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function manualPages(): iterable
    {
        $pages = [];
        foreach (array_keys(RuleVersions::rules()) as $rule) {
            $url = RuleDescriptions::manualUrl($rule);
            if ($url !== null) {
                $page = strtok($url, '#');
                $pages[$page] = $page;
            }
        }

        foreach ($pages as $page) {
            yield $page => [$page];
        }
    }

    #[DataProvider('manualPages')]
    public function test_manual_page_loads(string $url): void
    {
        $context = stream_context_create(['http' => [
            'method' => 'HEAD',
            'follow_location' => 1,
            'user_agent' => 'wp-php-modernizer-tests',
            'timeout' => 20,
        ]]);

        $headers = @get_headers($url, false, $context) ?: [];
        $statuses = array_values(array_filter($headers, static fn (string $h): bool => str_starts_with($h, 'HTTP/')));

        self::assertNotSame([], $statuses, "No response from {$url}");
        self::assertMatchesRegularExpression('#^HTTP/\S+ 200#', end($statuses), $url);
    }
}
