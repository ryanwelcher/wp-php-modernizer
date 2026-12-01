<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\DiffParser;

final class DiffParserTest extends TestCase
{
    public function test_single_hunk_reports_first_changed_line(): void
    {
        $diff = implode("\n", [
            '@@ -40,7 +40,5 @@',
            '     context one',
            '     context two',
            '-    $old = 1;',
            '+    $new = 1;',
            '     context three',
        ]);

        self::assertSame([42], DiffParser::changedLines($diff));
    }

    public function test_multiple_hunks(): void
    {
        $diff = implode("\n", [
            '@@ -10,3 +10,3 @@',
            '-    first();',
            '+    second();',
            '     context',
            '@@ -88,6 +88,4 @@',
            '     context',
            '-    switch ($a) {',
            '+    match ($a) {',
        ]);

        self::assertSame([10, 89], DiffParser::changedLines($diff));
    }

    public function test_separate_changes_in_one_hunk_each_get_a_line(): void
    {
        $diff = implode("\n", [
            '@@ -1,9 +1,9 @@',
            ' <?php',
            ' function f( $a, $b ) {',
            '-    $x = strpos( $a, "n" ) !== false;',
            '+    $x = str_contains( $a, "n" );',
            '     one();',
            '     two();',
            '     three();',
            '     four();',
            '-    $y = strpos( $b, "n" ) !== false;',
            '+    $y = str_contains( $b, "n" );',
            ' }',
        ]);

        self::assertSame([3, 8], DiffParser::changedLines($diff));
    }

    public function test_ignores_file_headers(): void
    {
        $diff = implode("\n", [
            '--- Original',
            '+++ New',
            '@@ -5,2 +5,2 @@',
            '     context',
            '-    old();',
            '+    new();',
        ]);

        self::assertSame([6], DiffParser::changedLines($diff));
    }

    public function test_empty_diff_returns_empty_array(): void
    {
        self::assertSame([], DiffParser::changedLines(''));
    }
}
