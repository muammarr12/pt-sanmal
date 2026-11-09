# Dashboard Informational Icon Consistency — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Apply the approved neutral informational-icon treatment consistently to Admin and Employee dashboards while preserving semantic status and action colors.

**Architecture:** Both dashboards share `resources/views/pages/dashboard.blade.php`. Reuse existing theme-aware Tailwind tokens (`text-sanmal-icon-neutral`, `bg-sanmal-icon-surface`, and `text-sanmal-warning-text`); do not add CSS or a new abstraction.

**Tech Stack:** Laravel 13, Blade, Tailwind CSS 4, Pest 5, GitHub Actions.

**Spec:** `docs/superpowers/specs/2026-11-09-ui-interaction-standardization-design.md`, section “Approved Follow-up Design — Consistent Informational Dashboard Icons”.

## Global Constraints

- Informational/decorative icons use `text-sanmal-icon-neutral` and `bg-sanmal-icon-surface` where a dedicated surface is appropriate.
- Status icons retain semantic colors; the Admin review warning uses `text-sanmal-warning-text`.
- Action icons retain their button/control color, including the Employee attendance shortcut and quick-access buttons.
- Preserve icon names, sizes, wrapper dimensions, spacing, layout, navigation, behavior, and Light/Dark support.
- Modify only the shared dashboard Blade view and its focused regression test.
- Follow TDD: add a focused failing test, observe RED in PR Actions, implement the minimum change, then observe GREEN.

## Review Focus

1. Employee attendance shortcut must remain an action-colored icon, not be swept into neutral decoration.
2. Admin “Catatan perlu ditinjau” must remain semantically warning-colored.
3. Employee quick-access button icons remain interaction-colored because they are part of controls.
4. Existing neutral Employee section-heading icons must not regress.
5. Both role dashboards must remain covered even though they share one Blade view.

---

### Task 1: Standardize dashboard informational icon colors

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php`
- Test: `tests/Feature/DesignTokensTest.php`

**Interfaces:**
- Consumes existing semantic tokens: `text-sanmal-icon-neutral`, `bg-sanmal-icon-surface`, `text-sanmal-warning-text`.
- Produces a consistent view-level treatment: neutral informational icons, semantic warning icon, and unchanged action icons.

- [x] **Step 1: Add the failing regression test.** Add `informational dashboard icons use neutral tokens while status and action icons keep semantic colors` to `DesignTokensTest.php`. Assert the shared dashboard contains eight neutral icon-container pairs (the four existing Employee section icons plus Admin queue/activity and Employee activity icons), the review warning uses `bg-sanmal-icon-surface text-sanmal-warning-text`, and the attendance shortcut retains its existing brand/action color class.
- [x] **Step 2: Run the test to verify RED.** Run `php artisan test tests/Feature/DesignTokensTest.php --filter="informational dashboard icons"`. Expected: fail because only the four existing section icons currently use the neutral pair.
- [x] **Step 3: Implement the minimum Blade class changes.** Convert the two informational Admin queue wrappers, Admin recent-attendance row wrapper, and Employee recent-activity row wrapper to `bg-sanmal-icon-surface text-sanmal-icon-neutral`. Give the Admin review-warning wrapper `bg-sanmal-icon-surface text-sanmal-warning-text`. Leave the attendance shortcut and quick-access button icons unchanged.
- [x] **Step 4: Verify GREEN.** Run `php artisan test tests/Feature/DesignTokensTest.php`. Expected: all DesignTokensTest cases pass.
- [x] **Step 5: Commit the implementation.** Commit message: `style(dashboard): standardize informational icon colors`.

### Task 2: Final verification and evidence

**Files:**
- Update: `docs/superpowers/progress/2026-11-09-ui-interaction-standardization.md`

- [x] Run the focused dashboard and DesignTokens tests in PR Actions.
- [x] Confirm Composer setup/build, Pint for changed PHP/Blade, targeted PHPStan, and focused attendance tests pass where configured.
- [x] Inspect the full MariaDB suite and separate the two already-known DashboardTest baseline failures from regressions.
- [x] Record RED/GREEN run IDs, implementation commit, full-suite result, and browser QA limitation in the progress ledger.
- [x] Keep PR #32 draft/open and unmerged.

## Execution constraints and ruling

- This session has GitHub connector access only; it exposes no local checkout, shell, or Git worktree. Use sequential commits on `feature/ui-interaction-standardization` and PR-triggered GitHub Actions as the executable feedback loop.
- Ruling: remote feature branch is the available isolated workspace — a local worktree cannot be created here; CI provides real test/build evidence but slower feedback and no interactive browser QA.
- Do not claim browser visual QA unless a browser runtime is actually available.


## Execution result

- RED: Actions run [#42612603478](https://github.com/leonsmith128/pt-sanmal/actions/runs/42612603478), test commit `3168de8`. The new icon contract failed because the Admin review warning had no semantic warning token; 476 passed, 3 failed (the expected new regression plus two known DashboardTest baseline failures), 1 skipped.
- Implementation: `67551ae` updated the four informational icon wrappers and the review warning wrapper; the Employee attendance shortcut and quick-access action icons were preserved.
- GREEN: Actions run [#42612982688](https://github.com/leonsmith128/pt-sanmal/actions/runs/42612982688) on implementation head `67551ae`. The new DesignTokensTest passed; 477 passed, 2 known DashboardTest baseline failures, 1 skipped. Composer setup/build, Pint, targeted PHPStan, and focused attendance tests passed. SQLite was skipped due to the two MariaDB baseline failures.
- Browser visual QA was unavailable in this connector-only session and is not claimed.
- PR #32 remains draft/open and unmerged.

## Final owner QA and handoff — 2026-11-09

- Owner confirmed Light Mode and Dark Mode color QA is safe for the dashboard icon standardization: Admin and Employee informational icons, the semantic review warning, and preserved action icons.
- Final-head CI run [#42613300617](https://github.com/leonsmith128/pt-sanmal/actions/runs/42613300617) on docs head `2b8b369`: build/setup, Pint, targeted PHPStan, focused attendance lifecycle tests, and the new DesignTokensTest passed. MariaDB: 477 passed, 2 known DashboardTest baseline failures, 1 skipped; SQLite skipped after MariaDB failure.
- The two remaining failures are the known Employee dashboard assertions for “Informasi” and “Durasi kerja hari ini”; they are unrelated to the icon-color changes.
- Owner visual sign-off is scoped to Light/Dark icon colors. It does not claim full keyboard, focus-return, screen-reader, or all-interaction browser QA for PR #32.
- PR #32 is stacked on PR #31: PR #31 targets `feature/ui-redesign`; PR #32 currently targets `feature/admin-attendance-monitoring`. Recommended sequence: merge PR #31, then retarget PR #32 to `feature/ui-redesign`, review the resulting diff, and merge PR #32.
- Final review was self-review; no independent reviewer tool was available and no GitHub review threads/submissions existed at the time of inspection.
- PR #32 remains Draft/Open and unmerged. The merge decision and action remain with the owner.
