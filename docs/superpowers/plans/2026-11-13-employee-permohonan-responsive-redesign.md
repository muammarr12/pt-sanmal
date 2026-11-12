# Employee Permohonan Responsive Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (- [ ]) syntax for tracking.

**Goal:** Redesign the employee Pusat Permohonan index to closely match the approved hybrid responsive mockup across mobile, tablet, and desktop while preserving existing workflows.

**Architecture:** Keep the existing normalized request collection and server-rendered Blade page. Add only read-only aggregate counts from the fully filtered collection before pagination; render responsive variants from the same paginator data and preserve existing query parameters and route actions. Reuse canonical x-ui/Flux components and SanMal semantic tokens.

**Tech Stack:** Laravel, Blade, Tailwind CSS, Flux, Alpine.js, PHPUnit/Pest feature tests.

**Spec:** docs/superpowers/specs/2026-11-13-employee-permohonan-responsive-redesign.md

## Global Constraints

- Scope is only resources/views/pages/employee/leave-requests/index.blade.php and minimal read-only view data in LeaveRequestController@index if required.
- Do not modify resources/views/pages/employee/leave-requests/create.blade.php or its workflow.
- Preserve employee scoping, active-account guard, filters, sort keys, paginator size (30), URL query preservation, export confirmation/options/10,000-row cap, and cancellation routes/eligibility.
- Approval status and overtime operational status remain distinct.
- Summary metrics must use actual complete filtered rows before pagination; never hardcode sample values.
- Use SanMal semantic tokens and canonical x-ui/Flux components; no hardcoded palette values.
- Mobile must not have unintended page-level horizontal overflow at 320px.
- Desktop/tablet filter disclosure starts open; mobile uses the accessible modal trigger; do not duplicate filter forms.

## Review Focus

- Long reference numbers, summaries, and decision notes at 320px must wrap without horizontal overflow.
- Empty collection with active filters must offer a clear reset path and must not imply the employee has never submitted a request.
- Overtime approval status and operational state must remain separately labeled in all responsive variants.
- A filter or sort change must preserve the intended query state through pagination and export.
- Summary counts must represent all filtered rows, including records beyond the current 30-row page.

---

### Task 1: Add focused index behavior tests

**Files:**
- Modify: tests/Feature/LeaveRequestTest.php (or the existing focused leave-request index feature test file if the repository's current test organization differs; confirm exact existing test names before adding)

**Interfaces:**
- Consumes: existing factories and route names for leave requests, overtime requests, and attendance corrections.
- Produces: regression coverage for index counts and existing query/action behavior before layout changes.

- [ ] **Step 1: Inspect existing test organization and factories**
  
  Run: rg -n "leave-requests.index|leave-requests.export|cancelable|status_label|Pusat Permohonan" tests
  
  Expected: identify the current index, filter, export, and cancellation tests; extend the existing test file rather than creating duplicate coverage.

- [ ] **Step 2: Add failing summary-count tests**
  
  Add a test that seeds mixed employee requests across pending, approved, rejected, and cancelled states, including enough rows to exceed 30. Assert the rendered summary values represent the full filtered collection, not only the current page. Include an active status filter case.

- [ ] **Step 3: Add/confirm query behavior regression assertions**
  
  Assert existing filter parameters, supported sort keys/directions, paginator query string, export route/options, and eligible cancellation action remain present and correctly scoped. Assert a non-cancelable row does not expose a cancel action.

- [ ] **Step 4: Run the focused tests to verify the new summary test fails**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php
  
  Expected: the new summary assertion fails because summary counts are not yet provided; pre-existing tests remain passing.

### Task 2: Provide accurate summary aggregates

**Files:**
- Modify: app/Http/Controllers/LeaveRequestController.php::index
- Test: focused employee leave-request index feature tests

**Interfaces:**
- Consumes: $rows returned by filteredRows($employee, $filters), before forPage().
- Produces: statusCounts associative array with keys total, pending, approved, rejected; each value is an integer count from the complete filtered collection.

- [ ] **Step 1: Add the minimal read-only aggregation**
  
  In index(), immediately after filteredRows() and before pagination, derive statusCounts from the filtered rows. Count the approval status values only; do not inspect overtime operational state. Pass the array to the view.

- [ ] **Step 2: Run summary-count tests**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php
  
  Expected: mixed-status and filtered counts pass, including a dataset larger than 30.

- [ ] **Step 3: Run controller-adjacent regression tests**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php tests/Feature/EmployeeWorkflowPagesTest.php
  
  Expected: PASS.

### Task 3: Recompose page header, summary, and filter/export controls

**Files:**
- Modify: resources/views/pages/employee/leave-requests/index.blade.php
- Test: employee leave-request index feature tests

**Interfaces:**
- Consumes: existing $filters, $activeFilterCount, $totalCount, $exportOptions, and Task 2 $statusCounts.
- Produces: page hierarchy with one primary CTA, status summary strip, and one responsive filter form.

- [ ] **Step 1: Simplify the page header**
  
  Change the page title to Permohonan and use a concise tracking description. Keep one prominent Ajukan Permohonan CTA linked to route('leave-requests.create'). Remove the separate direct correction and overtime navigation buttons from this page header only.

- [ ] **Step 2: Add real summary metric cards**
  
  Render total, pending, approved, and rejected counts from $statusCounts. Use the approved visual hierarchy, compact responsive grid, semantic tokens, and tabular numerals. Do not add decorative sparklines because there is no time-series data.

- [ ] **Step 3: Remove duplicate quick status pills**
  
  Remove the standalone status-pills toolbar. Keep status selection in the existing filter form.

- [ ] **Step 4: Reposition responsive filter and export controls**
  
  Keep exactly one filter form and preserve the existing names q, type, status, from, and to. At >=768px, show the collapsible panel open by default and place it before export controls in page flow. Below 768px, use the existing accessible mobile filter trigger/modal. Keep export secondary and preserve all existing export options, confirmation copy, active filters, and 10,000-row warning.

- [ ] **Step 5: Run focused index tests**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php
  
  Expected: PASS; exactly one filter form is rendered and export/filter behavior remains intact.

### Task 4: Implement adaptive request presentations

**Files:**
- Modify: resources/views/pages/employee/leave-requests/index.blade.php
- Test: employee leave-request index feature tests

**Interfaces:**
- Consumes: the same $requests paginator and normalized row properties already used by the current view.
- Produces: mobile card, tablet compact-list, adaptive table, and full desktop table presentations. Keep status, reviewer/decision data, operational overtime state, and eligible cancellation actions.

- [ ] **Step 1: Refactor repeated row presentation safely**
  
  Keep the current normalized row contract. Reuse the existing type icon and status color mapping consistently across responsive variants; do not change controller normalization or business rules.

- [ ] **Step 2: Build the mobile card presentation (<768px)**
  
  Preserve reference, type, submitted timestamp, period, summary, status, operational overtime state, reviewer/decision details, and eligible cancellation. At 320px use min-w-0, break-words, and flex shrink to avoid overflow. At 640–767px tighten vertical spacing without removing information.

- [ ] **Step 3: Build the tablet compact list (768–1023px)**
  
  Render a compact horizontal record summary with date/type/period, status, and a trailing affordance only when it has a real action. Keep secondary reviewer/decision and operational state accessible, and preserve eligible cancellation. The wide table must not be the active presentation in this range.

- [ ] **Step 4: Build the adaptive and full desktop table (>=1024px)**
  
  Retain semantic table markup and existing sort links for reference, type, period, status, and submitted date. Remove min-w-[68rem]; use a reduced secondary-detail layout at 1024–1279px and the full information hierarchy at >=1280px. Keep cancellation behavior unchanged.

- [ ] **Step 5: Preserve empty state and paginator**
  
  Keep distinct copy for no records versus no filter matches. Retain reset-filter action, flash feedback, paginator links, and query string. Style pagination as a compact footer without changing its behavior.

- [ ] **Step 6: Run responsive structure and workflow tests**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php tests/Feature/EmployeeWorkflowPagesTest.php
  
  Expected: PASS; no create page assertions or create workflow changes.

### Task 5: Verify responsive, theme, and workflow quality

**Files:**
- Modify only if needed: resources/views/pages/employee/leave-requests/index.blade.php
- Test: relevant existing and focused feature tests

**Interfaces:**
- Consumes: completed responsive index.
- Produces: verified behavior at the specified viewport widths and both themes.

- [ ] **Step 1: Run the full relevant test set**
  
  Run: php artisan test --compact tests/Feature/LeaveRequestTest.php tests/Feature/EmployeeWorkflowPagesTest.php
  
  Expected: PASS.

- [ ] **Step 2: Run formatting/static checks used by the repository**
  
  Inspect project scripts and run the established Blade formatter/linter and PHP formatter for changed files only.
  
  Expected: no formatting or static-analysis regressions.

- [ ] **Step 3: Inspect viewport widths**
  
  Verify at 320, 360, 640, 768, 1024, 1280, and 1536 CSS px, plus 200% zoom. Confirm the expected variant at each breakpoint, no unintended horizontal overflow, and usable touch targets.

- [ ] **Step 4: Inspect Light and Dark themes**
  
  Confirm semantic surface/text/status contrast, focus visibility, badge labels, and consistent hierarchy.

- [ ] **Step 5: Final diff review**
  
  Run: git diff --check and git diff --stat.
  
  Expected: only approved index/controller/test files changed; create page and unrelated routes remain untouched.
