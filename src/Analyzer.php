<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class Analyzer
{
    private const CONFIGS = [
        '8.1' => __DIR__ . '/../config/rector-81.php',
        '8.3' => __DIR__ . '/../config/rector-83.php',
    ];

    public function __construct(private readonly RectorRunner $runner = new RectorRunner())
    {
    }

    public function analyze(string $pluginPath): AnalysisResult
    {
        $root = rtrim((string) realpath($pluginPath), '/');

        // file => rule => version; the 8.1 run wins for rules found in both.
        $found = [];
        $diffs = [];
        $unanalyzed = [];

        foreach (self::CONFIGS as $version => $config) {
            $report = $this->runner->run($config, $root);

            foreach ($report['file_diffs'] ?? [] as $fileDiff) {
                $file = $this->relative($fileDiff['file'], $root);
                $diffs[$version][$file] = $fileDiff['diff'];
                foreach ($fileDiff['applied_rectors'] as $rule) {
                    $found[$file][$rule] ??= $version;
                }
            }

            foreach ($report['errors'] ?? [] as $error) {
                if (isset($error['file'])) {
                    $unanalyzed[] = $this->relative($error['file'], $root);
                }
            }
        }

        // Files with several rules need one diff per rule to get each rule's lines.
        // Batch them: one --only run per rule, covering every file that rule touched.
        $ruleDiffs = [];
        $batches = [];
        foreach ($found as $file => $rules) {
            if (count($rules) > 1) {
                foreach ($rules as $rule => $version) {
                    $batches[$version][$rule][] = $root . '/' . $file;
                }
            }
        }
        foreach ($batches as $version => $rules) {
            foreach ($rules as $rule => $files) {
                $report = $this->runner->run(self::CONFIGS[$version], $root, $rule, $files);
                foreach ($report['file_diffs'] ?? [] as $fileDiff) {
                    $ruleDiffs[$rule][$this->relative($fileDiff['file'], $root)] = $fileDiff['diff'];
                }
            }
        }

        $suggestions = [];
        foreach ($found as $file => $rules) {
            $pending = [];
            $claimed = [];

            foreach ($rules as $rule => $version) {
                $diff = count($rules) === 1
                    ? $diffs[$version][$file]
                    : ($ruleDiffs[$rule][$file] ?? '');
                $lines = DiffParser::changedLines($diff);

                if ($lines === []) {
                    // The rule only applies on top of another rule's change (e.g. readonly after promotion).
                    $pending[$rule] = $version;
                    continue;
                }

                foreach ($lines as $line) {
                    $suggestions[] = new Suggestion($file, $line, $rule, $version);
                    $claimed[] = $line;
                }
            }

            foreach ($pending as $rule => $version) {
                $combined = DiffParser::changedLines($diffs[$version][$file]);
                $lines = array_values(array_diff($combined, $claimed)) ?: array_slice($combined, 0, 1);

                foreach ($lines as $line) {
                    $suggestions[] = new Suggestion($file, $line, $rule, $version);
                }
            }
        }

        $unanalyzed = array_values(array_unique($unanalyzed));
        sort($unanalyzed);

        return new AnalysisResult($suggestions, $unanalyzed);
    }

    /**
     * Rector reports paths relative to its working directory (this package), or absolute.
     */
    private function relative(string $file, string $root): string
    {
        if (! str_starts_with($file, '/')) {
            $file = realpath(dirname(__DIR__) . '/' . $file) ?: $file;
        }

        return str_starts_with($file, $root . '/') ? substr($file, strlen($root) + 1) : $file;
    }
}
