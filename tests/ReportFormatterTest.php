<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\ReportFormatter;
use WpPhpModernizer\Suggestion;

final class ReportFormatterTest extends TestCase
{
    private const PROMOTION = 'Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector';
    private const MATCH = 'Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector';
    private const CONST_TYPE = 'Rector\Php83\Rector\ClassConst\AddTypeToConstRector';
    private const CONTAINS = 'Rector\Php80\Rector\NotIdentical\StrContainsRector';

    private const SHORT_ARRAY = 'Rector\Php54\Rector\Array_\LongArrayToShortArrayRector';

    public function test_groups_by_file_sorted_by_line(): void
    {
        $output = ReportFormatter::format([
            new Suggestion('includes/class-settings.php', 88, self::MATCH, '8.0'),
            new Suggestion('admin/page.php', 7, self::CONTAINS, '8.0'),
            new Suggestion('includes/class-settings.php', 42, self::PROMOTION, '8.0'),
            new Suggestion('includes/class-settings.php', 15, self::CONST_TYPE, '8.3'),
        ]);

        $expected = <<<TXT
        admin/page.php
          [8.0] Line 7  Use str_contains()

        includes/class-settings.php
          [8.3] Line 15  Add types to class constants
          [8.0] Line 42  Use constructor property promotion
          [8.0] Line 88  Replace switch with match

        Summary: 4 suggestions (3 need PHP 8.0, 1 needs PHP 8.3)
        TXT;

        self::assertSame($expected, rtrim($output));
    }

    public function test_repeated_rule_in_a_file_is_one_line(): void
    {
        $suggestions = [new Suggestion('a.php', 3, self::CONTAINS, '8.0')];
        foreach ([47, 12, 31, 14, 22, 60, 71] as $line) {
            $suggestions[] = new Suggestion('a.php', $line, self::SHORT_ARRAY, '5.4');
        }

        $expected = <<<TXT
        a.php
          [8.0] Line 3  Use str_contains()
          [5.4] Lines 12, 14, 22, 31, 47 (+2 more)  Use short array syntax []

        Summary: 8 suggestions (7 need PHP 5.4, 1 needs PHP 8.0)
        TXT;

        self::assertSame($expected, rtrim(ReportFormatter::format($suggestions)));
    }

    public function test_summary_counts(): void
    {
        $suggestions = [];
        for ($i = 1; $i <= 11; $i++) {
            $suggestions[] = new Suggestion('a.php', $i, self::CONTAINS, '8.0');
        }
        for ($i = 1; $i <= 3; $i++) {
            $suggestions[] = new Suggestion('b.php', $i, self::CONST_TYPE, '8.3');
        }
        $suggestions[] = new Suggestion('c.php', 1, self::SHORT_ARRAY, '5.4');

        $lines = explode("\n", rtrim(ReportFormatter::format($suggestions)));

        self::assertSame('Summary: 15 suggestions (1 needs PHP 5.4, 11 need PHP 8.0, 3 need PHP 8.3)', end($lines));
    }

    public function test_one_suggestion_is_singular(): void
    {
        $lines = explode("\n", rtrim(ReportFormatter::format([new Suggestion('a.php', 1, self::CONTAINS, '8.0')])));

        self::assertSame('Summary: 1 suggestion (1 needs PHP 8.0)', end($lines));
    }

    public function test_empty(): void
    {
        self::assertSame('No suggestions found.', rtrim(ReportFormatter::format([])));
    }

    public function test_unanalyzed_files_listed(): void
    {
        $output = ReportFormatter::format(
            [new Suggestion('a.php', 3, self::CONTAINS, '8.1')],
            ['broken.php'],
        );

        self::assertStringContainsString('Could not analyze: broken.php', $output);
        self::assertGreaterThan(strpos($output, 'Summary:'), strpos($output, 'Could not analyze: broken.php'));
    }
}
