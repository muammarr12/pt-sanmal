# Employee Dashboard Copy and Density Refinement

**Status:** Approved; implementation committed; runtime verification pending  
**Target branch:** `fix/attendance-camera-location-snapshot`

## Intent

Refine the employee mobile dashboard so employees can understand their attendance status and navigate common tasks quickly, using concise, natural Indonesian copy and less vertical repetition. Preserve the current section order, information, workflows, and visual identity.

## Goals

- Keep the existing employee dashboard section order and all current information and actions.
- Shorten visible headings, descriptions, and button labels where context already makes their meaning clear.
- Replace technical wording such as “clock-in”, “clock-out”, and “sesi kerja” with natural employee-facing Indonesian.
- Reduce excessive vertical space in the three daily time metrics by presenting them in a compact responsive layout where legibility permits.
- Keep status, dates, times, counts, warnings, and actionable next steps unambiguous.
- Preserve semantic HTML, accessible names, focus states, responsive behavior, and existing design tokens.

## Non-goals

- No section reordering, removal of features, or changes to navigation destinations.
- No changes to attendance calculations, statuses, authorization, validation, backend data, Livewire behavior, routes, or component contracts.
- No redesign of the mobile bottom navigation.
- No broad redesign of the admin dashboard or other employee pages.

## Approaches

1. **Targeted refinement (selected):** retain all sections and data, compact repeated vertical presentation, and shorten copy. This best fits the approved direction while minimizing regression risk.
2. **Aggressive consolidation:** merge or remove cards and supporting information. Rejected because it changes the information hierarchy and risks hiding context.
3. **Cosmetic-only copy pass:** shorten labels without improving the oversized time-metric layout. Rejected because it leaves the main mobile density issue unresolved.

## Decisions and implementation guidance

- Keep this order: identity header, today's attendance, monthly summary, my requests, quick access, recent activity.
- Suggested copy includes “Riwayat” instead of “Riwayat absensi”, “Profil” instead of “Profil pegawai”, “Jam kerja” instead of “Total jam kerja”, “Lembur” instead of “Total lembur”, and “Aktivitas terbaru” instead of “Aktivitas absensi terbaru”.
- Remove descriptions that repeat their section heading or are obvious from context, such as the monthly-summary subtitle and “Lima aktivitas terakhir”.
- Use natural phrasing: “Anda masih bekerja” and “Jangan lupa absen pulang”. Avoid technical clock terminology in visible employee copy.
- Preserve meaningful state distinctions: a missing clock-out must remain clearly “Belum tercatat”; provisional work/overtime totals and review warnings must remain identifiable.
- Present the three time metrics in a compact grid on mobile only when each cell remains readable at narrow widths; retain a safe responsive fallback for small viewports and longer localized values.
- Short visible labels must not weaken accessible names. Add or retain descriptive aria-labels only where icon or abbreviated text makes the action ambiguous.

## Constraints

- Work only on `fix/attendance-camera-location-snapshot`.
- Modify the employee dashboard view and focused feature tests; add this design note and an implementation plan.
- Follow the canonical UI/design contracts and existing Blade/Flux/Tailwind conventions.
- Verify with relevant Laravel feature tests and available formatting/static checks. If connector-only access prevents execution, report that explicitly rather than claiming tests passed.
