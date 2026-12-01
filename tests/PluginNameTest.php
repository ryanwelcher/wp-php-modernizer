<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\PluginName;

final class PluginNameTest extends TestCase
{
    public function test_reads_plugin_name_header(): void
    {
        self::assertSame('Sample Plugin', PluginName::detect(__DIR__ . '/fixtures/sample-plugin'));
    }

    public function test_falls_back_to_folder_name(): void
    {
        $dir = sys_get_temp_dir() . '/wppm-' . bin2hex(random_bytes(4)) . '/my-thing';
        mkdir($dir, 0777, true);
        file_put_contents($dir . '/main.php', "<?php\n// No header here.\n");

        $name = PluginName::detect($dir);
        exec('rm -rf ' . escapeshellarg(dirname($dir)));

        self::assertSame('my-thing', $name);
    }
}
