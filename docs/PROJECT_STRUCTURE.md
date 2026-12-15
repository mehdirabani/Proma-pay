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
skills/            Bundled development skills
bild/              Generated packages, grouped by type and version (ignored)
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

`pnpm build:desktop` writes the Electron package to `bild/desktop/`.
`php scripts/build.php --release` retains the stricter production release gate,
including its isolated database, HTTP and availability requirements. Local builds
are explicitly marked as candidates and do not certify database integration.

Existing `dist/` archives are preserved as read-only upgrade baselines. New
packages use `bild/`. `scripts/release-artifact-paths.php` resolves current and
historical archives in either location. The artifact subfolders remain `core/`,
`updates/` and `plugins/`; they are distinct from application source in `app/core/`.

`config/relocated-core-files.php` lists the 267 exact old/new application paths.
Packaging generates small compatibility entry points at the old paths. This
lets an older updater install the new layout without requiring an unsupported
retirement allowlist. Business logic exists once, under `app/`; the bridge files
only require those implementations. HTTP access to both private layouts is
blocked. Custom files outside the exact inventory remain untouched.

## Local data

`storage/`, `backups/`, `tmp/`, `.tmp/` and `output/` hold runtime data, backups,
scratch files and local QA evidence. `node_modules/` and `vendor/` are installed
dependencies. These directories, credentials, installation locks and generated
artifacts are excluded from source commits and distribution payloads.
QA evidence belongs in `output/qa/`; generated packages belong in `bild/`.

## Local skills

Run `powershell -File scripts/install-skills.ps1` to install the skills supplied
in this repository into your Codex skills directory. Existing identical skills
are preserved; a different installed version is never overwritten. A differing
project copy is installed as `proma-pay-<name>`. Nested bundles are discovered,
quoted YAML names are supported, and duplicate names are installed once.
Project guides without front matter receive installation metadata in the copied
version; their source files are preserved.
Installed skills become available automatically on the next conversation turn.

## Refactoring rules

- Application classes use PascalCase filenames matching their existing class names.
- Application directories use lowercase names. Plugin identifiers retain their
  published spelling because manifests, installed records and upgrades use them.
- Public URLs and database migrations remain compatible with installed instances.
- Runtime data, credentials, backups and generated packages never enter source commits.
- Each independently reviewable change uses a Conventional Commit.

Uncommitted deployment work present before this refactor is preserved separately.
