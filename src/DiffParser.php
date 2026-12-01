<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class DiffParser
{
    /**
     * Original-file line number of the first changed line in each hunk.
     *
     * @return list<int>
     */
    public static function changedLines(string $diff): array
    {
        $lines = [];
        $current = null;
        $recorded = true;

        foreach (preg_split('/\R/', $diff) as $line) {
            if ($current === null && (str_starts_with($line, '---') || str_starts_with($line, '+++'))) {
                continue;
            }

            if (preg_match('/^@@ -(\d+)/', $line, $match)) {
                $current = (int) $match[1];
                $recorded = false;
                continue;
            }

            if ($current === null) {
                continue;
            }

            $first = $line[0] ?? ' ';

            if (($first === '-' || $first === '+') && ! $recorded) {
                $lines[] = $current;
                $recorded = true;
            }

            if ($first !== '+') {
                $current++;
            }
        }

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }
}
