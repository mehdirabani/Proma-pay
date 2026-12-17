# Readiness: 7.2.1

The production build entry point explicitly requires availability evidence,
regardless of numeric naming or candidate metadata. Both build modes share the
versioned Core/install, Core/full installer, update and independent plugin layout.
Missing availability evidence must stop `php scripts/build.php --release`.

This delivery preserves the outstanding database/HTTP acceptance limitations
documented in `FINAL-AUDIT-V7.1.1.md`. The complete integration suite has not been
rerun after the fresh-install schema correction. Production availability evidence
has not been supplied. Numeric naming is not production certification.

Post-build `RELEASE_READINESS.json` records source revision, completed checks and
the Linux CI result. Desktop installers are unsigned. The Partnership Ledger
plugin retains its existing alpha version and its documented limitations.
