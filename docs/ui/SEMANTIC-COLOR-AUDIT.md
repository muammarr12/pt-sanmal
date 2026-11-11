# Semantic Color Audit — T4

**Date:** 2026-11-11  
**Branch:** `feature/ui-foundation-standardization`  
**Authority:** `DESIGN.md` and `docs/ui/DOMAIN-STATUS-TOKENS.md`  
**Scope:** active Blade views, shared CSS, shared controls, status/feedback surfaces, focus/link states, overlays, and calendar styling.

## Audit result

The application palette was not changed. This pass replaces audited page-local Tailwind palette utilities with existing SanMal semantic roles and exposes the existing theme-aware roles as Tailwind v4 utilities where a view needs them.

The audit found no raw hex values in the 120 tracked Blade templates. The only inline style declarations found in Blade were non-color layout styles or existing semantic CSS-variable declarations. Literal hex values in `resources/css/app.css` are retained in the central theme/token declarations (Tailwind compatibility palette, SanMal brand and semantic palette, Light/Dark surfaces/text/borders, button tokens, and Flux accent compatibility). They are the palette source of truth, not page-local component values.

## Source-to-semantic-role map

| Previous view-level treatment | Semantic role | Tailwind utility / owner |
|---|---|---|
| Green success text | Success text | `text-sanmal-success-text` |
| Red error/cancel text | Danger text | `text-sanmal-danger-text` |
| Amber warning text | Warning text | `text-sanmal-warning-text` |
| Blue informational text | Info text | `text-sanmal-info-text` |
| Zinc primary/secondary/muted text | Text hierarchy | `text-sanmal-text-primary`, `text-sanmal-text-secondary`, `text-sanmal-text-muted` |
| Blue links and hover | Link / link-hover | `text-sanmal-link`, `hover:text-sanmal-link-hover` |
| Blue focus outline | Focus | `focus-visible:outline-sanmal-focus` |
| Amber/green/red status dots | Warning/success/danger | `bg-sanmal-warning`, `bg-sanmal-success`, `bg-sanmal-danger` |
| Amber/green/red/info callout surfaces | Theme-aware feedback surface | `bg-sanmal-warning-surface`, `bg-sanmal-success-surface`, `bg-sanmal-danger-surface`, `bg-sanmal-info-surface` |
| Brand-blue active filter foreground | Brand-blue foreground | `text-sanmal-brand-blue-foreground`, `bg-sanmal-brand-blue-foreground` for active status markers |
| Generic attendance-history status mapping | Domain semantic tone | `success`, `warning`, `info`, `danger`, `neutral` passed to `x-ui.badge` |

The new Tailwind aliases in `@theme inline` reference the existing Light/Dark custom properties; they do not introduce new palette values. The brand-blue foreground token aliases the existing white foreground used with the existing brand-blue fill.

## Files migrated

- Shared views/components: auth session status, dashboard stat card, metadata item, photo preview focus state, application shell/sidebar, and attendance camera feedback/fallback states.
- Admin workflows: attendance-correction, leave-request, and overtime-request status filter markers; correction status badge tones; overtime warning/success surfaces.
- Employee workflows: attendance-history status badge tones, warning note, detail-link hover/focus; leave/overtime cancellation and validation feedback; attendance informational, warning, link, and validation states; account-security success feedback.
- Shared theme: semantic feedback surface aliases, focus/link aliases, and brand-blue foreground alias in `resources/css/app.css`.
- Regression coverage: `tests/Feature/UiSemanticColorUtilityTest.php` and `tests/js/attendance-photo.test.js`.
- Attendance evidence watermark: replaced its page-independent `#f4c542` divider with the existing `--color-sanmal-brand-yellow` theme token, preserving the canonical brand palette.

## Reviewed interaction and domain areas

- **Badges:** `x-ui.badge` already translates semantic tones to Flux colors and retains SanMal semantic badge classes. Existing enum color compatibility remains supported.
- **Status markers:** Admin quick-filter dots now use semantic feedback colors; labels remain visible. Attendance history maps leave/permission to info, incomplete/sick to warning, absent/review to danger, and unknown/no-record to neutral.
- **Links and focus:** audited employee attendance and history links now use link/link-hover and focus tokens. Photo preview focus uses the semantic focus utility.
- **Icons:** audited colored icon usages inherit semantic text roles or use existing brand/neutral roles; no new icon palette was introduced.
- **Selected/active states:** active request filters use the existing brand-blue fill with an explicit semantic foreground token; calendar selection continues to use the existing accent/selected tokens.
- **Charts:** no page-owned chart color declarations or chart palette definitions were found in the audited active Blade/CSS sources. Any future chart must define an explicit data-visualization semantic palette rather than borrow arbitrary status colors.
- **Overlays:** camera error/loading overlays and photo-preview scrim remain deliberately dark/high-contrast overlays. Their foreground/scrim contrast is part of the media/dialog treatment, not a page surface token. The photo evidence watermark now reads the canonical brand-yellow CSS token; fixed white text and its neutral black text shadow remain for legibility over arbitrary captured imagery.
- **Calendar:** existing attendance calendar and Flatpickr selected/marker styles already consume semantic status, surface, focus, and accent tokens; no behavior or marker vocabulary changed.

## Intentional exceptions

1. The attendance camera uses `bg-zinc-900` / `bg-zinc-950` for the live-video and control-chrome backdrop. This is a deliberately dark media surface that must remain legible over arbitrary camera imagery. It is not an application page/card surface. White controls and the translucent black busy scrim are part of this same overlay contract.
2. Photo preview uses a translucent black modal scrim. The dialog surface itself uses SanMal card/border tokens.
3. Neutral translucent RGB values in CSS `box-shadow` declarations are elevation/pressed-state effects, not text, border, or component surface colors. They were retained to preserve existing elevation appearance.
4. The attendance watermark retains fixed white text and a neutral translucent black shadow because the captured photo can contain arbitrary imagery; its accent now uses the canonical brand-yellow token.
5. Literal colors in the `@theme`, `:root`, and `.dark` token declarations remain the canonical palette values. Tailwind's zinc compatibility palette and Flux accent compatibility aliases remain centralized; they are not permission for new view-level palette utilities.

## Verification still required

The GitHub source-editing environment cannot run the repository's PHP, Pint, Node test suite, Vite, or browser runtime. The new regression tests have been authored but must be run locally; do not treat source edits as a passing test or visual QA result.

Run:

```bash
php artisan test tests/Feature/UiSemanticColorUtilityTest.php tests/Feature/UiSemanticButtonColorTokenTest.php tests/Feature/UiBadgeComponentTest.php tests/Feature/AttendanceCalendarIndicatorTest.php tests/Unit/DomainStatusPresentationTest.php
vendor/bin/pint --test tests/Feature/UiSemanticColorUtilityTest.php resources/views/components/auth-session-status.blade.php resources/views/components/dashboard/stat-card.blade.php resources/views/components/ui/metadata-item.blade.php resources/views/components/ui/photo-preview.blade.php resources/views/components/attendance/camera.blade.php resources/views/layouts/app.blade.php resources/views/layouts/app/sidebar.blade.php resources/views/pages/admin/attendance-corrections/index.blade.php resources/views/pages/admin/leave-requests/index.blade.php resources/views/pages/admin/overtime-requests/index.blade.php resources/views/pages/admin/overtime-requests/show.blade.php resources/views/pages/employee/attendance-history/index.blade.php resources/views/pages/employee/leave-requests/index.blade.php resources/views/pages/employee/overtime-requests/index.blade.php resources/views/pages/employee/⚡attendance.blade.php resources/views/pages/settings/⚡security.blade.php resources/views/pages/auth/forgot-password.blade.php
npm run build
```

Then inspect Light and Dark at 360px, 768px, and 1280px for status filters, badges, warning/success notes, links/focus rings, camera permission/error/loading states, and photo preview. Confirm that status remains readable without color alone and that theme changes do not expose intermediate or low-contrast states.

**T4 source migration is implemented; T4 acceptance remains pending the owner-run commands and visual contrast review above.**
