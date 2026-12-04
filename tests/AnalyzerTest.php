<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\AnalysisResult;
use WpPhpModernizer\Analyzer;
use WpPhpModernizer\RectorRunner;
use WpPhpModernizer\Suggestion;
use WpPhpModernizer\WpcsConflicts;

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

    public function test_labels_each_suggestion_with_the_version_that_introduced_it(): void
    {
        foreach ([
            ['includes/class-settings.php', 'ClassPropertyAssignToConstructorPromotionRector', '8.0'],
            ['includes/class-settings.php', 'ChangeSwitchToMatchRector', '8.0'],
            ['includes/class-settings.php', 'ReadOnlyPropertyRector', '8.1'],
            ['sample-plugin.php', 'StrContainsRector', '8.0'],
            ['includes/class-legacy-syntax.php', 'TernaryToNullCoalescingRector', '7.0'],
            ['includes/class-legacy-syntax.php', 'ClosureToArrowFunctionRector', '7.4'],
            ['includes/newest-php.php', 'ForeachToArrayFindRector', '8.4'],
            ['includes/newest-php.php', 'ArrayFirstLastRector', '8.5'],
            ['includes/newest-php.php', 'MinMaxToClampRector', '8.6'],
        ] as [$file, $rule, $version]) {
            $found = $this->find($file, $rule);
            self::assertNotSame([], $found, "$rule in $file");
            self::assertSame($version, $found[0]->version, $rule);
            self::assertGreaterThan(0, $found[0]->line);
        }
    }

    public function test_wpcs_conflicts_are_not_suggested_by_default(): void
    {
        $rules = array_map(static fn (Suggestion $s): string => $s->rule, self::$result->suggestions);

        foreach (WpcsConflicts::RULES as $rule) {
            self::assertNotContains($rule, $rules);
        }
    }

    public function test_ignore_wpcs_brings_conflicts_back(): void
    {
        $result = (new Analyzer(new RectorRunner(ignoreWpcs: true)))->analyze(self::FIXTURE);
        $lines = static fn (string $file, string $rule): array => array_values(array_map(
            static fn (Suggestion $s): int => $s->line,
            array_filter($result->suggestions, static fn (Suggestion $s): bool => $s->file === $file && str_ends_with($s->rule, '\\' . $rule)),
        ));

        self::assertSame([5, 9], $lines('includes/class-legacy-syntax.php', 'LongArrayToShortArrayRector'));
        self::assertSame([5], $lines('includes/class-wpcs.php', 'TernaryToElvisRector'));
        self::assertSame([7], $lines('includes/class-wpcs.php', 'NewMethodCallWithoutParenthesesRector'));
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

    public function test_each_suggestion_has_its_rule_diff(): void
    {
        $match = self::$result->diffs['includes/class-settings.php']['Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector'];
        self::assertStringContainsString('match', $match);
        self::assertStringNotContainsString('readonly', $match);

        self::assertStringContainsString('str_contains', self::$result->diffs['sample-plugin.php']['Rector\Php80\Rector\NotIdentical\StrContainsRector']);
    }

    public function test_dependent_rule_gets_the_combined_diff(): void
    {
        self::assertStringContainsString('readonly', self::$result->diffs['includes/class-settings.php']['Rector\Php81\Rector\Property\ReadOnlyPropertyRector']);
    }

    public function test_skips_vendor_and_node_modules(): void
    {
        foreach (self::$result->suggestions as $suggestion) {
            self::assertStringStartsNotWith('vendor/', $suggestion->file);
            self::assertStringStartsNotWith('node_modules/', $suggestion->file);
            self::assertStringNotContainsString('/vendor/', $suggestion->file);
        }
    }

    public function test_rector_runs_once_per_rule_not_once_per_file_and_rule(): void
    {
        $dir = sys_get_temp_dir() . '/wppm-runs-' . bin2hex(random_bytes(4));
        mkdir($dir);
        foreach (['One', 'Two', 'Three'] as $name) {
            $code = str_replace('class Sample_Settings', "class Sample_Settings_{$name}", (string) file_get_contents(self::FIXTURE . '/includes/class-settings.php'));
            file_put_contents("{$dir}/settings-{$name}.php", $code);
        }

        $runner = new class () extends RectorRunner {
            public int $runs = 0;

            public function run(string $config, string $pluginPath, ?string $only = null, array $files = []): array
            {
                $this->runs++;

                return parent::run($config, $pluginPath, $only, $files);
            }
        };

        $result = (new Analyzer($runner))->analyze($dir);
        exec('rm -rf ' . escapeshellarg($dir));

        // One full run plus one --only run per rule, regardless of file count.
        $rules = array_unique(array_map(static fn (Suggestion $s): string => $s->rule, $result->suggestions));
        self::assertSame(1 + count($rules), $runner->runs);
        self::assertCount(3, array_filter($result->suggestions, static fn (Suggestion $s): bool => str_ends_with($s->rule, '\\ChangeSwitchToMatchRector')));
    }

    public function test_hook_callbacks_are_not_turned_into_first_class_callables(): void
    {
        $lines = array_map(
            static fn (Suggestion $s): int => $s->line,
            array_filter($this->suggestionsFor('includes/class-hooks.php'), static fn (Suggestion $s): bool => str_contains($s->rule, 'FirstClassCallable')),
        );

        // Line 5 and 8 register hooks (remove_action() needs the original callback); line 10 is array_map().
        self::assertSame([10], array_values($lines));
    }

    public function test_skips_build_and_tests_folders(): void
    {
        foreach (self::$result->suggestions as $suggestion) {
            self::assertStringStartsNotWith('build/', $suggestion->file);
            self::assertStringStartsNotWith('tests/', $suggestion->file);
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
    private function suggestionsFor(string $file): array
    {
        return array_values(array_filter(self::$result->suggestions, static fn (Suggestion $s): bool => $s->file === $file));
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
