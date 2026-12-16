# Project structure

## Source layout

```text
app/
  controllers/     HTTP actions and access checks
  core/            Routing, authentication, persistence and plugin infrastructure
  helpers/         Shared application services and utility functions
  models/          Domain models, queries and financial calculations
  views/           Server-rendered PHP templates
api/               Public API entry points
assets/            Application CSS, JavaScript and images
config/            Version, settings, samples and exact relocation inventory
cron/              Scheduled entry points
database/          Installation schema and immutable migrations
electron/          Desktop shell
html/RTL/          Existing public theme assets; URLs remain stable
plugins/           Independently versioned extensions
scripts/           Build and installation orchestration
tools/             Packaging, verification and operational tools
tests/             Regression, domain, security and integration checks
docs/              Architecture and operational documentation
bild/              Generated packages, grouped by type and version (ignored)
  archive/         Historical release and upgrade baselines
  reports/         Local QA logs and artifact inventories
static-errors/     Public static HTTP error pages
storage/           Private runtime data and backups (ignored)
```

PHP class filenames retain PascalCase. Build and operational script filenames
use kebab-case. Older test filenames retain their version identifiers so their
regression history remains searchable. Published plugin names retain their case.

## Building and upgrading

Run `php scripts/build.php` (or `pnpm build`) with PHP, Node.js and the required
PHP extensions available on PATH. The command builds the WooCommerce fixture,
runs PHP lint and the static/unit gate, creates Core, differential Update, seven
plugin archives and a combined full installer, then verifies their manifests and
SHA-256 hashes. Packages go to `bild/candidates/v<version>-<build-id>/`.
`PROMA_CANDIDATE_BUILD_ID` optionally sets a unique immutable build suffix.

`pnpm build:desktop` writes the Electron package to `bild/core/v<hyphenated-version>/desktop/`.
`php scripts/build.php --release` retains the stricter production release gate,
including its isolated database, HTTP and availability requirements. Local builds
are explicitly marked as candidates and do not certify database integration.

Historical `dist/` archives have been moved into `bild/archive/`; the root-level
`dist/` directory has been removed. New packages use `bild/`.
`scripts/release-artifact-paths.php` resolves active packages, `bild/archive/`
and the old `dist/` location for compatibility. The artifact subfolders remain `core/`,
`updates/` and `plugins/`; they are distinct from application source in `app/core/`.

`config/relocated-core-files.php` lists the 267 exact old/new application paths.
Packaging generates small compatibility entry points at the old paths. This
lets an older updater install the new layout without requiring an unsupported
retirement allowlist. Business logic exists once, under `app/`; the bridge files
only require those implementations. HTTP access to both private layouts is
blocked. Custom files outside the exact inventory remain untouched.

## Local data

`storage/` holds runtime data and backups. Former root-level backup snapshots
are preserved in `storage/backups/legacy-root/`. `node_modules/` and `vendor/`
are standard installed dependencies. Credentials, installation locks, local data
and generated artifacts are excluded from source commits and distribution payloads.
QA evidence belongs in `bild/reports/`; generated packages belong in `bild/`.
Completed build worktrees, browser logs, caches and temporary QA clones have been
deleted. Root-level `tmp/`, `.tmp/`, `output/`, `.playwright-cli/`, `backups/`
and unrelated theme archives are no longer part of the working layout.

The installation guide and system requirements live in `docs/INSTALLATION.md`
and `docs/REQUIREMENTS.md`. Standalone presentation files and unused vendor demo
sources have been removed. The five runtime theme asset folders remain available
under `html/RTL/assets/` because application pages reference them.

## Local skills

The 38 project skills have already been installed in the user's external Codex
skills directory (`~/.codex/skills/`). Different project versions use the
`proma-pay-` prefix. Installed copies were verified before removing their bundled
source duplicates from this repository. The one-time installation script has
also been removed. Skills are development tools and are not runtime dependencies.

## Refactoring rules

- Application classes use PascalCase filenames matching their existing class names.
- Application directories use lowercase names. Plugin identifiers retain their
  published spelling because manifests, installed records and upgrades use them.
- Public URLs and database migrations remain compatible with installed instances.
- Runtime data, credentials, backups and generated packages never enter source commits.
- Each independently reviewable change uses a Conventional Commit.

Uncommitted deployment work present before this refactor is preserved separately.
