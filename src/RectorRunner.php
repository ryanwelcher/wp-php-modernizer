<?php

declare(strict_types=1);

namespace WpPhpModernizer;

use Composer\InstalledVersions;
use RuntimeException;

class RectorRunner
{
    /** @param bool $ignoreWpcs Also suggest changes that conflict with the WordPress Coding Standards. */
    public function __construct(private readonly bool $ignoreWpcs = false)
    {
    }

    /**
     * Run Rector in dry-run mode and return its decoded JSON report.
     *
     * Rector runs from this package's directory, never the plugin's: Rector's binary
     * requires vendor/autoload.php from its working directory, and a plugin's own
     * autoloader can run WordPress code and crash the run.
     *
     * @param list<string> $files Absolute paths to limit the run to; empty means the whole plugin.
     *
     * @return array{file_diffs?: list<array{file: string, diff: string, applied_rectors: list<string>}>, errors?: list<array{file?: string, message: string}>}
     */
    public function run(string $config, string $pluginPath, ?string $only = null, array $files = []): array
    {
        $command = [PHP_BINARY, InstalledVersions::getInstallPath('rector/rector') . '/bin/rector', 'process'];
        array_push($command, ...$files);
        array_push($command, '--config', $config, '--dry-run', '--output-format=json', '--no-progress-bar', '--clear-cache');
        if ($only !== null) {
            $command[] = '--only=' . $only;
        }

        $env = getenv();
        $env['WP_PHP_MODERNIZER_TARGET'] = $pluginPath;
        $env['WP_PHP_MODERNIZER_SETS'] = implode(',', RuleVersions::setNames());
        $env['WP_PHP_MODERNIZER_SKIP_RULES'] = $this->ignoreWpcs ? '' : implode(',', WpcsConflicts::RULES);

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__), $env);
        if (! is_resource($process)) {
            throw new RuntimeException('Could not start Rector.');
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        $json = json_decode((string) $stdout, true);
        if (! is_array($json)) {
            throw new RuntimeException("Rector did not return a report.\n" . trim($stderr . "\n" . $stdout));
        }

        return $json;
    }
}
