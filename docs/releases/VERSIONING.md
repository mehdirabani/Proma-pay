# Versioning and publication

Core uses [SemVer 2.0.0](https://semver.org/) and commits use
[Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/).
Use PATCH for compatible fixes, MINOR for compatible features, and MAJOR for
incompatible public APIs. Numbers do not roll over at 9. New release names use
numeric versions without RC suffixes. A numeric name does not certify production
readiness: manifests and audit reports retain the actual QA status.

Run `php scripts/version.php <new-version>`, commit the complete logical unit,
and build its artifacts from a clean checkout. The command synchronizes Core,
assets, PWA, service worker and desktop metadata and rejects reused versions.
After checks pass, create an annotated `v<version>` tag at that exact commit,
then push the branch and that tag. Published tags and artifacts are immutable.

```text
bild/
  core/
    v7-2-0/
      install/PromaPay-v7.2.0.zip
      install-with-plugins/PromaPay-Full-v7.2.0.zip
      update/PromaPay-Update-v7.2.0.zip
      desktop/
      delivery/
      SHA256SUMS.txt
  plugins/
    PromaAccounting/
      v1.2.29/PromaAccounting-v1.2.29.zip
    proma-pay-woocommerce/
      v0.8.0/PromaPay-WooCommerce-v0.8.0.zip
```

Plugins use their own manifest versions, independently of Core. An unchanged
plugin version is reused only after checking its inventory and archive hashes;
changed plugin files require a new plugin version. Version synchronization
keeps the previous Core version and up to two older upgrade baselines. The
build requires the original Core installer for each version listed in
`config/version.php`. It verifies each differential against its own installer
inventory and emits a separate archive for each source version. The default
archive targets the newest baseline and the remaining archives include
`-from-v<source>` in their names. Publish all supported update archives and
label the default asset with its source version alongside the checksums.
Users select the archive for the exact installed version. Fresh-install SQL
stays in the installer.
Historical distributions remain intact in their original or archive directories.

Git stores source, tests, documentation and automation. GitHub release assets
store distributables and SHA-256 checksums. Releases with incomplete production
gates are marked as GitHub prereleases even though their names are numeric.
`php scripts/build.php --release` still requires the isolated database/HTTP gate
and production availability evidence. Deployment does not migrate or restore data.
