# Attendance Camera Trigger Loading Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Apply one consistent inline loading state to Absen Masuk, Konfirmasi Lembur, and Absen Pulang while the camera starts, and shorten the scheduled-overtime warning without removing it.

**Architecture:** Keep `attendanceCamera().starting` as the source of truth. The camera component dispatches a window-level custom event when its `start()` operation enters and leaves its startup phase; the independent attendance trigger listens with Alpine's `.window` modifier and mirrors that transient boolean locally. The trigger renders a Tailwind CSS spinner and temporary label from that local state. The locked-overtime warning remains server-rendered and receives copy-only changes.

**Tech Stack:** Laravel Blade, Alpine.js, Tailwind CSS, existing `attendanceCamera()` component.

**Spec:** `docs/superpowers/specs/2026-11-13-attendance-camera-trigger-loading-design.md`

## Global Constraints

- Apply loading state to `clock_in`, `overtime_start`, and `clock_out` only.
- Do not show camera startup loading state for `overtime_locked` or `clock_in_blocked`.
- Keep `attendanceCamera().starting` as the source of truth; do not introduce a second camera lifecycle.
- Keep GPS accuracy thresholds, 20-second location wait, reverse geocoding, camera permission flow, watermark, capture, submission, and backend behavior unchanged.
- Do not add dependencies or use Flux loading components.
- Use Tailwind `animate-spin` and `motion-reduce:hidden` on the decorative spinner.
- Keep the warning heading exactly `Menunggu jadwal lembur`.
- Warning body copy: `Konfirmasi Lembur tersedia setelah jadwal mulai: {scheduledStartLocal formatted as d M Y, H:i}. Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.`
- Do not run the test suite; the project owner has explicitly waived test execution for this change. Perform source-level and diff verification and report that tests were not run.

## Review Focus

- Startup fails during camera permission/opening: the trigger must return to its original mode label and become enabled again.
- Startup is cancelled by early session termination or page lifecycle: the trigger must not remain stuck in the busy state.
- A stale or duplicate startup event: only the boolean state is mirrored; no event may start or mutate camera/session business logic.
- `overtime_locked` has a scheduled timestamp: the warning retains the dynamic local date/time and cancellation instruction.
- Non-actionable modes: neither locked overtime nor already-used clock-in state renders a camera loading trigger.

---

### Task 1: Bridge camera startup state to the attendance trigger

**Files:**
- Modify: `resources/js/components/attendance-camera.js` — `start()` startup lifecycle.
- Modify: `resources/views/pages/employee/⚡attendance.blade.php` — shared actionable trigger.

**Interfaces:**
- Event name: `attendance-camera-starting`.
- Event payload: `{ starting: boolean }`.
- Producer: `attendanceCamera().start()`.
- Consumer: Alpine state scoped to the shared attendance trigger.

- [x] **Step 1: Emit the startup event when camera startup begins**

  Immediately after `this.starting = true` in `start()`, dispatch `window.dispatchEvent(new CustomEvent('attendance-camera-starting', { detail: { starting: true } }))`. Do not dispatch this event from `switchCamera()`; switching an already-open camera is not initial trigger startup.

- [x] **Step 2: Emit the idle event from the startup finalizer**

  In `start()`'s existing `finally` block, set `this.starting = false` and dispatch the same event with `{ starting: false }`. This must cover success, caught failure, and early returns inside the `try` block. Do not add a competing event emission to individual catch branches.

- [x] **Step 3: Mirror the event in the shared attendance trigger**

  Add a local Alpine `x-data` property such as `cameraStarting: false` to the actionable trigger and listen with `x-on:attendance-camera-starting.window`. Assign the incoming `$event.detail.starting` boolean to that property. Keep this state local to the trigger; do not modify Livewire state or attendance mode.

- [x] **Step 4: Render the shared busy state for all three actionable modes**

  Keep the existing server-rendered mode label (Absen Masuk, Konfirmasi Lembur, or Absen Pulang) in its own span and show it when idle. While `cameraStarting` is true, show `Menyiapkan kamera...` and a decorative 20px border spinner using Tailwind classes including `animate-spin` and `motion-reduce:hidden`. Bind `disabled` and `aria-busy` to `cameraStarting`. Preserve the current button theme, dimensions, click event, and server-side mode branching.

- [x] **Step 5: Inspect all startup exits**

  Read the complete `start()` method and verify the false event is guaranteed by `finally`, including when `stop()` invalidates the session while startup is awaiting location or camera access. Verify `switchCamera()` does not affect the trigger state.

### Task 2: Simplify the waiting-overtime message and remove duplicate startup copy

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php` — `overtime_locked` callout.
- Modify: `resources/views/components/attendance/camera.blade.php` — pre-camera startup message.

- [x] **Step 1: Shorten only the locked-overtime callout body**

  Retain the warning callout and heading `Menunggu jadwal lembur`. Replace the current body with the exact structure: `Konfirmasi Lembur tersedia setelah jadwal mulai:`, the existing `$sessionOvertime->scheduledStartLocal()->format('d M Y, H:i')` value in bold, then `Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.` Remove only the sentence explaining Clock Out availability.

- [x] **Step 2: Remove the separate startup message above the trigger**

  Remove the block gated by `starting && ! active` that currently explains the 20-second GPS/address wait. Keep the fallback/error block and all location status messaging inside the camera viewport.

### Task 3: Source-level verification and review

**Files:**
- Review: `resources/js/components/attendance-camera.js`
- Review: `resources/views/pages/employee/⚡attendance.blade.php`
- Review: `resources/views/components/attendance/camera.blade.php`

- [x] **Step 1: Verify trigger mode coverage**

  Inspect the Blade conditionals and confirm the one shared actionable trigger covers `clock_in`, `overtime_start`, and `clock_out`; verify `overtime_locked` and `clock_in_blocked` do not render it.

- [x] **Step 2: Verify accessible loading behavior**

  Confirm the button has a visible text label in both states, is disabled only while startup is active, sets `aria-busy` while active, and hides the spinner for reduced-motion users.

- [x] **Step 3: Verify message and date formatting**

  Confirm the locked-overtime warning retains the exact heading, cancellation instruction, and dynamic `d M Y, H:i` date/time. Confirm the separate pre-camera status block is gone and camera fallback/location feedback remains.

- [x] **Step 4: Review the final diff**

  Confirm no changes to GPS, camera capture, location snapshot, attendance submission, backend services, or database schema. Do not run automated tests per the explicit project instruction; report source-level verification separately from test execution.

- [x] **Step 5: Commit the implementation**

  Use commit message: `fix: unify attendance camera loading state`.


## Execution Record

**Status:** Implemented and source-reviewed on `fix/attendance-camera-location-snapshot`.

- Camera startup state remains the source of truth in `attendanceCamera().starting`.
- Added `setCameraStartupState()` to publish only actual state transitions. Both the `start()` finalizer and `stopCameraStream()` use it, so normal completion, startup errors, explicit stop, and lifecycle termination release the trigger's busy state without duplicate transition events.
- The single actionable trigger covers `clock_in`, `overtime_start`, and `clock_out`; locked overtime and blocked clock-in remain non-actionable and do not render the loading control.
- The busy state uses Tailwind CSS spinner utilities, a visible text label, `disabled`, and `aria-busy`; reduced-motion preference hides the spinner while retaining the label.
- The scheduled-overtime warning keeps its heading and dynamic `d M Y, H:i` timestamp; only the redundant Clock Out explanation was removed.
- Removed only the pre-camera startup message. In-camera location status and camera fallback/error feedback remain.
- **Verification:** Re-fetched the three changed application files after writes and inspected the startup/finalizer/stop paths, shared trigger, overtime warning, and retained fallback block. No GPS, photo capture, watermark, upload, attendance submission, backend, or schema code was changed.
- **Tests:** Not run, as explicitly requested by the project owner. This is source-level verification, not a test-suite result.
- **Review:** Self-review by the implementer; no independent reviewer/subagent was available through the GitHub-only workflow.
- **Commit mechanics:** The GitHub file-write connector creates one commit per file update. The three application changes and documentation updates therefore remain separate fast-forward commits; branch history was not rewritten.
