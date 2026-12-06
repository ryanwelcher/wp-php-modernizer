<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase
{
    private const BIN = __DIR__ . '/../bin/wp-php-modernizer';
    private const FIXTURE = __DIR__ . '/fixtures/sample-plugin';

    /** @var list<string> */
    private array $tempDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    public function test_reports_on_fixture(): void
    {
        [$code, $out] = $this->runCli(self::FIXTURE);

        self::assertSame(0, $code);
        self::assertStringContainsString('includes/class-settings.php', $out);
        self::assertMatchesRegularExpression('/^Summary: \d+ suggestions \((\d+ needs? PHP \d\.\d(, )?)+\)$/m', $out);
        self::assertStringContainsString('Could not analyze: includes/broken.php', $out);
    }

    public function test_relative_path_and_spaces(): void
    {
        $base = $this->tempDir();
        $plugin = $base . '/wp pm test/plugin';
        mkdir($plugin, 0777, true);
        exec('cp -R ' . escapeshellarg(self::FIXTURE . '/.') . ' ' . escapeshellarg($plugin));

        [$code, $out] = $this->runCli('.', $plugin);

        self::assertSame(0, $code);
        self::assertStringContainsString('includes/class-settings.php', $out);
        self::assertStringNotContainsString($base, $out);
    }

    public function test_no_suggestions(): void
    {
        $dir = $this->tempDir();
        file_put_contents($dir . '/modern.php', "<?php\n\nfunction modern_has(string \$h): bool\n{\n    return str_contains(\$h, 'x');\n}\n");

        [$code, $out] = $this->runCli($dir);

        self::assertSame(0, $code);
        self::assertSame('No suggestions found.', trim($out));
    }

    public function test_empty_dir(): void
    {
        [$code, $out] = $this->runCli($this->tempDir());

        self::assertSame(0, $code);
        self::assertSame('No suggestions found.', trim($out));
    }

    public function test_missing_path(): void
    {
        [$code, , $err] = $this->runCli('/nope/does-not-exist');

        self::assertSame(2, $code);
        self::assertStringContainsString('Path not found', $err);
    }

    public function test_html_option_writes_report(): void
    {
        $out = $this->tempDir() . '/r.html';

        [$code, $stdout, $stderr] = $this->runCliArgs([self::FIXTURE, '--html=' . $out]);

        self::assertSame(0, $code);
        self::assertFileExists($out);
        self::assertStringContainsString('Sample Plugin', (string) file_get_contents($out));
        self::assertMatchesRegularExpression('/^Summary: \d+ suggestions/m', $stdout);
        self::assertStringContainsString('HTML report written to', $stderr);
    }

    public function test_html_option_before_path_and_relative(): void
    {
        $dir = $this->tempDir();

        [$code] = $this->runCliArgs(['--html=out.html', realpath(self::FIXTURE)], $dir);

        self::assertSame(0, $code);
        self::assertFileExists($dir . '/out.html');
    }

    public function test_unwritable_html_path(): void
    {
        [$code, , $stderr] = $this->runCliArgs([self::FIXTURE, '--html=/nope/dir/r.html']);

        self::assertSame(2, $code);
        self::assertStringContainsString('Could not write report: /nope/dir/r.html', $stderr);
    }

    public function test_empty_html_value_is_a_usage_error_before_scanning(): void
    {
        [$code, $stdout, $stderr] = $this->runCliArgs([self::FIXTURE, '--html=']);

        self::assertSame(2, $code);
        self::assertSame('', $stdout);
        self::assertStringContainsString('--html needs a file name', $stderr);
    }

    public function test_html_option_with_a_space(): void
    {
        $dir = $this->tempDir();

        [$code] = $this->runCliArgs([realpath(self::FIXTURE), '--html', 'after.html'], $dir);
        self::assertSame(0, $code);
        self::assertFileExists($dir . '/after.html');

        [$code] = $this->runCliArgs(['--html', 'before.html', realpath(self::FIXTURE)], $dir);
        self::assertSame(0, $code);
        self::assertFileExists($dir . '/before.html');
    }

    public function test_unknown_option_is_a_usage_error(): void
    {
        [$code, $stdout, $stderr] = $this->runCliArgs([self::FIXTURE, '--foo']);

        self::assertSame(2, $code);
        self::assertSame('', $stdout);
        self::assertStringContainsString('Unknown option: --foo', $stderr);
    }

    public function test_unwritable_html_path_is_reported_before_scanning(): void
    {
        [$code, $stdout] = $this->runCliArgs([self::FIXTURE, '--html=/nope/dir/r.html']);

        self::assertSame(2, $code);
        self::assertSame('', $stdout);
    }

    public function test_wpcs_conflicts_are_hidden_by_default(): void
    {
        [$code, $out] = $this->runCli(self::FIXTURE);

        self::assertSame(0, $code);
        self::assertStringNotContainsString('Use short array syntax []', $out);
    }

    public function test_ignore_wpcs_flag_in_any_position(): void
    {
        $dir = $this->tempDir();

        foreach ([[self::FIXTURE, '--ignore-wpcs'], ['--ignore-wpcs', self::FIXTURE], ['--ignore-wpcs', '--html=r.html', realpath(self::FIXTURE)], ['--html=r.html', '--ignore-wpcs', realpath(self::FIXTURE)]] as $args) {
            [$code, $out] = $this->runCliArgs($args, $dir);

            self::assertSame(0, $code, implode(' ', $args));
            self::assertStringContainsString('Use short array syntax []', $out, implode(' ', $args));
        }
    }

    public function test_file_with_only_wpcs_conflicts_has_no_suggestions(): void
    {
        $dir = $this->tempDir();
        file_put_contents($dir . '/arrays.php', "<?php\n\n\$a = array( 1, 2 );\n");

        [$code, $out] = $this->runCli($dir);

        self::assertSame(0, $code);
        self::assertSame('No suggestions found.', trim($out));
    }

    public function test_html_followed_by_another_option_is_a_usage_error(): void
    {
        $dir = $this->tempDir();

        [$code, $stdout, $stderr] = $this->runCliArgs([realpath(self::FIXTURE), '--html', '--ignore-wpcs'], $dir);

        self::assertSame(2, $code);
        self::assertSame('', $stdout);
        self::assertStringContainsString('--html needs a file name', $stderr);
        self::assertFileDoesNotExist($dir . '/--ignore-wpcs');
    }

    public function test_html_as_last_argument_is_a_usage_error(): void
    {
        [$code, $stdout, $stderr] = $this->runCliArgs([self::FIXTURE, '--html']);

        self::assertSame(2, $code);
        self::assertSame('', $stdout);
        self::assertStringContainsString('--html needs a file name', $stderr);
        self::assertStringNotContainsString('Warning', $stderr);
    }

    public function test_usage_lists_ignore_wpcs(): void
    {
        [, , $stderr] = $this->runCliArgs([self::FIXTURE, '--foo']);

        self::assertStringContainsString('[--ignore-wpcs]', $stderr);
    }

    /** @return array{int, string, string} */
    private function runCli(string $path, ?string $cwd = null): array
    {
        return $this->runCliArgs([$path], $cwd);
    }

    /**
     * @param list<string> $args
     * @return array{int, string, string}
     */
    private function runCliArgs(array $args, ?string $cwd = null): array
    {
        $process = proc_open([PHP_BINARY, self::BIN, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), (string) $out, (string) $err];
    }

    private function tempDir(): string
    {
        $dir = sys_get_temp_dir() . '/wppm-' . bin2hex(random_bytes(4));
        mkdir($dir);
        $this->tempDirs[] = $dir;

        return $dir;
    }
}
