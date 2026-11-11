# Historical design record — SanMal UI Foundation Standardization

Date: 2026-11-11  
Repository: leonsmith128/pt-sanmal  
Source branch: `feature/ui-redesign`  
Working branch: `feature/ui-foundation-standardization`  
Scope: Historical source context for the consolidated UI Redesign program

> **Status: Historical / superseded.** This standalone foundation spec is retained for rationale and traceability only. Its implementation sequence and any conflicting assumptions are superseded by `docs/superpowers/specs/2026-11-11-application-wide-ui-standardization-design.md`, `AGENTS.md`, and the single master plan at `docs/superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md`. Do not use this file as an active roadmap.

## Problem Statement

SanMal has reusable `x-ui.*` Blade primitives, Livewire Flux, and semantic design tokens, but the complete reusable UI system has not yet been audited against one coherent set of visual, behavioral, accessibility, and responsive contracts. Typography and page-level spacing are two known examples, not the entire scope. The global sans font is currently IBM Plex Sans, while the agreed direction is Plus Jakarta Sans across the application. Numeric values need a deliberate, limited tabular-numeral treatment rather than applying monospace to every number or every table cell.

The shared `x-ui.page` wrapper currently provides centering, a max-width class, flex layout, and a configurable gap. It does not own responsive horizontal gutters or page-level vertical spacing. The application shell leaves `flux:main` at `p-0`, so page templates can own their outer spacing inconsistently. A global container contract should reduce page-by-page layout decisions while retaining deliberate width differences for dense or focused screens.

The Employee Flatpickr Date Picker has substantial JavaScript contract coverage, but browser-level QA is still outstanding. The earlier Week Strip experiment was not accepted; the existing Week Strip implementation must remain in place and must not be replaced by Flatpickr.

## Solution

Standardize the SanMal UI design system through existing shared seams first, while allowing carefully evaluated additions where a real capability gap exists:

1. Use Plus Jakarta Sans as the application-wide interface font across Admin, Employee, Auth, navigation, forms, buttons, labels, ordinary table content, and supporting text.
2. Retain IBM Plex Sans only for data values where tabular digits improve scanning and comparison: metrics, times, durations, monetary values, identifiers, and reference codes. Pair it with tabular numerals through the shared `.sanmal-numeric` class. Ordinary prose and incidental numbers remain in Plus Jakarta Sans.
3. Deepen `x-ui.page` into the shared page-container interface. It owns responsive horizontal gutters and vertical page spacing globally; `max-width` remains the primary per-page configuration. Its default width remains the current `7xl`, while a page may request a narrower supported width or `full`.
4. Audit existing page wrappers before applying the container defaults. Remove or adapt only duplicate outer spacing that conflicts with the shared contract; preserve intentional internal card, section, and component spacing.
5. Inventory and standardize reusable UI primitives across foundations, layout, actions, forms, data display, navigation, feedback, overlays, and date/time. Define a clear canonical owner and small, stable interface for each shared capability; preserve domain-specific variants when they serve real workflow differences.
6. Audit current Flux and `x-ui.*` coverage before adding or replacing any library. A library is allowed when it provides meaningful leverage, is compatible with the Laravel/Livewire/Tailwind stack, supports the SanMal design language, and does not impose a Node.js runtime requirement in production. Evaluate licensing, maintenance, accessibility, customization, asset delivery, and hosting constraints before recommending adoption. Any new dependency or replacement requires explicit owner approval before installation.
7. Keep Flatpickr Date Picker as an independent calendar/date-selection component and perform browser QA against its existing contract. Retain the current Week Strip implementation unchanged.
8. Treat shared-hosting deployment as a first-class constraint: Node.js may be used during local development and the existing one-time asset build, but production must run the built application without Node.js, npm, Vite, or a resident JavaScript process.
9. Apply the audited shared UI contracts across every active SanMal application page: Admin, Employee, Auth (login, registration, forgot/reset password and related screens), and every other discovered page. No role or page family is excluded by default; any exception must have a specific technical or product-design reason recorded in the page adoption matrix.
10. Complete local automated and browser testing on the owner's development environment, then perform a final cross-application QA pass after all pages have adopted the shared contracts. The GitHub-connector-only implementation environment must not claim to have run local commands or browser tests.

## User Stories

1. As an Admin, I want the same readable interface typography across dashboards, tables, forms, and navigation, so that the application feels cohesive.
2. As an Employee, I want the same typography across attendance, profile, history, and request screens, so that switching screens does not change the reading experience.
3. As a user, I want labels, buttons, helper text, and ordinary table content to use one sans-serif family, so that the hierarchy comes from size, weight, and spacing rather than unrelated fonts.
4. As an operational user, I want times and durations to use aligned tabular digits, so that changing values are easier to compare.
5. As an Admin, I want important metrics and monetary values to use tabular numerals, so that columns and summary values remain visually stable.
6. As a user, I want incidental numbers in sentences to remain in the normal interface font, so that tabular-numeral styling is reserved for data rather than decoration.
7. As an Admin, I want dense data pages to be able to select a narrower maximum width, so that content does not stretch unnecessarily.
8. As an Employee, I want focused pages to use an appropriate maximum width while retaining consistent outer gutters, so that the page remains comfortable on both mobile and desktop.
9. As a user, I want page content to have consistent horizontal margins and vertical breathing room, so that navigation between screens feels predictable.
10. As a user on a phone, I want the page container gutters to adapt to the viewport, so that content does not touch the screen edge or waste too much space.
11. As a user, I want page-level spacing to be consistent without changing intentional spacing inside cards and sections, so that the layout remains clear rather than overly loose.
12. As a user, I want Light and Dark appearances to preserve the same typography and layout rhythm, so that changing themes does not change the information structure.
13. As an Employee, I want the Flatpickr Date Picker to open, navigate, and select dates reliably in supported browsers, so that I can inspect attendance dates.
14. As an Employee, I want the date picker to keep its selected month/date synchronized with the existing Livewire state, so that the calendar does not become stale after attendance updates.
15. As an Employee, I want future dates to remain inspectable/selectable where the current request workflow requires it, so that scheduled requests are not hidden by an arbitrary today boundary.
16. As an Employee, I want the existing Week Strip to remain unchanged, so that a previously rejected experiment is not reintroduced as a replacement.
17. As a user, I want buttons, fields, badges, tables, navigation, dialogs, alerts, and loading states to behave consistently, so that familiar interaction patterns work the same across Admin and Employee screens.
18. As a maintainer, I want each recurring UI capability to have one canonical shared owner, so that fixes and accessibility improvements can be made once instead of duplicated across pages.
19. As an owner, I want new UI libraries to be evaluated against the existing stack and hosting target before adoption, so that dependencies solve real gaps without creating unnecessary runtime or maintenance costs.
20. As an owner, I want the production application to run without Node.js, so that it can be deployed to an entry-level PHP shared-hosting plan.
21. As a user, I want every active page across Admin, Employee, Auth, and other application areas to use the shared UI contracts, so that no part of the application is left behind.
22. As an owner, I want every page's adoption status and any exception documented, so that application-wide completion can be verified rather than inferred from representative samples.
23. As an owner, I want local automated/browser test results reviewed before final QA, so that the final review is based on actual execution evidence.

## Approaches Considered

1. **Page-by-page typography and spacing fixes.** This avoids changing shared primitives, but repeats decisions across templates and allows new pages to drift. Rejected because the goal is application-wide consistency.
2. **Move all spacing to the application shell and remove page-level containers.** This is simple globally, but removes the useful per-page max-width control and risks changing pages with special composition. Rejected.
3. **Use the existing `x-ui.page` as the shared container interface (selected).** Keep max-width configurable per page, add global responsive gutters and vertical page spacing, and audit existing local wrappers to prevent double spacing. Selected because it centralizes the contract while preserving page-specific width and internal composition.

For typography, the selected direction is one global Plus Jakarta Sans family with selective IBM Plex Sans for numeric data values. A second typography dialect per role is not part of this change.

## Reusable UI System Audit Scope

The implementation plan must inventory and classify the current reusable UI surface before changing it. This is an audit scope, not an instruction to rewrite every primitive.

| Area | Capabilities to inventory | Expected decision |
|---|---|---|
| Foundation | Typography, semantic colors, spacing, radius, shadow, icons, focus ring, scrollbar | One token contract; preserve intentional brand/role variants |
| Layout | Page container, section, card, grid, sidebar, page header, content width | Clear ownership for page-level vs internal spacing |
| Actions | Button, icon button, link, button group, dropdown action | Consistent sizes, variants, disabled/loading/focus states |
| Forms | Input, textarea, select, checkbox, radio, switch, label, hint, validation | Consistent field interface, error/help semantics, keyboard behavior |
| Data display | Table, badge, status, metric, avatar, empty state | Consistent density, responsive behavior, numeric presentation |
| Navigation | Breadcrumb, tabs, pagination, sidebar navigation | Consistent active/focus states and responsive behavior |
| Feedback | Toast, alert, inline feedback, loading, skeleton, progress | Clear severity, lifecycle, announcement and loading contracts |
| Overlays | Modal, confirmation dialog, drawer, popover, tooltip | One canonical owner per overlay behavior; focus and escape handling |
| Date/time | Flatpickr Date Picker, Week Strip, date range, time input | Preserve distinct workflow contracts; no Week Strip replacement |

Classify each audited item as: (1) consistent and preserve, (2) visual adjustment, (3) interface/behavior unification, (4) missing shared owner requiring a new primitive, or (5) domain-specific variant that should remain distinct. Do not force every page into identical density or composition. Prefer a deep shared module with a small interface over thin wrappers that merely rename an existing Flux component.

## Application-wide Page Adoption and Completion Contract

- The adoption scope is **all active application pages**, not a representative subset. It includes every discovered Admin page, Employee page, Auth page (login, registration, forgot password, reset password, and related authentication screens), and all other active page families such as shared/system/error pages where applicable.
- Build the page inventory from the actual route definitions, route names/middleware, Livewire page registrations, Blade view references, and active layouts. Do not infer completeness from directory names or a small set of representative routes. Record route/name, role or audience, view/component entry point, layout/shell, and whether the route is an interactive page or a supporting endpoint.
- Maintain a page adoption matrix alongside the reusable component ownership map. Every active UI page must have a row and a status: `not started`, `in progress`, `adopted`, `locally verified`, or `exception`. Link the canonical layout/component owners used by that page and record local test/QA evidence.
- Migrate in coherent batches (for example by role or page family) to keep each change reviewable, but do not treat completion of a batch or representative page as completion of the application. Every active page must reach `adopted` before the final QA phase.
- A page may retain a distinct composition, density, width, or domain-specific interaction when justified. Shared contracts govern reusable behavior and foundations; they do not require visually identical page layouts.
- Exceptions are permitted only for a documented technical constraint or a specific product/design requirement. Each exception must identify the page/route, the exact contract not adopted, the reason, the owner-approved disposition, and how it will be verified. No silent exclusions.
- A route that is not a UI page (for example, an action endpoint or download response) must be classified as such in the inventory rather than counted as a missing page. Error/system pages that render UI remain in scope.
- Application-wide completion is measurable: every active UI page is `adopted`, every exception is documented and approved, and no page remains `not started` or `in progress` when final QA begins.

## Current-State Audit

This is a source-level audit of the active `feature/ui-redesign` branch at commit `8aeb51895420831a2e50e0c9a075ea5445fc8c24`. It is not a claim that every page has been enumerated or that browser QA has been performed.

- The global Tailwind `--font-sans` currently points to IBM Plex Sans.
- The root `--sanmal-font-body` token also points to IBM Plex Sans.
- The root `--sanmal-font-numeric` token and `--font-mono` point to IBM Plex Mono.
- `x-ui.page` currently defaults to `maxWidth = 7xl` and `gap = 4`; it maps selected max-width values to Tailwind classes and renders a centered full-width flex column. It has no global horizontal gutter or page-level vertical padding.
- The application layout renders `flux:main` with `p-0`; page templates therefore retain responsibility for outer spacing today.
- `package.json` includes Flatpickr 4.6.13 and a Node test script. The existing `tests/js/attendance-date-picker.test.js` covers date calculations, selection, week navigation, synchronization, attendance indicators, request races, accessible trigger state, focus restoration, and future-date selectability.
- The current Flatpickr tests explicitly preserve future date selection; do not add a max-date restriction as part of visual QA.
- The current source and test contracts distinguish the Flatpickr calendar from the weekly presentation derived from the selected date. The existing Week Strip experiment is not an approved replacement.
- The repository's `AGENTS.md` contains a branch instruction for a previous UI-interaction task. This task follows the owner's more recent explicit direction to branch from `feature/ui-redesign`; do not rewrite or merge the previous interaction task as part of this scope.

## Implementation Decisions

### 0. Reusable UI ownership and library evaluation

- Begin with an inventory of `resources/views/components/ui`, Flux usage, shared Blade components, Livewire components, and relevant CSS/JS owners. Identify the canonical owner for each recurring capability before implementation.
- Existing Flux and `x-ui.*` primitives are the first candidates for reuse and deepening. Do not assume either is sufficient without checking actual coverage and behavior.
- A new library is not categorically out of scope. Evaluate it only against a documented gap and compare it with extending the existing owner.
- The evaluation must record: Laravel 13 / Livewire 4 / Tailwind 4 compatibility; PHP requirements; installation method; license; release/maintenance health; accessibility and keyboard behavior; Light/Dark support; customization and token integration; asset delivery/build requirements; bundle impact; and production runtime requirements.
- Do not adopt two libraries that compete to own the same UI capability. Avoid parallel component dialects and shallow wrappers that add indirection without meaningful behavior.
- No new package installation, replacement, or broad migration may proceed without explicit owner approval after the comparison is presented.
- Any adopted UI module must render and function in production from committed/prebuilt assets. Node.js, npm, Vite dev server, PM2, or another Node process must not be required at runtime.
- Keep a concise component ownership map in project documentation as implementation progresses, including the canonical owner, interface/variants, and verification evidence.

### 0a. Production hosting and Node.js constraint

- Production target is mandatory: DomaiNesia Nimbus One shared hosting managed through cPanel. The release workflow is to build the application and assets outside production, package the deployable result as a ZIP, then upload and extract that ZIP through cPanel. Do not treat Nimbus One as merely a reference profile or assume the target can be changed without an explicit owner decision.
- Node.js is permitted only on developer/CI machines for the existing asset build. The release ZIP must contain the generated production assets and all required PHP dependencies so the production server only serves static files and executes PHP. No Node.js/npm/Vite process is started on the hosting account.
- Production startup, HTTP requests, scheduled jobs, queue strategy, cache warming, and routine deployment must not require Node.js or npm. Routine deployment must be possible using only cPanel file management / ZIP upload and extraction, without SSH, Git, or running Composer on the host.
- Do not assume that Nimbus One provides SSH, Composer, Git deployment, a suitable cron facility, or all required PHP extensions. Because deployment is ZIP-based through cPanel, the build/release process must prepare `vendor/` and all compiled assets before packaging. Verify PHP version/extensions, cron availability, document-root configuration, writable directories, database provisioning, and storage handling with the provider. The absence of SSH/Git must be treated as a real constraint, not bypassed by assuming shell access.
- The current application declares PHP `^8.3`; verify the exact PHP minor version available on the target plan and all required PHP extensions before deployment.
- The official DomaiNesia page currently displays Nimbus One at Rp18.000/month, 2 GB SSD NVMe, 1 website, 2 databases, 3 email accounts, 512 MB memory, PHP 5.x/7.x/8.x, and MySQL/PostgreSQL. Its feature comparison explicitly lists Node.js, SSH, Bash, and Git under Nimbus Go, not Nimbus One. The same page lists Laravel among Nimbus One's popular frameworks, but that alone does not confirm Composer/SSH deployment capability or full Laravel 13 compatibility. Recheck current pricing/specifications before purchase.
- Design and dependency choices must not require a long-running Node process. If a package requires Node only to compile assets, that is acceptable when its output can be built ahead of time and included in the ZIP. If it requires Node at runtime, reject it for this target. The same rule applies to deployment tooling: no production step may depend on npm, Vite, SSH, Git, or host-side Composer.
- Treat low-resource limits (including the published 512 MB memory and 2 GB disk) as deployment risks to validate, not as proof that the full SanMal workload will fit. Validate database, storage, logs, uploads, backups, PHP memory, scheduler, and queue requirements separately.


### 1. Typography

- Plus Jakarta Sans is the single global sans-serif family for application UI text.
- Apply it through the existing global font token/theme configuration rather than adding page-specific font declarations.
- Admin and Employee may retain their existing differences in density, radius, and layout composition; typography is shared.
- IBM Plex Sans is the numeric/data font.
- Use IBM Plex Sans selectively for metrics, time values, durations, monetary amounts, numeric summaries, identifiers, and reference codes where tabular alignment or rapid comparison is useful. The shared `.sanmal-numeric` class applies `--sanmal-font-numeric` and `font-variant-numeric: tabular-nums`; do not add page-local font declarations.
- Numeric data styling must use tabular numerals (CSS `font-variant-numeric: tabular-nums`, or the equivalent supported utility).
- Do not apply numeric-data styling to ordinary prose, labels, buttons, or every numeric character in a sentence.
- Implementation audit: `vite.config.js` already declares Plus Jakarta Sans through the existing Laravel Vite font integration with weights 400, 500, 600, and 700. Preserve that pipeline and verify generated local assets with `npm run build`; do not add a runtime dependency on an unapproved external font host.

### 2. Shared page-container interface

- `x-ui.page` is the primary shared seam for page-level container behavior.
- `max-width` is the primary per-page configuration. Preserve `7xl` as the default and support the width values already exposed by the component; add other values only when an audited page needs them.
- Responsive horizontal gutters and page-level vertical spacing are global defaults owned by `x-ui.page`.
- Proposed initial gutter rhythm for implementation validation: `px-4 sm:px-6 lg:px-8`.
- Proposed initial vertical page spacing for implementation validation: `py-6 lg:py-8`.
- Keep the existing `gap` option as spacing between direct page sections; do not conflate it with outer page padding.
- Pages may override `max-width` without opting out of global gutters or vertical spacing. A full-width page uses `max-width="full"`.
- The default `max-width` remains `7xl` unless the audit demonstrates a stronger existing application-wide default.
- Audit page templates that already use `x-ui.page` and templates with equivalent local outer wrappers. Migrate only the wrappers required for a consistent contract.
- Avoid double gutters or vertical padding. Internal card padding, section gaps, table scroll wrappers, and intentional edge-to-edge regions remain local.
- Do not apply new page gutters blindly at `flux:main` if pages already own their layout; the shared component is the intended owner.

### 3. Flatpickr Date Picker QA

- Flatpickr Date Picker remains a separate date-selection component; it is not a replacement for the Week Strip.
- Preserve the current selected-date and visible-month synchronization contract with Livewire.
- Preserve server-provided WITA `todayDate` behavior where it currently marks today.
- Preserve future-date selection/inspection; do not set a `maxDate` boundary as part of this work.
- Verify open/close, month navigation, date selection, keyboard access, focus restoration, responsive positioning, clipping/stacking, Light/Dark appearance, and reduced-motion behavior in a real browser when the environment supports it.
- Check that asynchronous attendance-indicator responses do not overwrite newer month state and that attendance-recorded updates refresh the visible month.
- Record browser and viewport details. If browser execution is unavailable, report the QA as not run; unit tests are not a substitute for browser verification.

### 4. Week Strip protection

- Retain the existing Week Strip implementation and behavior.
- Do not replace Week Strip with Flatpickr, merge the two interfaces, or revive the rejected Week Strip experiment/switch.
- Any future Week Strip redesign requires a separate user-approved specification.

### 5. Scope protection

- Preserve Admin/Employee layout dialect differences other than the shared typography decision.
- Preserve Light and Dark themes and existing semantic color tokens.
- Do not change routes, authorization, validation, Livewire public state/actions/events, attendance calculations, data queries, or request workflows.
- Do not change calendar business rules or date semantics.

## Testing Decisions

Testing must cover the shared UI contract and production deployment assumptions, not only visual snapshots:

- Add/extend rendered component tests for canonical variants and accessibility-relevant attributes on shared actions, forms, overlays, navigation, feedback, and data display.
- Add representative cross-page regression coverage so shared component changes do not unintentionally erase Admin/Employee workflow differences.
- Verify the production ZIP contains `vendor/`, compiled Vite assets/manifest, application source, and the required deployment structure; verify it can be installed by cPanel upload/extraction alone and served without starting Node.js. Document the exact local-build-to-ZIP-to-cPanel workflow. The ZIP must exclude `.env`, secrets, local caches, test artifacts, and development dependencies. Ensure production instructions do not call npm/Vite, SSH, Git, or Composer on the host.
- Add a deployment-readiness checklist for PHP version/extensions, writable directories, database, cron/scheduler, queue behavior, session/cache drivers, storage symlink or alternative that can be configured through cPanel, upload limits, and memory/disk ceilings. Verify the ZIP can be extracted without leaking `.env`, `vendor/`, or application source into the public document root. Provider-specific items remain unverified until confirmed.


Tests must verify externally visible contracts at the highest practical seam and should not rely solely on implementation-specific CSS source strings.

1. Extend existing rendered Blade/layout tests to verify the global font contract is applied to application UI without changing role-specific layout behavior.
2. Add/extend tests for the numeric-data presentation contract: the shared numeric style uses IBM Plex Sans and tabular numerals, while ordinary UI text remains Plus Jakarta Sans.
3. Extend `x-ui.page` component tests to verify the default max-width, configured max-width overrides, responsive horizontal gutters, page-level vertical spacing, and preserved direct-child gap behavior.
4. Add regression tests for representative pages with existing local wrappers to ensure global gutters are not duplicated and intentional internal spacing remains intact.
5. Keep existing `tests/js/attendance-date-picker.test.js` as the behavioral contract for date math, selection, synchronization, indicators, async request ordering, accessible trigger state, focus restoration, and future-date selection.
6. Run the existing JavaScript tests and relevant Blade feature tests, then run the frontend build. Run Pint only if PHP files change.
7. Perform browser QA for Flatpickr in Light and Dark at narrow mobile and desktop widths, including keyboard navigation, focus restoration, open/close, month switching, selected date synchronization, indicator refresh, reduced motion, and popup positioning/clipping.
8. Use the page adoption matrix to verify every active UI page has been migrated; representative pages are useful for early regression checks but are not a substitute for full page coverage.
9. The owner runs the automated test commands, asset build, and browser suite locally because the implementation environment has GitHub Connector access only and no repository workspace/runtime. The implementation handoff must provide exact commands, expected outcomes, and a place to report results; do not mark these checks passed without the owner's execution evidence.
10. After local results are reviewed and all active pages are adopted, perform final QA across the complete page inventory at mobile, tablet, and desktop sizes, in Light and Dark appearances, covering navigation, forms, data display, feedback, overlays, responsive behavior, keyboard/accessibility, and role-specific composition. Use risk-based interaction checks per page and deeper representative checks per shared component owner.
11. Report automated tests, build, browser QA, and final cross-page QA as separate evidence categories. If a category has not been executed, mark it pending/not run rather than inferring success.

Prior art includes the existing `tests/js/attendance-date-picker.test.js`, rendered Blade component tests, shared layout tests, and the repository's existing UI baseline Playwright suite. Extend those seams before introducing new test abstractions.

## Out of Scope

- Replacing the existing Week Strip with Flatpickr or redesigning Week Strip behavior.
- Changing attendance capture, clock-in/out, attendance calculations, overtime, leave, camera, GPS, watermark, upload, or audit behavior.
- Changing route definitions, authorization, validation rules, Livewire domain state, request payloads, or database schema.
- Rewriting every existing component regardless of audit findings; however, every active page must be audited and either adopt the applicable shared contracts or have a documented, owner-approved exception.
- Adding or replacing a UI library without a documented gap analysis and explicit owner approval.
- Introducing a production runtime dependency on Node.js, npm, Vite dev server, PM2, or another persistent JavaScript process.
- Forcing Admin and Employee into identical density, radius, or responsive composition.
- Reworking page information architecture or redesigning every page's content hierarchy.
- Changing semantic colors, brand palette, or Light/Dark theme behavior.
- Applying numeric-data styling to ordinary prose or all numbers indiscriminately.
- Claiming Flatpickr browser QA has passed based only on Node tests or source inspection.

## Further Notes

- This is a project-sized design because it establishes reusable UI ownership across the application, changes shared typography and page layout behavior, evaluates dependency choices, and includes browser and production-hosting verification gates.
- The agreed design seam is `x-ui.page` for page container behavior and the existing global font tokens for typography. Prefer extending these interfaces rather than adding a second layout or typography system.
- The gutter and vertical spacing values above are proposed defaults to validate against representative pages; implementation should adjust only if source inventory or visual QA demonstrates a concrete collision.
- The source-level audit is partial. The implementation plan must begin with a complete inventory of active UI routes/pages across Admin, Employee, Auth, and all other page families, plus reusable UI owners/usages, `x-ui.page` usages, equivalent local page wrappers, font-loading assets, and active layouts/shells before changing global styles. Maintain a page adoption matrix and do not begin final QA until every active UI page is adopted or has an owner-approved documented exception.
- The implementation environment has GitHub Connector access but no repository workspace/runtime. The owner runs local PHP/JS tests, build, and browser tests; the implementation agent reviews the supplied outputs and prepares exact commands but must not claim execution. Final cross-application QA occurs only after the local verification handoff.
- The working branch was created from the verified `feature/ui-redesign` head. The implementation PR should target `feature/ui-redesign`, remain open, and not be merged without explicit owner approval.
- No product code has been changed by this design. The design must be approved before the implementation plan is finalized and before implementation begins.
- Library adoption remains open for evidence-based evaluation; the only hard runtime restriction is that production must not need Node.js. One-time asset compilation through the existing development/build pipeline is allowed.
- The DomaiNesia Nimbus One information above was checked against the provider's official hosting page on 2026-11-11. Nimbus One is the mandatory target selected by the owner. Obtain written confirmation from provider support for PHP 8.3+, cron, required extensions, cPanel document-root configuration, database/storage behavior, and Laravel 13 compatibility. SSH/Composer/Git are not part of the assumed deployment workflow; the release ZIP must be self-contained with prebuilt assets and PHP dependencies.
