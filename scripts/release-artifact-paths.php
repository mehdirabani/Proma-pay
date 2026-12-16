<?php

declare(strict_types=1);

/** Resolve a release artifact in the active output folder or its version archive. */
final class ReleaseArtifactPaths
{
    public static function core(string $root, string $version): string
    {
        return self::versioned($root, 'core', $version, 'PromaPay-v' . $version . '.zip');
    }

    public static function update(string $root, string $version, string $filename): string
    {
        return self::versioned($root, 'updates', $version, $filename);
    }

    public static function coreFile(string $root, string $version, string $filename): string
    {
        return self::versioned($root, 'core', $version, $filename);
    }

    private static function versioned(string $root, string $area, string $version, string $filename): string
    {
        $versionRoot = $root . '/bild/core/v' . str_replace('.', '-', $version);
        $versionPath = $versionRoot . ($area === 'updates' ? '/update/' : '/install/') . $filename;
        if (is_file($versionPath)) return $versionPath;
        $activePath = $root . '/bild/' . $area . '/' . $filename;
        if (is_file($activePath)) {
            return $activePath;
        }

        $major = explode('.', $version, 2)[0];
        foreach (['bild', 'bild/archive', 'dist'] as $directory) {
            foreach ([
                $root . '/' . $directory . '/' . $area . '/' . $filename,
                $root . '/' . $directory . '/' . $area . '/archive/v' . $major . '/v' . $version . '/' . $filename,
            ] as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }
        return $activePath;
    }
}
