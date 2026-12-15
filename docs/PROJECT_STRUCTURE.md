# Project structure

## Local skills

Run `powershell -File scripts/install-skills.ps1` to install the skills supplied
in this repository into your Codex skills directory. Existing identical skills
are preserved; a different installed version is never overwritten. The bundled
Graphify skill occurs twice upstream and is installed once as `graphify`.
Installed skills become available automatically on the next conversation turn.

## Refactoring rules

- Application classes use PascalCase filenames matching their existing class names.
- Application directories use lowercase names. Plugin identifiers retain their
  published spelling because manifests, installed records and upgrades use them.
- Public URLs and database migrations remain compatible with installed instances.
- Runtime data, credentials, backups and generated packages never enter source commits.
- Each independently reviewable change uses a Conventional Commit.

Uncommitted deployment work present before this refactor is preserved separately.
