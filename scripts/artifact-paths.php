<?php

declare(strict_types=1);

/** Versioned distribution paths shared by builders and verification tools. */
function coreArtifactDirectory(string $root, string $version): string
{
    if (!preg_match('/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/D', $version)) {
        throw new InvalidArgumentException('Distribution versions must use MAJOR.MINOR.PATCH without a suffix.');
    }
    return $root . '/bild/core/v' . str_replace('.', '-', $version);
}

function currentPluginArchives(string $root): array
{
    $archives = [];
    foreach (['PromaRepair', 'PromaAccounting', 'PromaAffiliate', 'PromaInventoryPartners', 'PromaPartnershipLedger', 'PromaSignConnect', 'PromaZarinpal'] as $name) {
        $manifest = json_decode((string) file_get_contents($root . '/plugins/' . $name . '/plugin.json'), true, 512, JSON_THROW_ON_ERROR);
        $version = (string) $manifest['version'];
        if (!preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/D', $version)) throw new RuntimeException('Invalid plugin version.');
        $archives[] = $root . '/bild/plugins/' . $name . '/v' . $version . '/' . $name . '-v' . $version . '.zip';
    }
    return $archives;
}

function artifactChecksumName(string $root, string $version, string $path): string
{
    $core = coreArtifactDirectory($root, $version) . '/';
    if (str_starts_with($path, $core)) return substr($path, strlen($core));
    $plugins = $root . '/bild/plugins/';
    if (str_starts_with($path, $plugins)) return '../../plugins/' . substr($path, strlen($plugins));
    throw new InvalidArgumentException('Artifact is outside the distribution tree.');
}

/** Sort same-day phased migrations by phase number before the subject. */
function orderedUpdateMigrations(array $paths): array
{
    $key = static fn (string $path): string => preg_replace_callback(
        '/^(.*\/\d{4}_\d{2}_\d{2})_(.*)_phase(\d+)\.sql$/',
        static fn (array $match): string => $match[1] . '_phase' . str_pad($match[3], 4, '0', STR_PAD_LEFT) . '_' . $match[2],
        $path
    );
    usort($paths, static fn (string $a, string $b): int => strcmp($key($a), $key($b)));
    return $paths;
}
