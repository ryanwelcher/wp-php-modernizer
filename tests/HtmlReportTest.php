<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use WpPhpModernizer\AnalysisResult;
use WpPhpModernizer\HtmlReport;
use WpPhpModernizer\RuleDescriptions;
use WpPhpModernizer\Suggestion;

final class HtmlReportTest extends TestCase
{
    private const CONTAINS = 'Rector\Php80\Rector\NotIdentical\StrContainsRector';
    private const SHORT_ARRAY = 'Rector\Php54\Rector\Array_\LongArrayToShortArrayRector';
    private const FIND = 'Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector';

    private const DIFF = "--- Original\n+++ New\n@@ -1,3 +1,3 @@\n same();\n-old();\n+new();\n";

    public function test_suggestion_shows_explanation_and_manual_link_once(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0'), new Suggestion('a.php', 5, self::CONTAINS, '8.0')]);

        $why = (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', htmlspecialchars((string) RuleDescriptions::why(self::CONTAINS), ENT_QUOTES));
        $url = htmlspecialchars((string) RuleDescriptions::manualUrl(self::CONTAINS), ENT_QUOTES);
        self::assertSame(1, substr_count($html, '<p class="why">'));
        self::assertStringContainsString("<p class=\"why\">{$why} <a href=\"{$url}\">PHP manual</a></p>", $html);
    }

    public function test_code_in_explanations_is_escaped_and_marked(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0')]);

        self::assertStringContainsString('<code>strpos() !== false</code>', $html);
        self::assertStringNotContainsString('`', $html);
    }

    public function test_rule_without_entry_has_no_explanation(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, 'Rector\Foo\BarRector', '8.0')]);

        self::assertStringNotContainsString('class="why"', $html);
        self::assertStringNotContainsString('PHP manual', $html);
    }

    public function test_header(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0')], name: 'Sample Plugin');

        self::assertStringStartsWith('<!DOCTYPE html>', $html);
        self::assertMatchesRegularExpression('#<title>[^<]*Sample Plugin[^<]*</title>#', $html);
        self::assertStringContainsString('2026-12-01', $html);
        self::assertStringContainsString('PHP 8.3', $html);
    }

    public function test_escapes_plugin_text(): void
    {
        $html = HtmlReport::render(
            new AnalysisResult(
                [new Suggestion('inc/<script>x.php', 2, self::CONTAINS, '8.0')],
                [],
                ['inc/<script>x.php' => [self::CONTAINS => "@@ -1,1 +1,1 @@\n-echo 1;\n+echo \"<b>\";\n"]],
            ),
            'A & B',
            new DateTimeImmutable('2026-12-01'),
        );

        self::assertStringContainsString('A &amp; B', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('&lt;b&gt;', $html);
        self::assertStringNotContainsString('<script>x', $html);
        self::assertStringNotContainsString('"<b>"', $html);
    }

    public function test_diff_lines_are_marked(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0')]);

        self::assertStringContainsString('<span class="del">-old();</span>', $html);
        self::assertStringContainsString('<span class="add">+new();</span>', $html);
        self::assertStringContainsString('<span class="ctx"> same();</span>', $html);
        self::assertStringNotContainsString('+++ New', $html);
    }

    public function test_diff_lines_have_no_blank_line_between_them(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0')]);

        // Each line is a block span, so a newline between spans would render as an empty line.
        self::assertStringContainsString('<span class="del">-old();</span><span class="add">+new();</span>', $html);
    }

    public function test_changed_lines_starting_with_dashes_or_pluses_are_kept(): void
    {
        $html = HtmlReport::render(
            new AnalysisResult(
                [new Suggestion('a.php', 2, self::SHORT_ARRAY, '5.4')],
                [],
                ['a.php' => [self::SHORT_ARRAY => "--- Original\n+++ New\n@@ -1,2 +1,2 @@\n---\$i; \$a = array( 1 );\n+--\$i; \$a = [ 1 ];\n++++\$j;\n"]],
            ),
            'P',
            new DateTimeImmutable('2026-12-01'),
        );

        self::assertStringContainsString('<span class="del">---$i; $a = array( 1 );</span>', $html);
        self::assertStringContainsString('<span class="add">+--$i; $a = [ 1 ];</span>', $html);
        self::assertStringContainsString('<span class="add">++++$j;</span>', $html);
        self::assertStringNotContainsString('+++ New', $html);
    }

    public function test_summary_counts_per_version(): void
    {
        $html = $this->render([
            new Suggestion('a.php', 2, self::CONTAINS, '8.0'),
            new Suggestion('a.php', 5, self::CONTAINS, '8.0'),
            new Suggestion('a.php', 1, self::SHORT_ARRAY, '5.4'),
        ]);

        self::assertMatchesRegularExpression('#data-summary="5\.4"[^>]*>.*?1.*?data-summary="8\.0"[^>]*>.*?2#s', $html);
    }

    public function test_above_recommended_is_marked(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::FIND, '8.4')]);

        self::assertStringContainsString('above recommended', $html);
        self::assertStringContainsString('1 suggestion is marked (above recommended). It needs a newer PHP than 8.3, the version WordPress recommends, so only use it if your plugin requires that version.', $html);
    }

    public function test_version_filter_has_a_checkbox_per_version(): void
    {
        $html = $this->render([
            new Suggestion('a.php', 2, self::CONTAINS, '8.0'),
            new Suggestion('a.php', 1, self::SHORT_ARRAY, '5.4'),
        ]);

        self::assertSame(1, preg_match_all('#<input type="checkbox"[^>]*data-version="5\.4"#', $html));
        self::assertSame(1, preg_match_all('#<input type="checkbox"[^>]*data-version="8\.0"#', $html));
    }

    public function test_unanalyzed_files_listed(): void
    {
        $html = HtmlReport::render(new AnalysisResult([], ['includes/broken.php']), 'P', new DateTimeImmutable('2026-12-01'));

        self::assertMatchesRegularExpression('#Could not analyze.*includes/broken\.php#s', $html);
    }

    public function test_empty_report(): void
    {
        self::assertStringContainsString('No suggestions found.', $this->render([]));
    }

    public function test_no_external_requests(): void
    {
        $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0')]);

        self::assertStringNotContainsString('<link', $html);
        self::assertStringNotContainsString('src="http', $html);
    }

    /** @param list<Suggestion> $suggestions */
    private function render(array $suggestions, string $name = 'Plugin'): string
    {
        $diffs = [];
        foreach ($suggestions as $s) {
            $diffs[$s->file][$s->rule] = self::DIFF;
        }

        return HtmlReport::render(new AnalysisResult($suggestions, [], $diffs), $name, new DateTimeImmutable('2026-12-01'));
    }
}
