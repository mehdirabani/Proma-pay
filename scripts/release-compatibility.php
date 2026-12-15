<?php

declare(strict_types=1);

/** Compatibility entry points let older updaters install the new layout atomically. */
final class ReleaseCompatibility
{
    /** These former documentation paths are not part of the application runtime. */
    public static function isOmittedDocumentation(string $path): bool
    {
        $path = strtolower(str_replace('\\', '/', $path));
        return in_array($path, ['install.md', 'requirements.txt'], true)
            || str_starts_with($path, 'slider/');
    }

    public static function withLegacyEntryPoints(string $root, array $files): array
    {
        $relocations = require $root . '/config/relocated-core-files.php';
        foreach ($relocations as $old => $new) {
            if (!isset($files[$new])) {
                throw new RuntimeException('Missing relocated package source: ' . $new);
            }
            $temporary = tempnam(sys_get_temp_dir(), 'proma-layout-');
            if ($temporary === false) {
                throw new RuntimeException('Cannot create compatibility entry point.');
            }
            register_shutdown_function(static function () use ($temporary): void {
                if (is_file($temporary)) {
                    @unlink($temporary);
                }
            });
            // Templates may be rendered repeatedly; class entry points load once.
            $require = str_starts_with($old, 'views/') ? 'require' : 'require_once';
            $target = '/' . str_repeat('../', substr_count($old, '/')) . $new;
            $content = "<?php\n\n// Generated compatibility entry point; application source lives in app/.\n"
                . $require . ' __DIR__ . ' . var_export($target, true) . ";\n";
            if (file_put_contents($temporary, $content) !== strlen($content)) {
                throw new RuntimeException('Cannot write compatibility entry point: ' . $old);
            }
            $files[$old] = $temporary;
        }
        ksort($files, SORT_STRING);
        return $files;
    }
}
