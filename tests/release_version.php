<?php

declare(strict_types=1);
require dirname(__DIR__) . '/scripts/version.php';
require dirname(__DIR__) . '/scripts/artifact-paths.php';
if (coreArtifactDirectory('/project', '7.1.15') !== '/project/bild/core/v7-1-15'
    || artifactChecksumName('/project', '7.1.15', '/project/bild/plugins/Example/v1.0.0/file.zip') !== '../../plugins/Example/v1.0.0/file.zip') {
    throw new RuntimeException('Distribution paths do not preserve independent Core/plugin versions.');
}
foreach (['7.2.0-rc.1', '../7.2.0', '07.2.0'] as $invalidOutputVersion) {
    try { coreArtifactDirectory('/project', $invalidOutputVersion); throw new LogicException('Unsafe distribution version accepted.'); }
    catch (InvalidArgumentException $expected) {}
}
foreach (['0.1.0', '7.1.12', '7.2.0-rc.1', '7.2.0-rc.10'] as $valid) {
    if (!ReleaseVersion::valid($valid)) throw new RuntimeException('Valid release version rejected: ' . $valid);
}
foreach (['07.1.0', '7.01.0', '7.1.01', '7.2.0-rc.01', '7.2.0-rc.', '../7.2.0'] as $invalid) {
    if (ReleaseVersion::valid($invalid)) throw new RuntimeException('Invalid release version accepted: ' . $invalid);
}
$directory = sys_get_temp_dir() . '/proma-version-' . bin2hex(random_bytes(6));
mkdir($directory . '/config', 0700, true);
file_put_contents($directory . '/config/version.php', "<?php return ['application'=>'7.1.1','display'=>'V7.1.1','release_channel'=>'candidate','update_baselines'=>['7.1.0','7.0.9','7.0.8']];");
file_put_contents($directory . '/config/settings.php', "<?php return ['asset_version'=>'7.1.1'];");
file_put_contents($directory . '/package.json', '{"version":"7.1.1","build":{"directories":{"output":"bild/desktop"}}}');
file_put_contents($directory . '/manifest.json', '{"version":"v7.1.1"}');
file_put_contents($directory . '/service-worker.js', "const CACHE_PREFIX = 'proma-pay-v7-1-1-';");
try {
    ReleaseVersion::update($directory, '7.1.2');
    $info = require $directory . '/config/version.php';
    $package = json_decode((string) file_get_contents($directory . '/package.json'), true, 512, JSON_THROW_ON_ERROR);
    if ($info['application'] !== '7.1.2' || $info['release_channel'] !== 'candidate'
        || ReleaseVersion::updateBaselines($info) !== ['7.1.1', '7.1.0', '7.0.9']
        || $package['version'] !== $info['application']
        || $package['build']['directories']['output'] !== 'bild/core/v7-1-2/desktop'
        || !str_contains((string) file_get_contents($directory . '/service-worker.js'), 'proma-pay-v7-1-2-')) {
        throw new RuntimeException('Release metadata or desktop output is inconsistent.');
    }
    try {
        ReleaseVersion::updateBaselines(['application' => '7.1.2', 'update_baselines' => ['7.1.1', '7.1.1']]);
        throw new LogicException('A duplicate update baseline was accepted.');
    } catch (InvalidArgumentException $expected) {}
    foreach (['7.1.1', '7.1.2'] as $old) {
        try {
            ReleaseVersion::update($directory, $old);
            throw new LogicException('An existing or older version was overwritten.');
        } catch (InvalidArgumentException $expected) {
        }
    }
} finally {
    foreach (['config/version.php', 'config/settings.php', 'package.json', 'manifest.json', 'service-worker.js'] as $file) unlink($directory . '/' . $file);
    rmdir($directory . '/config');
    rmdir($directory);
}
echo "RELEASE_VERSION_POLICY_OK\n";
