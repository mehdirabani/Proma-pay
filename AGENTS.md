# Repository workflow

- Treat each accepted logical change, its tests, documentation and synchronized
  version metadata as one reviewable release unit.
- Use SemVer 2.0.0: PATCH for compatible fixes, MINOR for compatible features,
  MAJOR for incompatible public API changes. Use numeric versions without RC
  suffixes; retain QA and production certification status in manifests/reports.
  Version numbers do not roll over at 9.
- Run `php scripts/version.php <new-version>` before finalizing a release unit.
  It synchronizes Core, PWA, asset cache, service worker, Electron version and
  the versioned desktop output directory. Older or unchanged versions are rejected.
- Use Conventional Commits (`fix:`, `feat:`, `build:`, `docs:`, `test:`, `chore:`).
  Commit source changes, then build their artifacts from a clean checkout.
- After checks and package verification pass, create an annotated `v<version>`
  tag at that exact source commit and push the branch and new tags to origin.
- Never amend, move or force-push a published tag. Never replace artifacts of a
  published version. Further changes require a newer version and separate output.
- Keep outputs in `bild/core/v<hyphenated-version>/{install,install-with-plugins,update}`
  and `bild/plugins/<plugin-name>/v<plugin-version>/`. Publish distributable
  binaries as GitHub release assets with SHA-256 checksums, rather than committing
  installed dependencies or generated archives to source history.
- `php scripts/build.php` runs the local static/unit gate and builds verified
  Core, differential Update, plugins and Full archives.
- `pnpm build:desktop` builds into the current version's desktop directory.
- GitHub Actions runs deployment rollback tests on Linux. `scripts/deploy.py`
  is a Linux deployment tool and does not migrate or restore production data.
- Stable builds require `php scripts/build.php --release`, the full isolated
  database/HTTP gate and the existing production availability evidence gate.
- Preserve documented limitations. Passing syntax, unit or package checks does
  not establish production readiness. Mark GitHub releases as prereleases while
  the production gates remain incomplete, even with numeric version names.
- Keep runtime PHP in `app/`, public assets in `assets/` and the required legacy
  theme asset tree, operational scripts in `scripts/` and `tools/`, tests in
  `tests/`, and documentation in `docs/`.
- Commit all authorized source changes. Never commit credentials, `.env`,
  `config/database.php`, `config/deployment-release.php`, installation locks,
  production data, local backups, `storage/`, `node_modules/` or generated output.
- Preserve existing releases and installation data. Include pre-existing source
  changes only within the authorized task.

References: https://semver.org/ and https://www.conventionalcommits.org/en/v1.0.0/
