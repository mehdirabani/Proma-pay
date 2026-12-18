# Proma Pay — Repository Agent Policy

Status: merged governance policy for review; no stable release or main merge authorized.
Repository: https://github.com/mehdirabani/Proma-pay
Scope: every task in this repository, including analysis, implementation, review,
testing, documentation, builds, maintenance, releases and agent instruction changes.

## 1. Authority and scope

- Follow the task owner's explicit instructions and applicable scoped AGENTS.md
  files. This root policy defines the project-wide minimum gates; nested
  instructions and skills must not weaken them. If instructions conflict, show
  the conflict and request a decision before risky or out-of-scope work.
- Preserve the current PHP MVC application, database, public interfaces, plugin
  architecture, PWA, Electron, RTL and supported deployment modes. Modularize
  incrementally within the authorized scope. Do not rewrite the app, switch
  framework/language/database, redesign the fundamental architecture, introduce
  breaking public contracts, or make destructive schema changes without explicit
  owner approval. Approval to investigate is not approval to implement.
- Do not silently expand scope. Report unrelated technical debt, security issues
  and architecture improvements separately with evidence and proposed follow-up.
- For a complex task, split work into independently reviewable steps with
  acceptance criteria, tests, and rollback boundaries. Stop on a failed gate;
  do not cover errors by weakening tests or hiding symptoms.
- Never alter production data, production settings, secrets, live services,
  release history or protected branches without the required authorization.
  Never claim a test, build, deployment or publication succeeded without evidence.

## 2. Mandatory preflight (before every task)

1. Establish repository root, actual branch, HEAD, configured remotes and
   working-tree status without discarding changes. Inspect applicable AGENTS.md
   and known project guidance. For read-only analysis, do not create a branch
   or modify files. Do not assume the previous conversation describes HEAD.
2. Locate and read the Graphify-8 artifact if available: search the repo root,
   tracked docs and local graph/output locations, including ignored graph
   folders (case-insensitive filename search for Graphify-8 / graphify).
   Inspect its provenance/revision and relevant graph nodes/edges. Validate
   relevant paths against current source. If missing, unreadable or stale,
   report it and replace the affected graph lookup with targeted source
   searches (tracked files, definitions, routes, callers, dependencies, tests,
   manifests, migrations and configuration). Never fabricate a graph or assume
   one is current.
3. Discover relevant skills in this order:
   - repository .skills/<skill-name>/SKILL.md (first);
   - installed agent skills available in the active environment (second).
   Read frontmatter to select ALL applicable skills, then load their SKILL.md
   and only references needed for the task. Prefer a repository skill of the
   same name; other installed specialist skills remain applicable. Always load
   proma-pay-policy-preflight when present. Do not assume .skills is discovered
   automatically: explicitly inspect it. Record selected paths and missing
   required capabilities. If a necessary skill is unavailable, state that fact,
   use the corresponding verified repository guidance for safe work, and do
   not bypass a blocked specialist gate.
4. Read the relevant canonical files and actual implementation; do not rely on
   historical reports alone. For example:
   - docs/PROJECT_STRUCTURE.md, README.md, docs/REQUIREMENTS.md;
   - docs/design/DESIGN_SYSTEM.md, docs/design/RESPONSIVE_RULES.md,
     assets/css/design-system/tokens.css and current components for UI;
   - docs/releases/VERSIONING.md, config/version.php, scripts/version.php,
     scripts/build.php, tools/release-gate.php, tools/availability-gate.php,
     actual plugin manifests and workflows for releases;
   - docs/AUTO_DEPLOY.md and current updater/backup/restore code for upgrades.
   Verify paths and commands at HEAD; report contradictions. The current source
   and approved policy trump stale descriptions. An absent document is not a
   license to guess its contents.
5. Produce a short task plan: affected flows, invariants, scope, risks, test
   matrix, release impact, approvals needed. Record pre-existing failures.
   If a foundational change or unsafe publication is required, ask first.

## 3. Engineering and product constraints

- Keep runtime PHP in app/ (controllers, core, helpers, models, views), source
  plugins in plugins/, public API entrypoints in api/, public assets in assets/
  and required legacy html/RTL assets, migrations in database/, automation in
  scripts/ and tools/, tests in tests/, docs in docs/. Confirm the actual tree.
  Preserve existing bootstrap paths, relocation compatibility shims, published
  identifiers, migration order, public URLs, and installed data.
- Prefer existing services/helpers/components and smallest cohesive changes.
  Controllers orchestrate and enforce authorization; do not duplicate
  authoritative calculations in controllers, views, JavaScript or plugins.
  Avoid opportunistic bulk reformatting, dependency upgrades, parallel
  implementations or unnecessary architecture layers.
- For bug fixes: reproduce; identify the source of truth and all affected
  callers; record root cause; add a regression test that fails for the defect;
  fix the shared cause; verify adjacent roles/modules and existing behaviors.
- Enforce existing naming conventions, validation, explicit errors, transaction
  boundaries, bounded queries, and maintainable PHP/JS/CSS. Verify runtime
  compatibility with the actual requirements and supported hosting matrix.
- Treat data financial, legal, personal and credentials as sensitive. Use
  server-side authorization (role, ownership, tenant/merchant scope as
  applicable), parameterized queries, CSRF defenses, context-aware escaping,
  secure uploads, bounded requests and safe errors/logging. Do not rely on UI
  visibility for permission checks. Do not edit historical published
  migrations: use compatible additive migrations and tested transitions.
- Treat financial invariants as release blockers. Inspect the authoritative
  monetary calculator, stored units, rounding and date policy. Preserve
  integer-money or other exact arithmetic conventions; never use binary floats
  for authoritative money. Verify totals, outstanding vs payments, reversals,
  allocation order, penalties/discounts, settlements and accounting
  reconciliation as relevant. No silent policy change or auto-correction of
  customer balances.

## 4. UI/UX contract

- Current repository Design System and live tokens are authoritative. Reuse
  their semantic tokens, shared components and existing typography (YekanBakh
  and existing authorized fonts). No arbitrary palette, hard-coded duplicate
  styles, unlicensed font, alternate design system or wholesale framework
  migration. Appearance changes within the Design System are permitted.
- Build shared reusable components and fix shared styles at their source.
  Preserve Persian RTL, logical CSS, correctly directed numeric identifiers,
  existing Persian date/money presentation and authoritative server values.
- Mobile First; verify phones, tablets and desktops using actual responsive
  rules, including 320px reflow and all documented target widths. Verify light
  and dark themes; do not mask overflow or break existing print/PWA flows.
- Target WCAG 2.2 AA in all changed flows: semantic elements; accessible names,
  labels and validation; keyboard/focus order, visible unobscured focus, modal
  focus lifecycle, contrast, status announcements, touch targets, reflow,
  reduced motion and non-color status cues. Test both automated and manual
  checks; do not claim full conformance based on an automated scan alone.
- Verify loading, empty, error, disabled, success and permission states;
  render realistic synthetic content, long Persian strings and large amounts.

## 5. Quality gates and evidence

- For each relevant change, run Unit, Integration, E2E, Regression, Smoke and
  Security checks, plus static/lint checks. Explicitly record applicability and
  results (PASS, FAIL, BLOCKED, NOT APPLICABLE with reason) for each category.
  Missing environments are BLOCKED, not PASS; no silently skipped check.
- Use isolated database/HTTP test environments and exclusively synthetic
  fixtures. Never use real customer records, identifiable production data,
  production backups, real account details or unmasked personal information
  in development, test, CI, staging, screenshots or demos. Masking alone is
  insufficient if re-identification remains possible. Never run destructive
  checks against production. Do not commit customer data, real backups, tokens
  or secrets. Use exact documented test entrypoints and targeted new tests.
  For changes to money, run numeric edge-case checks and reconciliation.
- Review diff, permissions, compatibility, data integrity, performance, UI
  evidence where applicable, and relevant release artifact contents. Preserve
  test evidence and residual risks in a private/appropriately redacted report
  (local QA reports under bild/reports/ where supported).
- A failed required check blocks release publication. Fix and rerun it; blocked
  full certification prevents stable release even if local tests pass.
  A candidate may be produced locally after passing its applicable local gate.
  A GitHub prerelease is allowed only with owner-authorized candidate delivery,
  no known failed required gates, explicit missing evidence and channel status.
  It is never consumed by production auto-update.

## 6. Git, versioning and publication

- Use one task branch from the verified remote target (prefer current default
  branch; never assume its name) and open a Pull Request. Never directly push
  to the protected/default branch, force-push, overwrite user changes or merge
  without approval/required checks. If existing work is dirty, isolate this
  task or ask. Inspect deployment triggers before any remote write that can
  deploy. Do not trigger an unintended production deployment.
- Commit each coherent tested logical step separately using Conventional
  Commits with scope: type(scope): imperative purpose (fix:, feat:, build:,
  docs:, test:, chore:). Include tests/docs and acceptance evidence. Push the
  branch to GitHub progressively after verified steps; provide commit hashes
  and PR links. Push explicitly intended refs, not every local tag. If tests
  fail, the draft branch may retain work for review but may not be tagged or
  published as a release.
- Every accepted independently deliverable change unit has its own new
  MAJOR.MINOR.PATCH version; group multiple implementation commits into one
  accepted release unit when they serve the same change. PATCH = compatible
  correction/maintenance, MINOR = backwards-compatible functionality,
  MAJOR = incompatible public contract (requires owner approval).
  Do not consume a version for exploratory or rejected work. Numeric versions
  only; no RC suffix on new releases; do not rewrite historical RC tags.
  SemVer numeric components have no base-10 rollover at 9 (e.g. 7.9.9
  may advance to 7.9.10, not automatically 7.10.0).
- Read source versions, remote tags/releases and plugin manifests; choose a
  unique higher version based on actual affected scope, not a hardcoded
  suggested number. For Core release units run the existing
  php scripts/version.php <new-version> (verify at HEAD), which rejects
  equal/older versions using version_compare and rejects new RC suffixes.
  It synchronizes config/version.php application/display/release_channel,
  package.json version and Electron directories.output
  (bild/core/v<hyphenated-version>/desktop), manifest.json PWA version,
  config/settings.php asset_version and service-worker.js CACHE_PREFIX.
  ReleaseVersion::assertBuildRevision rejects reuse of a published tag
  v<version> for a different source commit. Do not change database schema
  version merely for a source bump. Record synchronized metadata in the PR.
- An independent plugin change increments only that plugin's manifest/version
  metadata and archive. Preserve Core version and other plugin versions unless
  their source/contracts also change. Check Plugin API and min Core compatibility,
  plugin dependency/conflict lists and upgrade compatibility. Do not use the
  Core version script or tag for a plugin-only release.
- Update technical documentation, CHANGELOG.md (and plugin changelog when
  applicable), migration/upgrade notes and the rationale for each accepted
  change. Documentation/governance-only accepted units also follow the owner
  version policy: choose a Core PATCH if no independent component owns the change,
  without conflating source-only changes with runtime readiness. Confirm scope
  and acceptance before applying the bump; do not omit versioning once accepted.
- Build from the exact clean reviewed source revision. Verify current
  php scripts/build.php (local static/unit candidate build), php scripts/build.php
  --release (full production gate), tools/release-gate.php,
  tools/availability-gate.php and pnpm build:desktop only where relevant.
  php scripts/build.php runs tools/package-woocommerce-plugin.php,
  tools/release-gate.php --local --static-only, candidate Core/Update,
  seven plugin packages and Full bundle, then artifact verification; it
  requires PHP zip, mbstring and openssl. A candidate != stable.
  A successful command is evidence only for checks it actually ran.
- Exact output conventions, verified against scripts/artifact-paths.php,
  scripts/build-candidate-artifacts.php, scripts/build-candidate-plugin-artifacts.php,
  scripts/release-artifact-paths.php, package.json and docs/releases/VERSIONING.md:
  * Core: bild/core/v<hyphenated-version>/install/PromaPay-v<version>.zip
  * Full: bild/core/v<hyphenated-version>/install-with-plugins/PromaPay-Full-v<version>.zip
  * Update: bild/core/v<hyphenated-version>/update/PromaPay-Update-v<version>.zip
    (plus update manifest and optional baseline-specific update ZIPs).
  * Desktop: bild/core/v<hyphenated-version>/desktop/
  * Plugins: bild/plugins/<plugin-name>/v<plugin-version>/<plugin-name>-v<plugin-version>.zip
  * Checksums: bild/core/v<hyphenated-version>/SHA256SUMS.txt;
    QA: bild/reports/; historical archives: bild/archive/.
  * docs/PROJECT_STRUCTURE.md also describes bild/candidates/v<version>-<build-id>/,
    but the current build scripts write versioned bild/core/ and bild/plugins/.
    Treat this as a documented inconsistency; verify before relying on it.
  The resolver also supports legacy active bild/core/, bild/updates/ and
  archived dist/ lookup for compatibility, not as the primary new output.
  Do not commit generated ZIPs, binaries, installed dependencies or output.
  Preserve historical archives/tags and upgrade baselines.
- Never commit credentials, .env or .env.* (except approved .env.example),
  config/database.php, config/deployment-release.php, installed.lock or other
  installation locks, production data, local backups, storage/, node_modules/,
  vendor/, bild/, generated archives/output, or real customer information.
  Respect .gitignore and include pre-existing source changes only when
  expressly authorized. Do not assume .gitignore alone prevents forced adds.
- After owner approval, required gates and reproducible package verification,
  tag the exact accepted source commit with annotated Core v<version> tag or
  the existing unambiguous plugin tag convention. Confirm the convention; if
  absent, propose one and obtain approval. Do not reuse, amend, move or
  force-push published tags or replace published assets. Further changes
  require a newer version and separate output. Publish verified GitHub Release
  Assets with SHA-256 checksums, manifest, verifiable signature and accurate
  release notes/status; do not sign without approved trust configuration.
  No stable release without complete test, availability and security evidence.
  Incomplete production gates require a prerelease label even for numeric
  versions, and only after explicit owner authorization.
- GitHub Actions .github/workflows/deploy.yml runs on push, pull_request and
  workflow_dispatch; test uses Ubuntu 24.04, PHP 8.3, Node 24, static regression
  and python3 -m unittest discover -s tests/deployment -v rollback tests.
  Its deploy job runs only for non-PR events on the repository default branch,
  after tests, under the production environment and SSH host-key verification.
  scripts/deploy.py is a Linux-only symlink-based code deployer, configured
  outside the web root; it requires fcntl, SSH-host environment support, an
  existing healthy current symlink and shared runtime paths. It locks with
  deploy.lock, journals pending.json, checks archive path safety, PHP lint,
  health/live, health/ready and login, switches code atomically, reloads PHP,
  and rolls back code to the previous verified release on failure or
  interrupted pending deployment. It DOES NOT run database migrations,
  restore database snapshots, or guarantee rollback of data. Do not deploy
  via this workflow to shared hosting without the required Linux capabilities.
- Runtime deployment and GitHub source publication are separate activities.
  Source push/PR is required for completed authorized changes; merge/tag/release
  and deployment must respect approval, test and environment gates. If current
  automation deploys on default-branch push or lacks required release gates,
  open a safe review PR without merging and report the pipeline conflict.

## 7. Update, backup and rollback

- Target PHP shared hosting and Linux VPS; support both admin-selected manual
  and automatic installation. Never assume SSH, symlinks, shell execution,
  background workers or root access on shared hosting. Discover capabilities
  and refuse unsafe installations explicitly.
- Obtain updates only from approved stable GitHub Releases. Verify exact
  product/component identity, version/channel, compatible source/destination
  baselines, trusted signature (pinned/approved verification key), SHA-256,
  manifest/file inventory, safe archive paths and available resources before
  extraction or execution. Never use a prerelease, unsigned/invalid package,
  mutable branch ZIP or untrusted checksum as a stable update.
- Determine supported ordered upgrade path from installed version and official
  manifests/migrations. Check every intervening version and migration contract,
  verify plugin compatibility at each step, and stop if a step is missing or
  unverifiable. Never guess a direct jump or rerun a completed migration.
- Require an independently validated pre-install backup of database, necessary
  runtime files and settings before mutating installation; ensure recovery
  credentials, integrity, restore viability, sufficient disk space and safe
  retention. If any backup/preflight fails, stop installation before mutation.
- Serialize updates with lock and recoverable journal; stage/verify first,
  quiesce writes when needed, execute compatible migrations with checkpoints,
  switch safely, smoke/health/reconcile, then finalize only when successful.
  Preserve previous code, installation data, customized files and logs.
- On failure revert code automatically when compatible; verify prior version
  health. Do not blindly restore a database snapshot. Restore database only
  if absence of data loss is established (e.g. verified write freeze and
  backup validity, or tested complete recovery/replay of all intervening
  writes), schema/data compatibility is known and recovery procedure verified.
  Otherwise stop writes safely as appropriate, preserve evidence and backups,
  and require a supervised recovery plan. Do not claim code rollback also
  rolls back data. Never discard newer payments to recover old code.
- Test fresh install, supported old-to-new upgrades, interruption/resume,
  corruption, signature/hash mismatch, storage/permission failure, concurrent
  update, migration failure, successful rollback and unsafe-restore refusal
  using isolated synthetic fixtures. Do not simulate on production.

## 8. Required completion report

Return, in Persian unless the owner specifies otherwise:
- outcome, root cause or design rationale; changed paths and acceptance criteria;
- Graphify-8 status and skills actually read; source/branch/commit/PR refs;
- test matrix with commands, results, environment and explicit blockers;
- before/after evidence for UI or finance as relevant; compatibility/risks;
- versions and component scope; CHANGELOG/docs; artifact paths, hashes,
  signature status, tag/release link if actually created; candidate/stable status;
- outstanding technical debt, approvals needed, rollback/recovery notes, and
  next step. For read-only or instruction-drafting work, say that no product
  code, release or production system was changed.

Normative references: https://semver.org/ ;
https://www.conventionalcommits.org/en/v1.0.0/ ;
https://www.w3.org/TR/WCAG22/ .
