# UI Foundation Local QA

**Working branch:** `feature/ui-foundation-standardization`  
**Status:** implementation and test preparation in progress; owner-run runtime/browser evidence pending.

This document separates source-level assertions from commands and browser checks that must run in the local SanMal environment. A test file existing is not evidence that it passed.

## Prerequisites

- PHP/Composer dependencies installed for the repository's declared PHP/Laravel versions.
- Node.js dependencies installed with the repository's lockfile.
- A local application server reachable at `BASE_URL` (defaults to `http://127.0.0.1:8000`).
- A working local database and an active Employee account with an Employee profile that can access `/absensi`.
- Set `EMPLOYEE_EMAIL` and `EMPLOYEE_PASSWORD` for Playwright. The broader UI baseline additionally requires `ADMIN_EMAIL` and `ADMIN_PASSWORD`.
- Playwright Chromium installed (`npx playwright install chromium`) if not already available.
- Use the local app's own data; no fixed attendance date or fabricated account fixture is assumed.

## Focused PHP tests

Run after switching to `feature/ui-foundation-standardization` and pulling the latest branch:

```bash
php artisan test tests/Feature/UiTypographyContractTest.php
php artisan test tests/Feature/UiLayoutComponentsTest.php
php artisan test tests/Feature/UiPhotoPreviewComponentTest.php
php artisan test tests/Feature/UiNumericTypographyAdoptionTest.php
```

The first two tests cover global typography and the shared `x-ui.page` container. The photo-preview test covers dialog semantics, the Alpine Focus trap/inert/scroll-lock contract, Escape dismissal, accessible trigger, and the close target.

For test-first RED→GREEN checkpoints:
- Typography: test-first commit `5459be0`, implementation branch for GREEN.
- Page container: test-first commit `7841f0b`, implementation branch for GREEN.
- Photo preview: test-first commit `b999620`, implementation branch for GREEN.

Run each focused test at its checkpoint expecting RED, then on the implementation branch expecting GREEN. Do not infer RED/GREEN from the commit sequence alone.

## JavaScript and asset build

```bash
npm run test:js
npm run build
```

Expected: all attendance date-picker unit tests pass; build emits local font assets and the Vite manifest under `public/build`. The Week Strip remains a separate weekly presentation and must not be replaced by Flatpickr.

## Flatpickr browser test

Start the local app server, then export credentials and run:

```bash
export BASE_URL=http://127.0.0.1:8000
export EMPLOYEE_EMAIL='your-local-employee@example.test'
export EMPLOYEE_PASSWORD='your-local-password'
npx playwright test e2e/attendance-date-picker.spec.js
```

The focused Playwright spec covers:
- Opening/closing Flatpickr and month navigation.
- Month-indicator refresh through the Livewire update request.
- Selecting a future date and confirming the selected day in the existing Week Strip.
- Keyboard opening and Escape dismissal, with focus returned to the trigger.
- Popup bounds at 360px and 1280px, plus Light/Dark token response.
- Reduced-motion transition behavior and coarse-pointer day-cell sizing.

Record browser version, viewport, theme, command, commit SHA, and full failure output if any assertion fails. The spec must be run against a local app with a valid Employee account.

## Responsive UI baseline

```bash
export ADMIN_EMAIL='your-local-admin@example.test'
export ADMIN_PASSWORD='your-local-admin-password'
npm run ui:baseline
```

This existing baseline covers only its documented Admin/Employee route subset and widths 360, 768, and 1280px; it is not full route coverage.

## Evidence ledger

| Date | Commit SHA | Command / browser | Result | Notes |
|---|---|---|---|---|
| 2026-11-11 | typography implementation branch | Owner-reported `php artisan test tests/Feature/UiTypographyContractTest.php` | PASS (owner-confirmed) | Raw PHP output not included in chat. |
| 2026-11-11 | typography implementation branch | `npm run build` | PASS (output supplied) | Vite Plus built CSS/JS, manifest, Plus Jakarta Sans, IBM Plex Sans, and IBM Plex Mono assets. |
| Pending | — | `UiLayoutComponentsTest.php`, `UiPhotoPreviewComponentTest.php`, `UiNumericTypographyAdoptionTest.php` | NOT RUN | Await owner execution. |
| Pending | — | `npm run test:js` | NOT RUN | Await owner execution. |
| Pending | — | `npx playwright test e2e/attendance-date-picker.spec.js` | NOT RUN | Browser evidence must be supplied by owner. |
| Pending | — | `npm run ui:baseline` | NOT RUN | Full route/theme review remains later in the plan. |
