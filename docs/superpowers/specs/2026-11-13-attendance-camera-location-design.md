# Attendance Camera Location Snapshot Design

**Date:** 2026-11-13  
**Branch:** `fix/attendance-camera-location-snapshot`  
**Base:** `main` at `90a7001b674732bb52b343f87f357fa6d975d783`

## Intent

Make employee attendance photo capture reliable when GPS acquisition or reverse geocoding is slow or temporarily unavailable, while keeping the location watermark stable for the entire camera session.

## Goals

- Camera startup waits for location preparation for at most 20 seconds, then opens the camera even when no usable location/address is available.
- The employee can capture a selfie when location or reverse geocoding is unavailable.
- When no address is available, the watermark displays `Alamat tidak ditemukan` and the persisted address snapshot is `null`.
- Once a valid location-and-address snapshot is established during a camera session, temporary GPS/geocoding failures do not erase it.
- A replacement snapshot is published atomically: coordinates, accuracy, timestamp, and address must describe the same GPS reading.
- The snapshot remains stable until the camera session actually ends; capture metadata corresponds to the snapshot shown on the captured photo.

## Reverse-Geocoding Provider Contract (Must Preserve)

The existing provider fallback is an explicit requirement and must remain unchanged:

1. Attempt Geoapify first.
2. If Geoapify cannot provide a usable address for any reason (including missing API key, exhausted credits/quota, HTTP error, timeout/network exception, or empty/malformed result), attempt OpenStreetMap Nominatim.
3. Return the Nominatim address when its request succeeds; return a null address only when both providers fail or return no usable address.
4. Preserve the existing Nominatim request headers, User-Agent/contact configuration, timeout, rate limiting, response parsing, and five-minute coordinate cache unless a separately approved change is required.
5. Do not bypass the backend geocoder from the browser, call Geoapify directly from client code, remove Nominatim, reorder the providers, or silently change provider-selection semantics.
6. The sticky camera snapshot may only be promoted when the existing backend endpoint returns a usable address. If both providers fail, keep any earlier valid session snapshot; if no earlier snapshot exists, show `Alamat tidak ditemukan` and submit a null address snapshot.

## Non-goals

- Replacing Geoapify or redesigning the reverse-geocoding backend.
- Changing the Geoapify-first, Nominatim-fallback provider order or fallback behavior.
- Changing attendance validation, attendance business rules, or database schema unless implementation reveals a concrete contract defect.
- Treating reverse-geocoding failure as proof that valid GPS coordinates do not exist. Valid coordinates may still be persisted while the address remains null.

## Existing System Constraints

- The client uses the existing `attendance-camera.js` and `location-tracker.js` modules.
- The existing reverse-geocoding endpoint/service and attendance metadata persistence remain the integration path.
- Existing GPS freshness/accuracy thresholds remain in force for selecting candidate readings; they must not expire a snapshot already accepted for the active camera session.
- Camera closure/session termination is the boundary at which the sticky snapshot is cleared.

## Approaches Considered

1. **Require a complete location snapshot before opening camera without a deadline.** Rejected because GPS or geocoding can stall indefinitely. The selected approach waits for a complete snapshot for at most 20 seconds.
2. **Use only the latest live GPS/address state for the watermark.** Rejected because temporary GPS freshness loss or geocoding failure can make an already displayed address disappear.
3. **Keep a session-scoped last-known-good snapshot and replace it only after a complete new snapshot succeeds.** Selected because it satisfies the startup and persistence behavior while keeping photo watermark and submitted metadata consistent.

## Behavioral Contract

1. Start location acquisition and wait up to 20 seconds for a complete snapshot containing accurate coordinates (accuracy ≤100 m) and a usable address. If no complete snapshot is available by the deadline, proceed with camera startup.
2. Reverse geocoding may complete within the same 20-second budget; it must never extend that deadline. If GPS or address is still unavailable at the deadline, camera startup proceeds while GPS acquisition and reverse geocoding continue asynchronously.
3. While the camera is active, a successfully resolved snapshot is sticky. Live reading expiration, temporary geolocation errors, and reverse-geocoding failures do not clear it.
4. A newer candidate replaces the current snapshot only after its reverse-geocoded address is successfully resolved. The entire snapshot is replaced as one unit.
5. If no address has been resolved in the session, show `Alamat tidak ditemukan`; persist `address_snapshot = null`. Persist valid GPS coordinates independently when available; if GPS is unavailable, location coordinate fields remain null.
6. Capture uses one snapshot consistently for the watermark and the metadata sent to the server.
7. Clear the session snapshot only when the camera session ends (explicit close, stream termination, page lifecycle termination, or unrecoverable camera error), not merely because a location request fails.

## Verification

- Add regression tests for the 20-second startup deadline, capture without address, sticky watermark after GPS/geocoding failures, atomic replacement after successful reverse geocoding, and snapshot clearing at camera-session end.
- Run focused JavaScript tests, the full JavaScript test suite, relevant Laravel feature tests, and production asset build where the environment supports them.
