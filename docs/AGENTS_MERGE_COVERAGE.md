# AGENTS.md semantic merge — coverage and verification

Source documents: previous root AGENTS.md (42 lines) and proposed eight-section AGENTS.md (264 lines). The eight-section layout is preserved. This matrix maps every distinct legacy bullet and every new-policy section to the merged root policy.

| ID | Legacy rule (old line range) | Final section | Disposition |
|---|---|---|---|
| O01 | Accepted change, tests, docs and version form release unit (3–4) | §6 | Merged, retained |
| O02 | SemVer PATCH/MINOR/MAJOR (5–6) | §6 | Retained |
| O03 | Numeric versions, no RC, certification in reports, no rollover at 9 (6–8) | §6 | Explicitly retained |
| O04 | `php scripts/version.php <new-version>` and metadata synchronization, reject older/equal (9–11) | §6 | Expanded with verified exact fields |
| O05 | Conventional Commits and build from clean source (12–13) | §6 | Retained and scoped |
| O06 | Annotated tag on exact source commit after gates (14–15) | §6 | Retained, conditioned on approval |
| O07 | Immutable published tags and assets (16–17) | §6 | Retained |
| O08 | Exact Core/Full/Update and plugin output directories (18–21) | §6 | Explicitly retained, verified |
| O09 | `php scripts/build.php` local static/unit and package checks (22–23) | §6 | Retained, verified |
| O10 | `pnpm build:desktop` output (24) | §6 | Retained, verified |
| O11 | Linux rollback tests and deploy.py no data migration/restore (25–26) | §6 | Expanded with verified workflow |
| O12 | `php scripts/build.php --release` + isolated DB/HTTP + availability (27–28) | §5–6 | Retained |
| O13 | Local checks do not imply stable readiness; prerelease on incomplete gates (29–31) | §5–6 | Retained with owner authorization |
| O14 | Source tree app/assets/legacy/scripts/tools/tests/docs (32–34) | §3 | Retained and expanded |
| O15 | No credentials, .env, config/database.php, config/deployment-release.php, locks, data, backups, storage/, node_modules/, generated output (35–37) | §5–6 | Explicitly retained; vendor/ added |
| O16 | Preserve releases/installation data and exclude unrelated pre-existing changes (38–39) | §1, §6–7 | Retained |

| New policy area | Final section | Coverage |
|---|---|---|
| Authority, architecture, authorization and scope | §1 | Retained |
| Repository preflight, Graphify-8, skills and canonical documents | §2 | Retained |
| Engineering, security and financial invariants | §3 | Retained |
| Design system, RTL, responsive and accessibility | §4 | Retained |
| Test matrix, evidence, candidate gates | §5 | Retained and strengthened: synthetic-only test data |
| Branch/PR, versioning, plugins, artifacts and release controls | §6 | Retained and enriched with legacy commands |
| Updates, backup, rollback and data safety | §7 | Retained |
| Persian completion report and evidence | §8 | Retained |

## Verified against current default branch

- `scripts/version.php`: `version_compare` requires strictly newer; new RC rejected; updates `config/version.php`, `package.json` version/output, `manifest.json`, `config/settings.php`, `service-worker.js`. `assertBuildRevision` rejects a published tag assigned to a different commit.
- `scripts/artifact-paths.php`, `scripts/build-candidate-artifacts.php`, `scripts/build-candidate-plugin-artifacts.php`: exact versioned `bild/core/v<hyphenated-version>/{install,install-with-plugins,update}`, `bild/plugins/<name>/v<version>/`; `package.json` confirms desktop.
- `scripts/release-artifact-paths.php`: compatibility lookups under `bild/archive` and legacy `dist`.
- `.github/workflows/deploy.yml`: `python3 -m unittest discover -s tests/deployment -v`; deploy job excludes PR events and requires default branch + production environment.
- `scripts/deploy.py`: Linux `fcntl`, symlink switch, shared runtime paths, lock/journal, smoke, code rollback; no DB migrations or data restore.
- `.gitignore`: exclusions match policy, but ignore rules are not a substitute for a commit diff review.

## Remaining discrepancies / blockers

1. `docs/PROJECT_STRUCTURE.md` claims candidate packages in `bild/candidates/v<version>-<build-id>/`; current candidate builders actually use `bild/core/v<hyphenated-version>/` and `bild/plugins/`. Documentation and implementation differ. No runtime changes authorized in this PR.
2. `docs/PROJECT_STRUCTURE.md` reports 38 externally installed Codex skills; repository `.skills/` contents and the separate `PROMA-PAY-CODEX-SKILLS.md` source were not available for verification. Skill creation is deferred rather than invented.
3. No stable release, tag, production deployment, or Core version bump authorized for this review-only PR. If owner accepts governance change as a release unit, follow §6 version policy in a separately approved release step.
4. Full isolated DB/HTTP, E2E and production availability gates cannot be certified by documentation inspection. GitHub CI and PR checks must be reviewed before approval.

## Change boundaries

Only `AGENTS.md` and this documentation coverage report are intended. No application, database, deployment script, build script or workflow logic changes. Owner approval is required for merge and stable release.
