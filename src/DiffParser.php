<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class DiffParser
{
    /**
     * Original-file line number where each run of changed lines starts.
     *
     * @return list<int>
     */
    public static function changedLines(string $diff): array
    {
        $lines = [];
        $current = null;
        $inChange = false;

        foreach (preg_split('/\R/', $diff) as $line) {
            if ($current === null && (str_starts_with($line, '---') || str_starts_with($line, '+++'))) {
                continue;
            }

            if (preg_match('/^@@ -(\d+)/', $line, $match)) {
                $current = (int) $match[1];
                $inChange = false;
                continue;
            }

            if ($current === null) {
                continue;
            }

            $first = $line[0] ?? ' ';

            $isChange = $first === '-' || $first === '+';
            if ($isChange && ! $inChange) {
                $lines[] = $current;
            }
            $inChange = $isChange;

            if ($first !== '+') {
                $current++;
            }
        }

        $lines = array_values(array_unique($lines));
        sort($lines);

        return $lines;
    }
}
