# SanMal Nimbus One cPanel ZIP Deployment Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Produce and verify a self-contained Laravel release ZIP that can be uploaded and extracted through cPanel on DomaiNesia Nimbus One without host-side Node.js, npm, Vite, Git, SSH, or Composer.

**Architecture:** Build assets and production PHP dependencies on a developer/CI machine, then assemble a deterministic ZIP with Laravel application files and `vendor/` outside the public document root and only the public entry point/assets in the configured document root. Keep provider-specific layout, PHP/extension, cron, database, and migration assumptions behind a readiness gate; do not expose source or secrets to the web root.

**Tech Stack:** Laravel 13, PHP ^8.3, Composer 2, Vite Plus build, Node 22 for build only, cPanel File Manager ZIP upload/extraction, PHP ZipArchive for package verification.

**Spec:** `docs/superpowers/specs/2026-11-11-ui-foundation-standardization-design.md`

## Global Constraints

- Production target is mandatory: DomaiNesia Nimbus One shared hosting managed through cPanel.
- Release workflow: build outside production, create ZIP, upload ZIP through cPanel, and extract through cPanel.
- Release ZIP includes Laravel source, production `vendor/`, compiled frontend assets, Vite manifest, and required runtime files.
- Release ZIP excludes `.env`, secrets, local caches, test artifacts, and development dependencies.
- Keep `vendor/`, `.env`, application source, and private storage outside the public document root.
- Production requests/startup/deployment do not require Node.js, npm, Vite, SSH, Git, or host-side Composer.
- Node.js is allowed on developer/CI machines for the one-time asset build.
- Current PHP requirement is `^8.3`; exact Nimbus One PHP minor version and required extensions must be confirmed before deployment.
- Do not assume SSH, Composer, Git, cron, symlink support, CLI migration access, or Laravel 13 compatibility on Nimbus One.
- Do not execute production migrations through an unauthenticated/public web route.
- The release package must not contain an environment-specific cached config or credentials from the build machine.
- Deployment remains blocked until document-root layout, PHP/extensions, database, writable paths, cron/migration strategy, storage, and resource limits are verified with the provider/account owner.

## Review Focus

- Archive extraction path: application source and `vendor/` never become publicly reachable, including through direct URL traversal or a misconfigured document root.
- Missing or wrong PHP minor version/extension: release is blocked before upload rather than failing at runtime.
- Missing `.env` or production secrets in the build environment: ZIP remains free of secrets and config cache remains environment-neutral.
- No SSH/Composer access and uncertain cron/CLI support: migration, cache, and scheduler procedures are not silently assumed.
- Tight 512 MB memory / 2 GB disk / upload limits: package size, extraction headroom, runtime memory, logs, uploads, and backups are checked against the actual account limits.

---

### Task 1: Establish the Nimbus One compatibility and document-root go/no-go gate

**Files:**
- Create: `docs/deployment/NIMBUS-ONE-READINESS.md`
- Inspect: `composer.json`, `composer.lock`, `config/*.php`, `bootstrap/app.php`, `public/.htaccess`, `public/index.php`, storage usage, scheduled commands, queue configuration, and `.env.example`

**Interfaces:**
- Consumes: current application runtime requirements and provider/account evidence.
- Produces: a readiness matrix with status `verified`, `blocked`, or `owner/provider confirmation required`; no deployment is authorized by assumption.

- [ ] **Step 1: Record application runtime requirements** — PHP version floor, extensions used by locked production packages, database driver/version, writable directories, session/cache/queue drivers, public/private file storage, scheduled commands, and upload/memory requirements.
- [ ] **Step 2: Confirm Nimbus One facts with provider/account owner** — exact PHP 8.3+ selector, all required extensions, MySQL/MariaDB version and database access, cPanel File Manager ZIP extraction, domain document-root configuration, cron and PHP CLI availability, symlink behavior, upload/extract limits, memory/disk/inode limits, and backup facilities.
- [ ] **Step 3: Decide the public/private directory layout** — choose either a domain document root pointed at Laravel's `public/` directory, or a cPanel-compatible split with application root outside `public_html` and a minimal `public_html` containing only public files plus a reviewed `index.php` path adapter. Record the selected layout and exact extraction destinations.
- [ ] **Step 4: Decide migration and maintenance operations** — document a safe one-time migration mechanism supported by the account (CLI/cron if confirmed, or another owner-approved operational procedure). If no safe mechanism exists, mark deployment blocked; do not add a public migration endpoint.
- [ ] **Step 5: Verify resource fit** — measure a representative release ZIP, extracted footprint, database/storage growth, PHP memory peak, upload size, and backup headroom against the actual plan limits.
- [ ] **Step 6: Review and commit the readiness matrix** — no production deployment step proceeds while any critical runtime or security row remains unverified.

### Task 2: Build a deterministic production release staging directory

**Files:**
- Create: `scripts/build-release.sh`
- Create: `tests/Feature/Deployment/ReleasePackageTest.php`
- Inspect: `composer.json`, `composer.lock`, `package.json`, the existing Vite manifest contract, `public/index.php`, and `.htaccess`

**Interfaces:**
- Consumes: repository checkout, Composer lockfile, existing frontend build pipeline, and an output path argument.
- Produces: a clean staging directory containing production PHP dependencies and built public assets; it must not modify the developer's working `vendor/` or require production credentials.

- [ ] **Step 1: Define the build script interface** — `bash scripts/build-release.sh <output-zip-path>`. Fail non-zero if the output path is missing, the working tree contains tracked/untracked source changes that would make the release ambiguous, required lockfiles are missing, or build prerequisites are unavailable.
- [ ] **Step 2: Add failing package tests** named `release_archive_contains_runtime_files_and_production_vendor`, `release_archive_contains_compiled_vite_manifest_and_assets`, `release_archive_excludes_environment_secrets_and_development_artifacts`, and `release_archive_keeps_private_application_files_outside_public_root`.
- [ ] **Step 3: Run the focused package test** — `php artisan test tests/Feature/Deployment/ReleasePackageTest.php`. Expected: FAIL before the package builder exists.
- [ ] **Step 4: Implement clean staging** — run the existing `npm run build` from the clean checkout using the installed development build toolchain; create an isolated temporary staging directory and install Composer dependencies there from `composer.lock` with `--no-dev --prefer-dist --optimize-autoloader --no-interaction`; include production `vendor/`, Laravel runtime source, `public/build/manifest.json`, compiled assets, required bootstrap/config/routes/resources files, and the selected public/private layout from Task 1.
- [ ] **Step 5: Exclude unsafe and unnecessary files** — never copy `.env`, credentials, local config cache, test results, node_modules, development dependencies, local logs, local sessions, or developer-specific storage contents. Do not create an environment-specific `bootstrap/cache/config.php`; retain only required writable directory structure and safe placeholder files.
- [ ] **Step 6: Add archive inspection** — use PHP `ZipArchive` in the focused test to inspect entry paths and assert the expected runtime files, `vendor/autoload.php`, Vite manifest/assets, no `.env`/secret files, no `node_modules`, and no application source/`vendor/` beneath the public document root.
- [ ] **Step 7: Run package tests and inspect the archive** — `php artisan test tests/Feature/Deployment/ReleasePackageTest.php`; then build a release ZIP and list its entries. Expected: all assertions pass and output is deterministic for the same source/lockfiles.
- [ ] **Step 8: Commit** — `git add scripts/build-release.sh tests/Feature/Deployment/ReleasePackageTest.php && git commit -m "build: package self-contained Laravel release ZIP"`

### Task 3: Verify cPanel extraction layout and runtime boot without Node or Composer

**Files:**
- Modify: `tests/Feature/Deployment/ReleasePackageTest.php`
- Create: `tests/Feature/Deployment/ReleaseBootTest.php`
- Modify only if required by Task 1: release staging layout and public entry point adapter
- Document: `docs/deployment/NIMBUS-ONE-READINESS.md`

**Interfaces:**
- Consumes: release ZIP layout and verified cPanel extraction destinations from Tasks 1–2.
- Produces: a testable release layout whose public entry point boots Laravel using only PHP and prebuilt assets.

- [ ] **Step 1: Add failing extraction-layout tests** — extract the generated ZIP into a temporary directory matching the chosen cPanel layout; assert the public document root contains only public files and the reviewed entry point, while source, `vendor/`, `.env`, and private storage remain outside it.
- [ ] **Step 2: Add a boot smoke test** — boot the staged app with a test-provided environment and local test database; assert the application resolves the production autoloader and Vite manifest without a Vite dev-server URL.
- [ ] **Step 3: Run focused tests** — `php artisan test tests/Feature/Deployment/ReleasePackageTest.php tests/Feature/Deployment/ReleaseBootTest.php`. Expected: FAIL until extraction paths and boot contract are implemented.
- [ ] **Step 4: Implement only the selected layout adapter** — if cPanel supports changing document root, point it to the staged Laravel `public/`; otherwise use a minimal public entry point that resolves the private application root via a fixed relative path. Never copy private files into `public_html`.
- [ ] **Step 5: Verify no production Node/Composer dependency** — run smoke checks with Node/npm unavailable and without Composer invocation; assert the built app uses local compiled assets and `vendor/autoload.php`.
- [ ] **Step 6: Commit** — `git add tests/Feature/Deployment && git add <layout-files> && git commit -m "test: verify cPanel release extraction and boot"`

### Task 4: Write the cPanel upload, extraction, configuration, and rollback runbook

**Files:**
- Create: `docs/deployment/NIMBUS-ONE-CPANEL.md`
- Modify: `docs/deployment/NIMBUS-ONE-READINESS.md`
- Modify: `docs/README.md` only if it exists on the implementation branch

**Interfaces:**
- Consumes: verified archive layout, provider readiness matrix, and app configuration requirements.
- Produces: a repeatable cPanel-only release procedure and rollback checklist with no undocumented shell/SSH/Composer assumption.

- [ ] **Step 1: Document pre-upload checks** — release commit, ZIP checksum/size, database backup, available disk/inodes, PHP version/extensions, environment values prepared by owner, and maintenance window.
- [ ] **Step 2: Document upload and extraction** — exact cPanel directories, upload/extract sequence, public document-root mapping, file permissions, and how to keep previous release available for rollback. Never instruct users to extract the application root into the public document root.
- [ ] **Step 3: Document environment and writable paths** — create/update `.env` manually through cPanel without committing it; set production app key/URL/locale/debug/database/session/cache/mail values; ensure storage and bootstrap cache paths are writable; explain storage access based on the verified private/public file strategy.
- [ ] **Step 4: Document database and scheduled work** — use only the migration/scheduler/queue method verified in Task 1. State explicitly if queue workers are unsupported and whether the app can safely run with the selected sync/database strategy. Never imply a migration ran merely because files were extracted.
- [ ] **Step 5: Document smoke test and rollback** — login, role authorization, representative Admin/Employee read paths, upload/private file access, mail/notifications if enabled, logs, and rollback to the previous release plus database restore conditions.
- [ ] **Step 6: Review the runbook against the actual account** — walk through the steps in staging or a non-production cPanel account. Mark any unverified operation as a blocker, not a completed step.
- [ ] **Step 7: Commit** — `git add docs/deployment && git commit -m "docs: add Nimbus One cPanel deployment runbook"`

### Task 5: Release candidate verification and deployment go/no-go

**Files:**
- Verify: `scripts/build-release.sh`
- Verify: `tests/Feature/Deployment/ReleasePackageTest.php`
- Verify: `tests/Feature/Deployment/ReleaseBootTest.php`
- Update: `docs/deployment/NIMBUS-ONE-READINESS.md` and `docs/deployment/NIMBUS-ONE-CPANEL.md`

**Interfaces:**
- Consumes: candidate ZIP, provider confirmation, and runbook.
- Produces: a verified release candidate or an explicit deployment-blocked report.

- [ ] **Step 1: Build from a clean checkout** — run `bash scripts/build-release.sh ../release-artifacts/sanmal-cpanel-release.zip`. Expected: successful ZIP plus recorded source commit, archive size, and checksum.
- [ ] **Step 2: Run automated verification** — `php artisan test tests/Feature/Deployment`, `php artisan test`, and `npm run build`. Expected: deployment tests and application suite pass; report any pre-existing baseline failures separately.
- [ ] **Step 3: Verify cPanel-only extraction in staging** — upload and extract the ZIP through cPanel, configure only the verified environment values, and smoke test with no SSH, Git, host-side Composer, Node, npm, or Vite process.
- [ ] **Step 4: Confirm security boundaries** — directly request likely sensitive paths and verify `.env`, `vendor/`, `app/`, `storage/`, and source files are not publicly served.
- [ ] **Step 5: Record the go/no-go decision** — mark deployment ready only when every critical provider/account gate is verified. Otherwise record the exact blocker and keep the production deployment unperformed.
- [ ] **Step 6: Commit the evidence** — update both deployment docs with actual results, then commit the release verification record.
