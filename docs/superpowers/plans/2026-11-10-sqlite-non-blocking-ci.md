# SQLite Non-Blocking CI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Keep SQLite compatibility tests visible in GitHub Actions without allowing SQLite failures to block PR checks; MariaDB remains the required CI database.

**Architecture:** Preserve the existing MariaDB service, environment, and blocking test steps. Keep the SQLite suite running independently after application setup, but mark only that step `continue-on-error: true`.

**Tech Stack:** GitHub Actions, YAML, Laravel test runner.

**Spec:** Decision approved in the 10 Nov 2026 SanMal project conversation: MariaDB is production and blocking CI; SQLite is diagnostic/non-blocking.

## Global Constraints

- MariaDB 11 remains the primary CI database.
- All MariaDB test and quality steps retain their current blocking behavior.
- SQLite remains visible as a separate test step and runs after successful application setup, even if MariaDB tests fail.
- Do not change Laravel database defaults, production configuration, or local test behavior.

## Review Focus

- MariaDB test failure: must still fail the CI job.
- SQLite test failure: must be reported as a failed step but must not fail the CI job.
- Application setup failure: SQLite must not run.
- Workflow cancellation: SQLite must not run after cancellation.

---

### Task 1: Make SQLite diagnostic-only in CI

**Files:**
- Modify: `.github/workflows/tests.yml`

**Interfaces:**
- Consumes: existing `setup_application` step outcome and MariaDB CI job.
- Produces: a visible SQLite test step with non-blocking failure semantics.

- [ ] **Step 1: Preserve the existing SQLite execution condition** so the suite runs after setup succeeds, even when MariaDB tests fail, and does not run after cancellation.
- [ ] **Step 2: Add `continue-on-error: true` only to the SQLite step.**
- [ ] **Step 3: Verify the workflow diff** confirms no MariaDB or other quality gate was made non-blocking.
- [ ] **Step 4: Commit the workflow and plan** to `feature/admin-attendance-monitoring`.
- [ ] **Step 5: Verify the new GitHub Actions run**: MariaDB remains required; SQLite result remains visible and its failure does not fail the job.
