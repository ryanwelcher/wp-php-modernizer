<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class Analyzer
{
    private const CONFIG = __DIR__ . '/../config/rector.php';

    /** @var array<string, list<string>> Source lines per absolute path, read on demand. */
    private array $sourceLines = [];

    public function __construct(private readonly RectorRunner $runner = new RectorRunner())
    {
    }

    public function analyze(string $pluginPath): AnalysisResult
    {
        $root = rtrim((string) realpath($pluginPath), '/');

        // file => list of rules applied to it, and the combined diff for that file.
        $found = [];
        $diffs = [];
        $unanalyzed = [];

        $report = $this->runner->run(self::CONFIG, $root);

        foreach ($report['file_diffs'] ?? [] as $fileDiff) {
            $file = $this->relative($fileDiff['file'], $root);
            $diffs[$file] = $fileDiff['diff'];
            $found[$file] = array_values(array_unique($fileDiff['applied_rectors']));
        }

        foreach ($report['errors'] ?? [] as $error) {
            if (isset($error['file'])) {
                $unanalyzed[] = $this->relative($error['file'], $root);
            }
        }

        // Files with several rules need one diff per rule to get each rule's lines.
        // Batch them: one --only run per rule, covering every file that rule touched.
        $batches = [];
        foreach ($found as $file => $rules) {
            if (count($rules) > 1) {
                foreach ($rules as $rule) {
                    $batches[$rule][] = $root . '/' . $file;
                }
            }
        }

        $ruleDiffs = [];
        foreach ($batches as $rule => $files) {
            $ruleReport = $this->runner->run(self::CONFIG, $root, $rule, $files);
            foreach ($ruleReport['file_diffs'] ?? [] as $fileDiff) {
                $ruleDiffs[$rule][$this->relative($fileDiff['file'], $root)] = $fileDiff['diff'];
            }
        }

        $suggestions = [];
        $usedDiffs = [];
        foreach ($found as $file => $rules) {
            $pending = [];
            $claimed = [];

            foreach ($rules as $rule) {
                $version = self::versionOf($rule);
                $diff = count($rules) === 1 ? $diffs[$file] : ($ruleDiffs[$rule][$file] ?? '');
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
                $usedDiffs[$file][$rule] = $diff;
            }

            foreach ($pending as $rule => $version) {
                $combined = DiffParser::changedLines($diffs[$file]);
                $lines = array_values(array_diff($combined, $claimed)) ?: array_slice($combined, 0, 1);

                foreach ($lines as $line) {
                    $suggestions[] = new Suggestion($file, $line, $rule, $version);
                }
                $usedDiffs[$file][$rule] = $diffs[$file];
            }
        }

        $suggestions = array_values(array_filter(
            $suggestions,
            fn (Suggestion $s): bool => ! (str_contains($s->rule, 'FirstClassCallable') && $this->isHookCallback($root . '/' . $s->file, $s->line)),
        ));

        $unanalyzed = array_values(array_unique($unanalyzed));
        sort($unanalyzed);

        return new AnalysisResult($suggestions, $unanalyzed, $usedDiffs);
    }

    /**
     * Whether the statement around a line registers or checks a hook callback.
     *
     * A first-class callable (foo(...)) makes a new closure every time, so a hook
     * registered with one can no longer be removed with remove_action()/remove_filter().
     * Walks back from the line to the end of the previous statement, so a callback on
     * its own line inside a multi-line add_action( ... ) call still counts.
     */
    private function isHookCallback(string $path, int $line): bool
    {
        $this->sourceLines[$path] ??= file($path) ?: [];
        $lines = $this->sourceLines[$path];

        $statement = '';
        for ($i = $line - 1; $i >= 0 && isset($lines[$i]); $i--) {
            if ($i < $line - 1 && preg_match('/[;{}]\s*$/', $lines[$i])) {
                break;
            }
            $statement = $lines[$i] . $statement;
        }

        return (bool) preg_match('/\b(add|remove|has)_(action|filter)\s*\(/', $statement);
    }

    /**
     * Every applied rule comes from one of the loaded version sets; the newest
     * version is a safe fallback if Rector ever reports one that is not mapped.
     */
    private static function versionOf(string $rule): string
    {
        return RuleVersions::versionOf($rule) ?? RuleVersions::VERSIONS[array_key_last(RuleVersions::VERSIONS)];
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
