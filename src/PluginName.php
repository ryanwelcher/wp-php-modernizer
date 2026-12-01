<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class PluginName
{
    /**
     * The "Plugin Name:" header from the plugin's main file, or the folder name.
     */
    public static function detect(string $pluginPath): string
    {
        $files = glob(rtrim($pluginPath, '/') . '/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $head = (string) file_get_contents($file, false, null, 0, 8192);
            if (preg_match('/^[ \t\/*#@]*Plugin Name:\s*(.+)$/mi', $head, $match)) {
                return trim($match[1]);
            }
        }

        return basename((string) realpath($pluginPath));
    }
}
