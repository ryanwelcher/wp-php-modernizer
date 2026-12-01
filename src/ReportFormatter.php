<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class ReportFormatter
{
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
                $byFile[$suggestion->file][] = $suggestion;
            }
            ksort($byFile, SORT_STRING);

            foreach ($byFile as $file => $items) {
                usort($items, static fn (Suggestion $a, Suggestion $b): int => [$a->line, $a->version] <=> [$b->line, $b->version]);

                $lines = [$file];
                foreach ($items as $item) {
                    $lines[] = sprintf('  [%s] Line %d  %s', $item->version, $item->line, RuleDescriptions::describe($item->rule));
                }
                $blocks[] = implode("\n", $lines);
            }

            $counts = array_count_values(array_map(static fn (Suggestion $s): string => $s->version, $suggestions));
            $blocks[] = sprintf(
                'Summary: %d suggestions (%d need PHP 8.1, %d need PHP 8.3)',
                count($suggestions),
                $counts['8.1'] ?? 0,
                $counts['8.3'] ?? 0,
            );
        }

        if ($unanalyzed !== []) {
            $blocks[] = implode("\n", array_map(static fn (string $file): string => 'Could not analyze: ' . $file, $unanalyzed));
        }

        return implode("\n\n", $blocks) . "\n";
    }
}
