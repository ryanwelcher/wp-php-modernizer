<?php

declare(strict_types=1);

namespace WpPhpModernizer;

use Composer\InstalledVersions;
use RuntimeException;

final class RectorRunner
{
    /**
     * Run Rector in dry-run mode and return its decoded JSON report.
     *
     * Rector runs from the plugin root, so reported file paths are relative to it.
     *
     * @return array{file_diffs?: list<array{file: string, diff: string, applied_rectors: list<string>}>, errors?: list<array{file?: string, message: string}>}
     */
    public function run(string $config, string $pluginPath, ?string $only = null, ?string $file = null): array
    {
        $command = [PHP_BINARY, InstalledVersions::getInstallPath('rector/rector') . '/bin/rector', 'process'];
        if ($file !== null) {
            $command[] = $file;
        }
        array_push($command, '--config', $config, '--dry-run', '--output-format=json', '--no-progress-bar', '--clear-cache');
        if ($only !== null) {
            $command[] = '--only=' . $only;
        }

        $env = getenv();
        $env['WP_PHP_MODERNIZER_TARGET'] = $pluginPath;

        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $pluginPath, $env);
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
