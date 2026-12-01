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

        // file => rule => ['version' => ..., 'diff' => ...]; the 8.1 run wins for rules found in both.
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

        $suggestions = [];
        foreach ($found as $file => $rules) {
            foreach ($rules as $rule => $version) {
                $diff = count($rules) === 1
                    ? $diffs[$version][$file]
                    : $this->singleRuleDiff($version, $root, $rule, $file);

                foreach (DiffParser::changedLines($diff) as $line) {
                    $suggestions[] = new Suggestion($file, $line, $rule, $version);
                }
            }
        }

        $unanalyzed = array_values(array_unique($unanalyzed));
        sort($unanalyzed);

        return new AnalysisResult($suggestions, $unanalyzed);
    }

    private function singleRuleDiff(string $version, string $root, string $rule, string $file): string
    {
        $report = $this->runner->run(self::CONFIGS[$version], $root, $rule, $file);

        return $report['file_diffs'][0]['diff'] ?? '';
    }

    private function relative(string $file, string $root): string
    {
        return str_starts_with($file, $root . '/') ? substr($file, strlen($root) + 1) : (string) preg_replace('#^\./#', '', $file);
    }
}
