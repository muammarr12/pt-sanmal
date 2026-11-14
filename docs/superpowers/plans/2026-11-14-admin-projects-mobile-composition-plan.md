# Admin Projects Mobile Composition Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Refine `/admin/projects` card composition and mobile filter alignment while preserving all existing business and navigation behavior.

**Architecture:** Reuse `x-ui.metadata-item` with its existing root/label/value class API for horizontal label/value rows. Adjust only the Admin project page composition and the existing `x-admin.filter-panel` mobile trigger ordering; do not add a new component or token.

**Tech Stack:** Laravel 13 Blade, Pest 5, Tailwind CSS 4, Flux UI, Alpine.js.

**Spec:** `docs/superpowers/specs/2026-11-14-admin-projects-mobile-composition-design.md`

## Global Constraints

- Keep the existing branch `feature/admin-project-filter-refinement`; do not create another branch/worktree.
- Preserve query logic, GET field names, URL state, pagination, authorization, CRUD, attendance records, and project lifecycle behavior.
- Preserve Light/Dark semantic tokens, existing shared components, focus styles, and the 44px mobile Edit touch target.
- Do not add dependencies or alter global design tokens.
- Do not claim tests, Pint, build, or browser checks passed unless actually executed.

## Review Focus

- Long Client/Site values at 360px: must wrap within the value column without horizontal overflow.
- Long project names beside status badges: title wraps and status can move to a separate right-aligned row.
- Narrow card widths: label column remains readable and value column remains flexible.
- Mobile filter count: appears before the Filter trigger, with Filter at inline-end.
- Native details disclosure: retains keyboard focus and all period/site detail content.

## Task 1: Refine project card composition and mobile filter alignment

**Files:**
- Modify: `resources/views/pages/admin/projects/index.blade.php`
- Modify: `resources/views/components/admin/filter-panel.blade.php`
- Test: `tests/Feature/AdminProjectTest.php`
- Test: `tests/Feature/ReportUiComponentsTest.php`

**Interfaces:**
- Consumes: existing `x-ui.metadata-item` props `class`, `label-class`, and `value-class`; existing `x-admin.filter-panel` summary property.
- Produces: horizontal metadata rows with a fixed 6rem label and flexible wrapping value; mobile filter summary precedes the Filter button.

- [x] **Step 1: Add project-card regression assertions before production edits** for horizontal metadata rows, flexible wrapping values, responsive title/status wrapping, compact vertical rhythm, and removal of the redundant footer divider.
- [x] **Step 2: Add Admin filter component order/alignment regression assertion before production edits** that the mobile active-filter summary occurs before the mobile Filter button and the trigger remains aligned to the end.
- [x] **Step 3: Implement horizontal metadata rows** using `x-ui.metadata-item`: root `flex items-start gap-3`; label `w-24 shrink-0`; value `min-w-0 flex-1 break-words` with no top margin.
- [x] **Step 4: Refine card composition**: flexible title region, wrapping status badge, reduce card vertical rhythm, retain expandable details and mobile Edit target, and remove only the redundant divider before Edit.
- [x] **Step 5: Reorder mobile filter summary and trigger** in the shared Admin filter panel; keep the same button, summary, Alpine state, dialog behavior, and single form DOM.
- [x] **Step 6: Re-fetch changed files and inspect the final diff** for accidental changes to form fields, routes, query semantics, details content, or component APIs.
- [ ] **Step 7: Run focused Pest, Pint, and browser checks** from the project runtime; record exact outputs and tested commit SHA. If no runtime is available, explicitly hand off the commands without claiming success.

## Completion Criteria

- Client and Lokasi Site are horizontal label/value rows and long values wrap.
- Project title and status remain readable at narrow widths.
- Detail disclosure and Edit action remain accessible and all original content/actions remain available.
- Filter count precedes the right-aligned Filter trigger on mobile.
- No query, route, pagination, permission, CRUD, or domain behavior changes.
- Runtime verification status is reported honestly.

## Execution note

The regression assertions were committed before the corresponding Blade implementation. The GitHub-only connector session has no project runtime, so the RED run could not be observed and the GREEN/Pint/browser checks remain pending. Do not treat source inspection as a passing test result.


## Task 2: Compact Edit action and independent desktop card heights

**Owner-approved follow-up:** 2026-11-14, based on mobile and desktop screenshots.

**Files:**
- Modify: `resources/views/pages/admin/projects/index.blade.php`
- Test: `tests/Feature/AdminProjectTest.php`

**Diagnosis and decisions:**
- The desktop card stretching is caused by CSS Grid's default cross-axis stretch combined with the card's `h-full`. It is not caused by the native `details` element or Alpine state.
- Set the project grid to `items-start` and let each card retain intrinsic content height; remove the unnecessary `h-full`.
- Reduce the mobile Edit button from a 44px forced height to a compact 40px height while preserving the existing Flux `xs` visual variant. Keep the desktop height at 24px.
- Do not change disclosure state, markup semantics, card data, or edit navigation.

- [x] Add regression assertions before production markup changes.
- [x] Apply `items-start` to the project grid and remove card `h-full`.
- [x] Set Edit button height/min-height to 40px on mobile and 24px from the md breakpoint.
- [ ] Run focused Pest and Pint checks; visually inspect open/closed sibling cards in a browser at desktop and mobile widths.

**Verification limitation:** GitHub connector access in this session is read/write only; no Artisan/Pest/Pint/browser runtime is available. Do not mark runtime checks as passed.
