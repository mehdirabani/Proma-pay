<?php

declare(strict_types=1);

// Reviewable local build. Production releases keep their stricter release gate.
$root = dirname(__DIR__);
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/release-artifact-paths.php';
if (in_array('--help', $argv, true)) {
    echo "Usage: php scripts/build.php [--release]\n";
    echo "Default: lint, static/unit tests, candidate Core, Update, plugins and full bundle in bild/.\n";
    echo "--release: run the existing production release gate and stable packager.\n";
    exit(0);
}
if (!class_exists(ZipArchive::class) || !extension_loaded('mbstring') || !extension_loaded('openssl')) {
    fwrite(STDERR, "Build requires PHP zip, mbstring and openssl extensions.\n");
    exit(1);
}
$versionInfo = require $root . '/config/version.php';
ReleaseVersion::assertBuildRevision($root, (string) $versionInfo['application']);
$baselines = ReleaseVersion::updateBaselines($versionInfo);
$baselineArchives = [];
$explicitBaseline = trim((string) getenv('PROMA_BASELINE_ARCHIVE'));
foreach ($baselines as $index => $baseline) {
    $archive = $index === 0 && $explicitBaseline !== '' ? $explicitBaseline : ReleaseArtifactPaths::core($root, $baseline);
    if (!is_file($archive)) {
        throw new RuntimeException("Required Core installer for update baseline {$baseline} is missing: {$archive}");
    }
    $zip = new ZipArchive();
    if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
        throw new RuntimeException("Cannot read the required Core installer for update baseline {$baseline}.");
    }
    try {
        $manifest = json_decode((string) $zip->getFromName('release-manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['app'] ?? '') !== 'proma-pay' || ($manifest['type'] ?? '') !== 'core-installer'
            || ($manifest['version'] ?? '') !== $baseline) {
            throw new RuntimeException("Update baseline {$baseline} does not match the selected Core installer: {$archive}");
        }
    } finally {
        $zip->close();
    }
    $baselineArchives[] = $archive;
}
if (($versionInfo['release_channel'] ?? '') === 'stable' && !in_array('--release', $argv, true)) {
    throw new RuntimeException('Stable versions require php scripts/build.php --release and the complete production gate.');
}
$run = static function (string $script, array $arguments = []) use ($root): void {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/' . $script);
    foreach ($arguments as $argument) {
        $command .= ' ' . escapeshellarg($argument);
    }
    passthru($command, $code);
    if ($code !== 0) {
        fwrite(STDERR, "Build stopped: {$script} failed ({$code}).\n");
        exit($code);
    }
};
// The package integrity test consumes this reproducible WordPress fixture.
$run('tools/package-woocommerce-plugin.php');
if (in_array('--release', $argv, true)) {
    // Numeric version naming and the candidate channel must never bypass this.
    $run('tools/availability-gate.php', ['--stable']);
    $run('tools/release-gate.php');
}
$buildId = trim((string) getenv('PROMA_CANDIDATE_BUILD_ID')) ?: 'build-' . gmdate('Ymd-His');
if (!preg_match('/^[a-z0-9][a-z0-9-]{0,22}$/i', $buildId)) {
    fwrite(STDERR, "PROMA_CANDIDATE_BUILD_ID must be 1-23 letters, digits or hyphens.\n");
    exit(1);
}
putenv('PROMA_CANDIDATE_BUILD_ID=' . $buildId);
if (in_array('--release', $argv, true)) {
    putenv('PROMA_CANDIDATE_GATE_STATUS=RELEASE_GATE_PASSED');
} else {
    $run('tools/release-gate.php', ['--local', '--static-only']);
    putenv('PROMA_CANDIDATE_GATE_STATUS=LOCAL_STATIC_UNIT_PASSED_INTEGRATION_BLOCKED');
}
putenv('PROMA_BASELINE_ARCHIVE=' . $baselineArchives[0]);
$run('scripts/build-candidate-artifacts.php');
foreach (array_slice($baselines, 1, null, true) as $index => $baseline) {
    putenv('PROMA_BASELINE_ARCHIVE=' . $baselineArchives[$index]);
    $run('scripts/build-candidate-update-for-installed-version.php', [$baseline]);
}
putenv('PROMA_BASELINE_ARCHIVE=' . $baselineArchives[0]);
$run('scripts/build-candidate-plugin-artifacts.php');
$run('tools/verify-candidate-artifacts.php');
require_once __DIR__ . '/artifact-paths.php';
echo 'BUILD_VERIFIED: ' . coreArtifactDirectory($root, (string) $versionInfo['application']) . "\n";
