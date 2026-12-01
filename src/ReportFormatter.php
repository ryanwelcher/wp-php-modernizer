<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class ReportFormatter
{
    private const MAX_LINES_SHOWN = 5;

    /**
     * @param list<Suggestion> $suggestions
     * @param list<string>     $unanalyzed Relative paths Rector could not parse.
     */
    public static function format(array $suggestions, array $unanalyzed = []): string
    {
        $blocks = [];

        if ($suggestions === []) {
            $blocks[] = 'No suggestions found.';
        } else {
            $byFile = [];
            foreach ($suggestions as $suggestion) {
                $byFile[$suggestion->file][$suggestion->rule][] = $suggestion;
            }
            ksort($byFile, SORT_STRING);

            foreach ($byFile as $file => $rules) {
                // One entry per rule, ordered by the rule's first line.
                $entries = [];
                foreach ($rules as $rule => $items) {
                    $lines = array_values(array_unique(array_map(static fn (Suggestion $s): int => $s->line, $items)));
                    sort($lines);
                    $entries[] = ['rule' => $rule, 'version' => $items[0]->version, 'lines' => $lines];
                }
                usort($entries, static fn (array $a, array $b): int => [$a['lines'][0], $a['rule']] <=> [$b['lines'][0], $b['rule']]);

                $out = [$file];
                foreach ($entries as $entry) {
                    $out[] = sprintf('  [%s] %s  %s', $entry['version'], self::lineList($entry['lines']), RuleDescriptions::describe($entry['rule']))
                        . (RuleVersions::isAboveRecommended($entry['version']) ? '  (above recommended)' : '');
                }
                $blocks[] = implode("\n", $out);
            }

            $blocks[] = self::summary($suggestions);

            $note = self::aboveRecommendedNote(count(array_filter($suggestions, static fn (Suggestion $s): bool => RuleVersions::isAboveRecommended($s->version))));
            if ($note !== null) {
                $blocks[] = $note;
            }
        }

        if ($unanalyzed !== []) {
            $blocks[] = implode("\n", array_map(static fn (string $file): string => 'Could not analyze: ' . $file, $unanalyzed));
        }

        return implode("\n\n", $blocks) . "\n";
    }

    /**
     * The note printed under the summary when suggestions need a version above the recommended one.
     */
    public static function aboveRecommendedNote(int $count): ?string
    {
        if ($count === 0) {
            return null;
        }

        return sprintf(
            '%d %s marked (above recommended). %s a newer PHP than %s, the version WordPress recommends, so only use %s if your plugin requires that version.',
            $count,
            $count === 1 ? 'suggestion is' : 'suggestions are',
            $count === 1 ? 'It needs' : 'They need',
            RuleVersions::RECOMMENDED,
            $count === 1 ? 'it' : 'them',
        );
    }

    /** @param list<int> $lines */
    public static function lineList(array $lines): string
    {
        if (count($lines) === 1) {
            return 'Line ' . $lines[0];
        }

        $shown = implode(', ', array_slice($lines, 0, self::MAX_LINES_SHOWN));
        $more = count($lines) - self::MAX_LINES_SHOWN;

        return 'Lines ' . $shown . ($more > 0 ? " (+{$more} more)" : '');
    }

    /** @param list<Suggestion> $suggestions */
    private static function summary(array $suggestions): string
    {
        $counts = array_count_values(array_map(static fn (Suggestion $s): string => $s->version, $suggestions));
        uksort($counts, 'version_compare');

        $parts = [];
        foreach ($counts as $version => $count) {
            $parts[] = sprintf('%d %s PHP %s', $count, $count === 1 ? 'needs' : 'need', $version);
        }

        $total = count($suggestions);

        return sprintf('Summary: %d %s (%s)', $total, $total === 1 ? 'suggestion' : 'suggestions', implode(', ', $parts));
    }
}
