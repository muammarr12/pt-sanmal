# SanMal Design System

**Status:** Maintained visual contract  
**Scope:** Admin, Employee, shared authenticated, Auth, and system UI  
**Locale baseline:** Indonesian (id-ID); domain timezone remains owned by the relevant workflow  
**Themes:** Light and Dark

## Product direction

SanMal is an operational workforce and attendance application. The interface should feel clear, dependable, efficient, and calm under frequent daily use. Visual consistency comes from shared tokens and component behavior—not from forcing every role or page into the same composition.

Use a restrained enterprise visual language: clear information hierarchy, purposeful density, readable typography, predictable spacing, and semantic color. Avoid decorative gradients, excessive shadows, arbitrary accent colors, and page-local design dialects.

## Typography

- **Interface/body:** Plus Jakarta Sans.
- **Numeric data:** IBM Plex Sans with tabular numerals through the canonical numeric utility.
- **Code/technical identifiers:** IBM Plex Mono only where monospaced alignment communicates meaning.
- Do not style incidental numbers in prose as numeric data.
- Preserve clear hierarchy through size, weight, line-height, and spacing rather than font-family proliferation.

## Color and theme

Use the SanMal semantic CSS tokens as the source of truth. Components must consume semantic roles rather than hardcoded palette values.

- **Surfaces:** page, sidebar, primary, card, secondary, inset, elevated. The global document canvas uses the page surface in both themes; the sidebar surface is reserved for the sidebar/navigation rail.
  - **Light Surfaces:** Page `#FAFBFC`, Sidebar `#CAD6E2`, Card `#FFFFFF`, Secondary `#EAF0F6`.
  - **Dark Surfaces (Deep Slate Navy):** Page `#080D1A`, Sidebar `#0B1120`, Card/Primary `#0F172A`, Secondary/Inset `#162234`, Elevated `#1C2B42`, Border `#1E2E44`. Menggantikan tone muddy blue dengan slate navy yang elegan dan kontras nyaman di mata.
- **Text:** primary, secondary, muted, sidebar, and semantic feedback text.
- **Borders/controls:** shared border and control-border tokens.
- **Brand:** SanMal blue and yellow only for brand or explicitly defined emphasis.
- **Feedback:** success, warning, danger, and info; never communicate status by color alone.
- **Domain status:** Attendance, Overtime Operational, and Overtime Approval use distinct domain token names mapped to the shared semantic palette. The audited registry and migration map live in [Domain Status Tokens](docs/ui/DOMAIN-STATUS-TOKENS.md). Keep approval and operational state separate.

Light and Dark must preserve the same semantic hierarchy. Theme initialization must apply the persisted appearance before application styles are loaded. Switching themes is an atomic semantic color change: shared controls and buttons must not animate foreground, surface, or border colors independently of the page. Keep subtle transitions for non-theme interaction feedback such as focus elevation where useful; never create intermediate incorrect colors or layout shifts. Reduced-motion preferences take precedence.

- **Tactile Feedback (`.sanmal-press`):**
  - Elemen interaktif sentuh (misalnya tombol aksi mobile, floating dock, chip filter) menggunakan kurva transisi mikro `transform 150ms cubic-bezier(0.16, 1, 0.3, 1)` dan reduksi skala halus saat ditekan (`active:scale-[0.97]`).
  - Dinonaktifkan secara otomatis pada lingkungan `prefers-reduced-motion: reduce`.

## Layout and spacing

- `x-ui.page` is the canonical owner of outer page width, centering, responsive horizontal gutters, and page-level vertical rhythm.
- Preserve intentional spacing inside cards, sections, forms, and domain compositions.
- Page width and density may vary by workflow; do not stretch focused forms or constrain dense operational views without reason.
- Responsive layouts must be designed for 360px, 768px, and 1280px baseline widths, with additional checks for long content and 200% zoom.
- Define component and container sizing intentionally: min/max width, intrinsic content size, flexible growth/shrink, consistent control heights, and readable line lengths. Do not fix overflow by shrinking text or hiding essential content.
- Grid and Flexbox are composition tools, not visual patches. Define the intended columns, gaps, alignment, wrapping, min-width behavior, and breakpoint transition. Check both the parent layout and the component's own intrinsic sizing at every usage.
- At narrow widths, choose a deliberate stack/wrap/card/scroll strategy based on data semantics; preserve all important values and actions. Dense comparison tables may scroll, while independent record summaries may become cards.
- Keep scroll ownership explicit. A table's internal scrolling must not clip sibling forms or the shared page shell.

## Shape, elevation, and shadow paradigm

- **Soft Layered Shadows over Borders:**
  - Kartu kontainer, modal, popover, dan panel floating mengadopsi bayangan berlapis modern (*soft layered shadow*) menggantikan garis batas kaku.
  - **Card / Surface Default:** `shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]` dengan radius `rounded-xl`.
  - **Card Interaktif / Hover:** `hover:shadow-[0_8px_24px_-4px_rgba(14,59,107,0.12),0_2px_6px_rgba(0,0,0,0.06)] hover:-translate-y-0.5 transition-all duration-200`.
  - **Modal, Dropdown, Dialog:** `shadow-2xl` dengan radius `rounded-2xl` dan `backdrop-blur-sm`.
  - Pada Dark mode, shadow secara alami diredam dan digantikan dengan elevasi kontras surface (`dark:bg-sanmal-surface-card-dark`, `dark:bg-sanmal-surface-elevated-dark`).
- Icons must have consistent size, alignment, and accessible labels when they are the only control content.
- Interactive targets must remain comfortable on touch; important touch controls should aim for approximately 44px.

## Component styling

Extend canonical owners before introducing new component dialects. Use explicit, business-named variants only when the workflow requires a real distinction.

- Buttons separate **intent** (brand, neutral, success, warning, info, danger) from **emphasis** (solid, outline, ghost/link).
- Shared button foreground and danger-state colors must resolve through the theme-aware `--sanmal-button-*` tokens in `resources/css/app.css`; button component rules must not embed palette literals. Brand buttons continue to use the canonical brand tokens.
- Brand-blue active filter states that intentionally retain the canonical blue fill use `--sanmal-brand-blue-foreground` for their foreground; do not hardcode white text/dots beside a brand token.
- Form fields share label, description, error, focus, disabled, and busy states.
- Badges and status indicators use semantic tone and retain readable text/icon cues.
- Cards, tables, navigation, feedback, dialogs, popovers, and date controls follow the maintained UX contract.
- Global Laravel and Livewire pagination uses compact, low-emphasis square controls with a 44px minimum touch target, clear current-page state, visible keyboard focus, and no decorative elevation.
- Loading, empty, no-results, error, and disabled states reserve stable geometry and do not cause content jumps.
- A reusable component's sizing, spacing, alignment, and responsive behavior must be consistent across every active route consumer before that component is considered complete. Role-specific composition may differ only when its domain purpose justifies the difference.


## Component-first and route-composition completion

SanMal uses a component-first, cross-route completion strategy during T6–T8:

- When a shared component or repeated pattern is selected, inventory all active consumers across Admin, shared authenticated, Employee, and Auth routes. Finish the canonical owner and every consumer in one component slice; do not leave sibling pages for a later pass.
- The component slice includes visual sizing, internal spacing, typography, alignment, width constraints, content wrapping, grid/flex parent integration, responsive behavior, and applicable interaction states in Light and Dark.
- Once the shared dependencies are complete, finish page-specific composition for the active workflow: container width, vertical rhythm, information hierarchy, section grouping, grid/flex structure, action placement, table/card representation, and responsive transitions.
- A shared component can be globally complete while a page remains pending composition. A page is not refined until both levels are complete.
- A unique domain composition is allowed when semantics or task needs require it; document the reason and preserve accessibility, responsive, theme, and interaction invariants.
- T9 is a final regression and visual-acceptance gate. Known sizing, grid/flex, overflow, or responsive defects must be fixed in T6–T8, not deferred to T9.

### Minimum visual review for each component slice

- Consistent dimensions, spacing, line-height, icon alignment, and content constraints across every consumer.
- Parent/child grid and flex behavior at 360px, 768px, and 1280px, including wrapping, min-width, gaps, alignment, and overflow.
- Long labels, translated Indonesian copy, empty/error/busy content, and wide numeric or tabular data.
- Light/Dark contrast and selected, focus, disabled, and busy states.
- Keyboard, touch target, reduced-motion, and zoom behavior where applicable.

## Component ownership and variants

- Flux supplies the underlying accessible UI primitives; the SanMal x-ui family is the preferred application-facing API where a wrapper already exists.
- Domain component families (Admin, Employee, attendance, dashboard, and Auth) may own composition and domain mapping, but should reuse generic control behavior rather than fork it.
- Keep deliberate interaction distinctions: Alpine-local dialogs use x-ui.modal; Livewire named dialogs use flux:modal; modal filter panels and inline disclosure filter cards remain separate patterns.
- Button appearance combines a semantic intent with an emphasis level. Use the existing SanMal button variants and semantic tokens; do not add screen-local button styles or undocumented variants.
- No universal table, generic link, generic loading, or generic popover wrapper is implied. Prefer semantic HTML or Flux when appropriate and document a repeated gap before creating a shared owner.
- A domain-specific exception must preserve the shared accessibility, responsive, theme, reduced-motion, and interaction invariants and have a clear business reason.


## Date and time presentation

- The canonical owner for app-owned date-only inputs is the shared `x-ui.date-picker` Blade component backed by `resources/js/components/date-picker.js`; page adoption remains staged across T6–T8.
- The canonical datepicker supports `single` and `range` modes.
- Display uses Indonesian month names and the `j F Y` format; range endpoints use the `sampai` separator. Hidden form/Livewire values remain `Y-m-d` and preserve the existing endpoint names.
- Optional `min-date` / `max-date` constraints are workflow-owned; never impose a global future-date maximum.
- Empty and partial range values must be restored without silently sorting invalid/reversed backend values. Clear removes both endpoints.
- A date range is represented by one visible UI field while preserving the existing backend field names, values, validation, URL state, and timezone/date-only semantics.
- Independent domain dates (for example, a start date and end date that represent separate attributes rather than a period filter) remain separate single-date fields.
- Date-time, time, month, and week inputs must be inventoried separately and assigned an explicit owner; do not silently change their data semantics.
- Locale, display format, parsing, serialization, and timezone behavior must follow the domain contract. Date-only values must not be shifted by timezone conversion.
- The Employee Week Date Strip remains a distinct presentation/navigation component and is not replaced by Flatpickr.

## Information hierarchy and page composition

Page composition may change when an audit identifies unclear priority, duplicated information, poor grouping, excessive cognitive load, or a workflow that is difficult to complete.

Allowed improvements include:
- Reordering sections and grouping related information.
- Clarifying page title, context, primary action, and secondary actions.
- Improving filter placement, progressive disclosure, and responsive information density.
- Making important status, date, identity, and next-step information easier to scan.
- Removing genuinely redundant presentation when the underlying information and workflow remain intact.

Any material workflow change, domain rule, authorization, validation contract, data mutation, route contract, or backend API change requires separate owner approval. Preserve role-specific needs and operational context.

## Accessibility and interaction

Target WCAG 2.2 AA for owned UI. Use semantic buttons and links, visible keyboard focus, accessible names, associated field errors, keyboard-equivalent interactions, sufficient contrast, and reduced-motion support. Dialogs must define focus placement, Escape behavior, background interaction, and focus restoration. Hover must never be the only way to discover or use an action.

## Governance

1. Resolve canonical ownership before implementing a repeated capability.
2. Update this document when a visual-system decision changes.
3. Update `docs/ui/UX-CONTRACT.md` when behavior or interaction contracts change.
4. Update `docs/ui/COMPONENT-OWNERSHIP.md` and `docs/ui/PAGE-ADOPTION-MATRIX.md` as owners and adoption evidence change.
5. Do not add a competing library or dependency without a documented gap analysis and explicit owner approval.
6. Production must continue to work from prebuilt assets without Node.js/npm/Vite running on the hosting account.
