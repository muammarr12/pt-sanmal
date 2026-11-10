# Employee Weekly Calendar UI Polish

## Intent
Improve the existing Employee attendance weekly calendar's visual arrangement without replacing its implementation or changing date-selection behavior. Keep the current Blade + Livewire weekly strip and monthly dialog; do not add Flatpickr or another calendar dependency.

## Goals
- Keep the selected month label and monthly-calendar trigger on one compact line.
- Place previous-week and next-week icon buttons at the far left and far right of the seven-day strip.
- Preserve seven evenly sized date buttons between the navigation controls, including on narrow screens.
- Keep the existing Today action available in the header.
- Preserve SanMal semantic colors, focus treatment, attendance indicators, and light/dark theme behavior.

## Non-goals
- No changes to Livewire date state, week calculation, month calculation, or attendance indicator semantics.
- No changes to the monthly calendar dialog's behavior or visual design beyond what is necessary to retain its trigger.
- No Flatpickr, new dependency, JavaScript calendar adapter, or Admin calendar redesign.
- No change to the shared component's Admin/Alpine interaction contract.

## Approaches
1. **Replace the weekly calendar/library** — rejected because the existing implementation already provides the required date-selection behavior and the user explicitly prefers keeping it.
2. **Polish the existing shared Blade component with an Employee-only presentation variant** — selected. It keeps Livewire and the seven-day data model intact, while avoiding accidental visual or behavioral changes to the Admin/Alpine consumer.

## Design decisions
- The Employee header remains a single horizontal row: month label with an adjacent icon-only monthly-calendar trigger on the left; Today remains a compact action on the right.
- The Employee week strip becomes a nine-column layout: previous-week icon button, seven equal date cells, next-week icon button. Navigation controls are visually quiet, have accessible names, visible keyboard focus, and stable hit areas.
- Date cells retain their existing selected/today states and indicator component.
- Use existing SanMal tokens and established Tailwind conventions; do not introduce new palette values or global design tokens.
- The Admin/Alpine variant remains unchanged.

## Constraints
- Source branch: `feature/ui-redesign`.
- Implementation branch: `feature/employee-weekly-calendar-ui`.
- Component: `resources/views/components/attendance/calendar.blade.php`.
- Tests should verify Employee markup and ensure Admin/Alpine markup remains compatible.
- Run focused feature tests, Pint, and the production asset build where available. Browser visual verification remains separate and must not be claimed unless actually performed.
