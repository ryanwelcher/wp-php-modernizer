<?php

declare(strict_types=1);

namespace WpPhpModernizer;

use DateTimeImmutable;

/**
 * Renders the analysis as one self-contained HTML page: inline CSS and JS, no external requests.
 */
final class HtmlReport
{
    public static function render(AnalysisResult $result, string $pluginName, DateTimeImmutable $scannedAt): string
    {
        $name = self::e($pluginName);
        $date = self::e($scannedAt->format('Y-m-d'));
        $recommended = self::e(RuleVersions::RECOMMENDED);

        $body = "<header>\n<h1>{$name}</h1>\n<p class=\"meta\">Scanned {$date}. WordPress recommends PHP {$recommended}.</p>\n</header>\n";

        if ($result->suggestions === []) {
            $body .= "<p class=\"empty\">No suggestions found.</p>\n";
        } else {
            $body .= self::summary($result->suggestions);
            $body .= self::files($result);
        }

        if ($result->unanalyzed !== []) {
            $body .= "<section class=\"unanalyzed\">\n<h2>Could not analyze</h2>\n<ul>\n";
            foreach ($result->unanalyzed as $file) {
                $body .= '<li><code>' . self::e($file) . "</code></li>\n";
            }
            $body .= "</ul>\n</section>\n";
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . $name . ' – Modern PHP report</title>
<style>' . self::CSS . '</style>
</head>
<body>
<main>
' . $body . '</main>
<script>' . self::JS . '</script>
</body>
</html>
';
    }

    /** @param list<Suggestion> $suggestions */
    private static function summary(array $suggestions): string
    {
        $counts = array_count_values(array_map(static fn (Suggestion $s): string => $s->version, $suggestions));
        uksort($counts, 'version_compare');

        $total = count($suggestions);
        $html = "<section class=\"summary\">\n<h2>" . $total . ($total === 1 ? ' suggestion' : ' suggestions') . "</h2>\n";
        $html .= "<p class=\"hint\">Uncheck a version to hide its suggestions.</p>\n<div class=\"filters\">\n";

        foreach ($counts as $version => $count) {
            $v = self::e((string) $version);
            $above = RuleVersions::isAboveRecommended((string) $version) ? ' above' : '';
            $html .= "<label class=\"filter{$above}\" data-summary=\"{$v}\"><input type=\"checkbox\" checked data-version=\"{$v}\">"
                . "<span class=\"badge{$above}\">PHP {$v}</span> <span class=\"count\">{$count}</span></label>\n";
        }
        $html .= "</div>\n";

        $above = count(array_filter($suggestions, static fn (Suggestion $s): bool => RuleVersions::isAboveRecommended($s->version)));
        $note = ReportFormatter::aboveRecommendedNote($above);
        if ($note !== null) {
            $html .= '<p class="note">' . self::e($note) . "</p>\n";
        }

        return $html . "</section>\n";
    }

    private static function files(AnalysisResult $result): string
    {
        $byFile = [];
        foreach ($result->suggestions as $suggestion) {
            $byFile[$suggestion->file][$suggestion->rule][] = $suggestion;
        }
        ksort($byFile, SORT_STRING);

        $html = '';
        foreach ($byFile as $file => $rules) {
            $entries = [];
            foreach ($rules as $rule => $items) {
                $lines = array_values(array_unique(array_map(static fn (Suggestion $s): int => $s->line, $items)));
                sort($lines);
                $entries[] = ['rule' => $rule, 'version' => $items[0]->version, 'lines' => $lines];
            }
            usort($entries, static fn (array $a, array $b): int => [$a['lines'][0], $a['rule']] <=> [$b['lines'][0], $b['rule']]);

            $html .= "<section class=\"file\">\n<h3><code>" . self::e((string) $file) . "</code></h3>\n";
            foreach ($entries as $entry) {
                $v = self::e($entry['version']);
                $isAbove = RuleVersions::isAboveRecommended($entry['version']);
                $html .= "<article data-version=\"{$v}\">\n<p class=\"title\"><span class=\"badge" . ($isAbove ? ' above' : '') . "\">PHP {$v}</span> "
                    . '<strong>' . self::e(RuleDescriptions::describe($entry['rule'])) . '</strong> '
                    . '<span class="lines">' . self::e(ReportFormatter::lineList($entry['lines'])) . '</span>'
                    . ($isAbove ? ' <span class="flag">above recommended</span>' : '') . "</p>\n";
                $why = RuleDescriptions::why($entry['rule']);
                if ($why !== null) {
                    $html .= '<p class="why">' . self::code(self::e($why)) . ' <a href="' . self::e((string) RuleDescriptions::manualUrl($entry['rule'])) . "\">PHP manual</a></p>\n";
                }
                $html .= self::diff($result->diffs[$file][$entry['rule']] ?? '');
                $html .= "</article>\n";
            }
            $html .= "</section>\n";
        }

        return $html;
    }

    private static function diff(string $diff): string
    {
        $out = [];
        $inHunk = false;
        foreach (preg_split('/\R/', rtrim($diff, "\n")) ?: [] as $line) {
            // The ---/+++ file headers only appear before the first hunk; later lines starting
            // with -- or ++ are real code (for example a removed `--$i;`).
            if ($line === '' || (! $inHunk && (str_starts_with($line, '---') || str_starts_with($line, '+++')))) {
                continue;
            }
            $inHunk = $inHunk || str_starts_with($line, '@@');
            $class = match ($line[0]) {
                '+' => 'add',
                '-' => 'del',
                '@' => 'hunk',
                default => 'ctx',
            };
            $out[] = "<span class=\"{$class}\">" . self::e($line) . '</span>';
        }

        return $out === [] ? '' : '<pre class="diff">' . implode('', $out) . "</pre>\n";
    }

    /** Turns `backticked` text in already-escaped explanation text into <code> spans. */
    private static function code(string $escaped): string
    {
        return (string) preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private const CSS = '
:root {
  color-scheme: light dark;
  --bg: #ffffff; --fg: #1d2327; --muted: #646970; --border: #dcdcde; --panel: #f6f7f7;
  --accent: #2271b1; --add-bg: #e6f4ea; --add-fg: #116329; --del-bg: #fcebea; --del-fg: #8a2424;
  --warn-bg: #fcf0e3; --warn-fg: #8a4b0f;
}
@media (prefers-color-scheme: dark) {
  :root {
    --bg: #16181b; --fg: #e8eaed; --muted: #a2a8b0; --border: #33373d; --panel: #1f2226;
    --accent: #72aee6; --add-bg: #16301f; --add-fg: #8fdba5; --del-bg: #3a1c1c; --del-fg: #f2a5a5;
    --warn-bg: #3a2a14; --warn-fg: #f0c27b;
  }
}
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--fg); font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
main { max-width: 960px; margin: 0 auto; padding: 32px 16px 64px; }
h1 { margin: 0 0 4px; font-size: 1.75rem; }
h2 { font-size: 1.25rem; margin: 32px 0 8px; }
h3 { font-size: 1rem; margin: 0 0 12px; overflow-wrap: anywhere; }
.meta, .hint { color: var(--muted); margin: 0; }
.filters { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0; }
.filter { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px solid var(--border); border-radius: 999px; cursor: pointer; background: var(--panel); }
.badge { display: inline-block; padding: 1px 8px; border-radius: 4px; background: var(--accent); color: var(--bg); font-size: 0.8rem; font-weight: 600; white-space: nowrap; }
.badge.above { background: var(--warn-fg); }
.count { font-variant-numeric: tabular-nums; }
.note { padding: 12px 16px; border-radius: 6px; background: var(--warn-bg); color: var(--warn-fg); }
.file { margin-top: 32px; padding-top: 16px; border-top: 1px solid var(--border); }
article { margin: 0 0 20px; }
article[hidden], .file[hidden] { display: none; }
.title { margin: 0 0 8px; }
.lines { color: var(--muted); font-size: 0.9rem; }
.why { margin: 0 0 8px; max-width: 72ch; }
.why code { font: 0.9em ui-monospace, SFMono-Regular, Menlo, monospace; padding: 0 3px; border-radius: 3px; background: var(--panel); }
.why a { color: var(--accent); }
.why a:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 2px; }
.flag { color: var(--warn-fg); font-size: 0.85rem; }
pre.diff { margin: 0; padding: 12px 0; overflow-x: auto; background: var(--panel); border: 1px solid var(--border); border-radius: 6px; font: 13px/1.45 ui-monospace, SFMono-Regular, Menlo, monospace; }
pre.diff span { display: block; padding: 0 12px; white-space: pre; }
.add { background: var(--add-bg); color: var(--add-fg); }
.del { background: var(--del-bg); color: var(--del-fg); }
.hunk { color: var(--muted); }
.empty { font-size: 1.1rem; margin-top: 24px; }
.unanalyzed { margin-top: 40px; }
';

    private const JS = '
document.querySelectorAll("input[data-version]").forEach(function (box) {
  box.addEventListener("change", function () {
    var hidden = {};
    document.querySelectorAll("input[data-version]").forEach(function (b) { if (!b.checked) { hidden[b.dataset.version] = true; } });
    document.querySelectorAll("article[data-version]").forEach(function (a) { a.hidden = !!hidden[a.dataset.version]; });
    document.querySelectorAll("section.file").forEach(function (s) { s.hidden = !s.querySelector("article:not([hidden])"); });
  });
});
';
}
