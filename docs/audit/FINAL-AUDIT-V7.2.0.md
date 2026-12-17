# Readiness: 7.2.0

This version incorporates the deployment workflow, versioned distribution layout and SemVer release policy.
Its verified build records the exact source commit, local gate status and payload
checksums. Deployment recovery tests are executed by GitHub Actions on Linux.

The previous full database/HTTP acceptance run and production availability
limitations remain documented in `docs/audit/FINAL-AUDIT-V7.1.1.md`. The targeted
fresh-install schema and admin-login fix is included. This version does not claim that
the outstanding full integration suite or production availability gate passed.

Source-matched post-build readiness evidence can be supplied through
`PROMA_READINESS_FILE`. Previous release artifacts and tags are preserved;
each new version has separate archives and desktop output.
