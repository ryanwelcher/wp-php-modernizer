<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\AnalysisResult;
use WpPhpModernizer\Analyzer;
use WpPhpModernizer\Suggestion;

final class AnalyzerTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/fixtures/sample-plugin';

    private static AnalysisResult $result;

    /** @var array<string, string> */
    private static array $hashesBefore;

    public static function setUpBeforeClass(): void
    {
        self::$hashesBefore = self::hashFixture();
        self::$result = (new Analyzer())->analyze(self::FIXTURE);
    }

    public function test_finds_81_suggestions(): void
    {
        foreach ([
            ['includes/class-settings.php', 'ClassPropertyAssignToConstructorPromotionRector'],
            ['includes/class-settings.php', 'ChangeSwitchToMatchRector'],
            ['sample-plugin.php', 'StrContainsRector'],
        ] as [$file, $rule]) {
            $found = $this->find($file, $rule);
            self::assertNotSame([], $found, "$rule in $file");
            self::assertSame('8.1', $found[0]->version);
            self::assertGreaterThan(0, $found[0]->line);
        }
    }

    public function test_finds_83_suggestion(): void
    {
        $found = $this->find('includes/class-constants.php', 'AddTypeToConstRector');

        self::assertNotSame([], $found);
        self::assertSame('8.3', $found[0]->version);
    }

    public function test_multi_rule_file_gets_distinct_lines(): void
    {
        $promotion = $this->find('includes/class-settings.php', 'ClassPropertyAssignToConstructorPromotionRector');
        $match = $this->find('includes/class-settings.php', 'ChangeSwitchToMatchRector');

        self::assertNotSame($promotion[0]->line, $match[0]->line);
        self::assertSame(13, $match[0]->line);
    }

    public function test_rule_that_depends_on_another_rule_is_still_reported(): void
    {
        $found = $this->find('includes/class-settings.php', 'ReadOnlyPropertyRector');

        self::assertNotSame([], $found);
        self::assertSame('8.1', $found[0]->version);
        self::assertSame(4, $found[0]->line);
    }

    public function test_skips_vendor_and_node_modules(): void
    {
        foreach (self::$result->suggestions as $suggestion) {
            self::assertStringStartsNotWith('vendor/', $suggestion->file);
            self::assertStringStartsNotWith('node_modules/', $suggestion->file);
        }
    }

    public function test_does_not_touch_wp_core_override(): void
    {
        foreach (self::$result->suggestions as $suggestion) {
            self::assertNotSame('includes/class-widget.php', $suggestion->file);
        }
    }

    public function test_reports_unparsable_file(): void
    {
        self::assertContains('includes/broken.php', self::$result->unanalyzed);
        self::assertNotSame([], self::$result->suggestions);
    }

    public function test_does_not_modify_files(): void
    {
        self::assertSame(self::$hashesBefore, self::hashFixture());
    }

    /** @return list<Suggestion> */
    private function find(string $file, string $ruleShortName): array
    {
        return array_values(array_filter(
            self::$result->suggestions,
            static fn (Suggestion $s): bool => $s->file === $file && str_ends_with($s->rule, '\\' . $ruleShortName),
        ));
    }

    /** @return array<string, string> */
    private static function hashFixture(): array
    {
        $hashes = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::FIXTURE, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $hashes[$file->getPathname()] = sha1_file($file->getPathname());
        }
        ksort($hashes);

        return $hashes;
    }
}
