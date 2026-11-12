# Attendance Camera Location Snapshot Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make attendance camera startup continue after a maximum 20-second location wait, allow capture without an address, and keep the last successfully reverse-geocoded location watermark stable until the camera session ends.

**Architecture:** Keep `attendance-camera.js` responsible for camera-session lifecycle and the session-level sticky snapshot. Keep `location-tracker.js` responsible for live GPS readings and asynchronous reverse geocoding; expose complete candidate snapshots without clearing the camera's last-known-good snapshot on transient failure. Keep the existing authenticated backend reverse-geocoding endpoint and `AttendanceReverseGeocoder` provider chain unchanged.

**Tech Stack:** Laravel, PHP, JavaScript ES modules, Alpine.js, Node.js built-in test runner, Pest/PHPUnit feature tests.

**Spec:** `docs/superpowers/specs/2026-11-13-attendance-camera-location-design.md`

## Global Constraints

- Camera startup waits up to 20 seconds for a complete accurate-coordinate/address snapshot. If it is not ready, the camera opens and location acquisition/geocoding continues asynchronously.
- Reverse geocoding remains asynchronous and must not extend the 20-second startup budget.
- Employee capture remains available when GPS or reverse geocoding is unavailable.
- When no address has been resolved in the active session, display `Alamat tidak ditemukan` and submit `address_snapshot = null`.
- Valid GPS coordinates may still be submitted when reverse geocoding fails; missing GPS means coordinate metadata remains null.
- A complete candidate snapshot is promoted atomically: latitude, longitude, accuracy, measured timestamp, and address must belong to the same GPS reading.
- Once promoted, the session snapshot remains stable despite GPS freshness expiry, geolocation errors, or reverse-geocoding failures.
- Clear the sticky snapshot only when the camera session ends.
- Geoapify remains primary; Nominatim remains fallback. Preserve the current provider order, Nominatim headers/User-Agent/contact configuration, timeout, rate limit, parsing, and five-minute coordinate cache.
- All reverse-geocoding requests continue through the existing backend endpoint; do not call either provider directly from browser code.
- Do not change attendance business rules or database schema.

## Review Focus

- Location permission denied versus location acquisition timeout: camera permission errors remain distinguishable, but a recoverable location timeout must not block camera opening.
- Geolocation reading arrives after camera opens: it may produce a candidate snapshot and promote it only after address resolution.
- Geoapify quota/HTTP/network failure: existing Nominatim fallback must still be attempted and returned when successful.
- New candidate reverse-geocoding finishes out of order: an older response must not overwrite a newer accepted snapshot or mix metadata from different readings.
- Camera stream ends during pending location/geocoding: late async completions must not repopulate a closed session's snapshot.

---

### Task 1: Preserve reverse-geocoding fallback with regression coverage

**Files:**
- Modify: `tests/Feature/AttendanceReverseGeocodeTest.php` only if additional regression coverage is needed.
- Reference without modification: `app/Services/AttendanceReverseGeocoder.php`

**Interfaces:**
- Consumes: existing authenticated route `attendance.reverse-geocode`.
- Produces: explicit regression proof that Geoapify failure falls back to Nominatim and that the provider order and current rate limit remain intact.

- [ ] **Step 1: Add a test for Geoapify quota/HTTP failure followed by Nominatim success.** Assert response address/provider are the Nominatim result and both provider requests occur in order.
- [ ] **Step 2: Run the focused test and verify the expected failure only if current coverage does not already prove the condition.** Existing test `falls back to Nominatim when Geoapify is unavailable` already covers HTTP 503; do not duplicate it without adding a distinct failure mode.
- [ ] **Step 3: Add a test for Geoapify empty/malformed address followed by Nominatim success only if not already covered.** Do not modify production geocoder code.
- [ ] **Step 4: Run `php artisan test tests/Feature/AttendanceReverseGeocodeTest.php`.** Expected: all tests pass and provider fallback is proven.
- [ ] **Step 5: Commit** with message `test: protect attendance reverse geocoder fallback`.

### Task 2: Make location tracker snapshots session-safe and sticky candidates

**Files:**
- Modify: `resources/js/components/location-tracker.js`
- Create or modify: `tests/js/location-tracker.test.js`

**Interfaces:**
- Consumes: `LocationTracker({ onChange, onError, reverseGeocodeUrl })`.
- Produces: current live GPS state plus complete candidate snapshots through the existing publish contract; no direct provider API access.

- [ ] **Step 1: Write tests for candidate snapshot promotion only after a non-empty address resolves.** Assert each accepted snapshot is immutable and contains latitude, longitude, accuracy, measuredAt, receivedAt, and address from one reading.
- [ ] **Step 2: Write tests that a failed geocode for a later reading does not erase the last accepted snapshot.**
- [ ] **Step 3: Write a test that out-of-order geocode responses cannot replace a newer accepted snapshot.**
- [ ] **Step 4: Run `node --test tests/js/location-tracker.test.js`.** Expected: new tests fail against the current tracker behavior where a failed/new request clears mutable address state and snapshot preparation resets the snapshot.
- [ ] **Step 5: Implement the smallest state-management change** so tracker publishes complete successful candidate snapshots without making camera-session state depend on the mutable live address field. Keep `MAX_ACCEPTABLE_ACCURACY_METERS = 100`, `MAX_READING_AGE_MS = 15_000`, retry constants, backend URL, request timeout, and existing cache behavior unchanged.
- [ ] **Step 6: Run the focused test again.** Expected: all tracker tests pass.
- [ ] **Step 7: Commit** with message `fix: preserve successful attendance location snapshots`.

### Task 3: Bound camera startup wait and allow capture without address

**Files:**
- Modify: `resources/js/components/attendance-camera.js`
- Create or modify: `tests/js/attendance-camera.test.js`
- Reference: `resources/js/components/attendance-photo.js`

**Interfaces:**
- Consumes: tracker state and complete candidate snapshots from Task 2.
- Produces: camera session snapshot used consistently by watermark rendering and submitted attendance metadata.

- [ ] **Step 1: Write a test that camera startup proceeds after a maximum 20-second location preparation budget even if GPS/geocoding remains pending.**
- [ ] **Step 2: Write a test that camera can capture with no address and displays `Alamat tidak ditemukan`.**
- [ ] **Step 3: Write a test that capture metadata uses the exact snapshot shown in the watermark; when no accepted address exists, submit null address while preserving valid coordinates if present.**
- [ ] **Step 4: Run `node --test tests/js/attendance-camera.test.js`.** Expected: tests fail against current mandatory `prepareSnapshot()` flow and capture guard.
- [ ] **Step 5: Implement a single 20-second startup budget** across location permission/access preparation and initial location candidate preparation; do not wait for reverse geocoding before opening the camera. Location failures/timeouts must not become camera-fatal, but explicit permission denial should retain the existing clear user-facing permission behavior where applicable.
- [ ] **Step 6: Remove the address-required capture guard.** Use null for the absent address snapshot; do not send an empty string as a substitute for null.
- [ ] **Step 7: Keep the best valid GPS coordinates independently of address availability and use one immutable session snapshot for both watermark and upload metadata.**
- [ ] **Step 8: Run `node --test tests/js/attendance-camera.test.js`.** Expected: all camera tests pass.
- [ ] **Step 9: Commit** with message `fix: allow attendance capture without resolved address`.

### Task 4: Verify sticky watermark and camera-session termination

**Files:**
- Modify: `resources/js/components/attendance-camera.js`
- Modify: `resources/js/components/location-tracker.js`
- Modify: `tests/js/attendance-camera.test.js`
- Modify: `tests/js/location-tracker.test.js`

**Interfaces:**
- Consumes: complete candidate snapshots and camera session identifier.
- Produces: a session-scoped last-known-good watermark snapshot that is cleared only when the camera session terminates.

- [ ] **Step 1: Write a test that a successfully displayed address remains visible after GPS reading age exceeds 120 seconds.**
- [ ] **Step 2: Write a test that a subsequent GPS error or reverse-geocoding failure does not clear the accepted snapshot.**
- [ ] **Step 3: Write a test that a newer fully resolved candidate atomically replaces the previous snapshot.**
- [ ] **Step 4: Write a test that explicit close, ended camera track, pagehide/hidden lifecycle termination, and unrecoverable camera error clear the snapshot; a location-only error does not.**
- [ ] **Step 5: Run focused JS tests and verify they fail before implementation.**
- [ ] **Step 6: Implement session-id guards for asynchronous GPS/geocode completion and clear the snapshot only through the camera-session termination path.** Camera switching must not clear the session snapshot.
- [ ] **Step 7: Run `node --test tests/js/attendance-camera.test.js tests/js/location-tracker.test.js`.** Expected: all tests pass.
- [ ] **Step 8: Commit** with message `test: cover attendance camera location session lifecycle`.

### Task 5: Full verification and branch review

**Files:**
- No intended production changes; address only verified regressions found during review.

- [ ] **Step 1: Run `npm run test:js`.** Expected: entire JavaScript suite passes.
- [ ] **Step 2: Run `php artisan test tests/Feature/AttendanceReverseGeocodeTest.php`.** Expected: all reverse-geocoder regression tests pass.
- [ ] **Step 3: Run `npm run build`.** Expected: production assets build successfully.
- [ ] **Step 4: Run the repository's relevant Laravel attendance feature tests identified during implementation.** Expected: no attendance workflow regressions.
- [ ] **Step 5: Review the complete diff against the design spec, with special attention to provider fallback, session boundaries, null address persistence, and coordinate/address atomicity.**
- [ ] **Step 6: Commit any required test-backed fixes and report any environment-limited checks explicitly.**
