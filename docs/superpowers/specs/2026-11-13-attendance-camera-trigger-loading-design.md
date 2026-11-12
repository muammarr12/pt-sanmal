# Attendance Camera Trigger Loading State

**Date:** 2026-11-13  
**Status:** Approved — implemented on branch  
**Branch:** `fix/attendance-camera-location-snapshot`

## Intent

Give consistent, immediate feedback on every actionable employee attendance trigger — clock in, overtime start, and clock out — while the camera session is starting. Replace the separate startup message above the trigger with a compact inline spinner and a temporary label on the trigger itself. Also retain the scheduled-overtime warning while shortening its body copy.

This is a presentation and interaction-state change only. It must not alter the 20-second GPS/address startup wait, camera permission flow, capture behavior, attendance submission, or location snapshot rules.

## Current behavior

- The attendance trigger lives in `resources/views/pages/employee/⚡attendance.blade.php`, is shared by the `clock_in`, `overtime_start`, and `clock_out` modes, and dispatches the `attendance-camera-open` browser event.
- `overtime_locked` and `clock_in_blocked` are non-actionable states; they do not open the camera and must not show a startup spinner.
- The camera UI is owned by the Alpine component in `resources/views/components/attendance/camera.blade.php`.
- Its `starting` state is scoped inside that component, so the trigger cannot safely bind directly to `starting` because it is outside that Alpine scope.
- A separate status block in the camera component currently displays the 20-second GPS/address startup explanation while `starting && ! active`.

## Goals

- Apply the same CSS/Tailwind spinner and busy interaction to all three actionable modes: clock in, overtime start, and clock out.
- Temporarily change the trigger label to `Menyiapkan kamera...`.
- Disable the trigger and expose `aria-busy` while startup is in progress, preventing repeated activation.
- Keep the trigger dimensions stable between idle and busy states.
- Remove only the separate startup message block above the trigger; retain location status inside the camera viewport and all existing camera error feedback.
- Keep the `Menunggu jadwal lembur` warning visible in `overtime_locked`, but shorten its message to: `Konfirmasi Lembur tersedia setelah jadwal mulai: **{tanggal dan waktu jadwal}**. Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.` Preserve the existing dynamically formatted scheduled start date/time.
- Respect reduced-motion preferences by suppressing the spinner animation when requested.

## Non-goals

- No Flux loading icon or Flux button dependency.
- No new JavaScript package, global loading framework, or reusable component abstraction.
- No change to GPS accuracy thresholds, geocoding, startup timeout, camera lifecycle, photo watermark, or backend behavior.
- No redesign of other attendance controls or unrelated buttons.
- Do not apply the camera-startup loading state to `overtime_locked` or `clock_in_blocked`, because those states have no camera-opening action.

## Approaches considered

1. **CSS/Tailwind spinner + Alpine state bridge — selected.** Use the existing Tailwind `animate-spin` utility and a small border-based spinner. Because the trigger and camera component are separate Alpine scopes, the camera component will publish a narrowly scoped browser event when its startup state changes; the trigger listens to that event and mirrors the boolean state locally. This avoids coupling the trigger to an inaccessible Alpine property and avoids a new dependency.
2. **Move or wrap both controls under one Alpine scope.** This would allow direct state binding, but changes the component/layout boundary and increases the risk of unintended scope or lifecycle effects.
3. **Flux loading icon/button loading state.** Not selected because the trigger is a native button dispatching a browser event, not a Livewire action; Flux's automatic loading behavior would not own this async operation. A Flux icon would add no functional value over CSS.

## Interaction contract

- The shared trigger must behave identically for `clock_in`, `overtime_start`, and `clock_out`.
- Idle: show the existing mode-specific label (Absen Masuk, Konfirmasi Lembur, or Absen Pulang); button remains enabled under existing business conditions.
- Starting: show the inline spinner and `Menyiapkan kamera...`; set `disabled` and `aria-busy="true"`.
- Startup complete: restore the existing mode-specific label and enable the button.
- Startup failure: restore the existing label and enabled state; existing camera error/fallback feedback remains the source of error detail.
- Camera close or session termination during startup: clear the mirrored busy state.
- The bridge event is transient UI state only; it must not be persisted or used as a business signal.
- `overtime_locked` keeps the warning heading `Menunggu jadwal lembur`; its body shows the scheduled start date/time and the cancellation instruction, without the unrelated Clock Out availability explanation.

## Constraints and implementation notes

- Keep the camera component's `starting` state as the source of truth.
- Emit a window-level custom event when startup begins and ends, including termination paths; the trigger listens with Alpine's window event modifier.
- Guard against duplicate starts using both the existing camera `starting` guard and the trigger's disabled state.
- Keep spinner geometry fixed (20px) and reserve its space so the button does not resize.
- Use semantic button markup, a visible text label, and `aria-busy`; the spinner itself is decorative (`aria-hidden="true"`).
- Use Tailwind's `motion-reduce` variant so the busy state remains understandable without motion.

## Expected files

- `resources/views/pages/employee/⚡attendance.blade.php`
- `resources/views/components/attendance/camera.blade.php`
- `resources/js/components/attendance-camera.js`

## Verification

- Inspect all startup exit paths: success, permission/camera failure, early stop, and session termination.
- Confirm the trigger returns to idle state after each path and cannot be activated repeatedly while starting.
- Confirm all three actionable attendance modes show the same loading state and recover to their own original labels.
- Confirm `overtime_locked` retains `Menunggu jadwal lembur` with the exact shortened copy and dynamic scheduled date/time.
- Confirm `clock_in_blocked` and `overtime_locked` never show the camera-startup spinner.
- Confirm the separate pre-camera startup message is removed while in-camera location status and existing error messages remain.
- Per the project's current working preference, do not run the test suite unless explicitly requested; report source-level verification honestly.
