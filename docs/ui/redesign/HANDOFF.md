# SanMal UI Redesign — Developer & AI Agent Handoff

> **Start here:** [SanMal UI Redesign Master Implementation Plan](../../superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md)

Dokumen ini adalah landing page singkat untuk developer dan AI agent. **Jangan membuat atau mengikuti master plan lain.** Urutan task, status, dependency, dan pekerjaan berikutnya hanya dicatat pada master plan.

## Current workspace

- Working branch: `feature/ui-foundation-standardization`
- Integration target: `feature/ui-redesign`
- Umbrella PR: [#41](https://github.com/leonsmith128/pt-sanmal/pull/41)
- Peran branch: workspace untuk perubahan UI Redesign yang akan diintegrasikan ke branch target; bukan program atau roadmap terpisah.
- Jangan membuat branch/worktree baru, merge, rebase, atau retarget PR tanpa persetujuan owner.
- Periksa divergence dan commit aktual sebelum integrasi. Source branch target tetap menjadi acuan untuk membandingkan perubahan.

## Read only what the current task needs

1. [Master plan](../../superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md) — satu-satunya task ledger program.
2. [AGENTS.md](../../../AGENTS.md) — aturan kerja wajib dan protected contracts.
3. [DESIGN.md](../../../DESIGN.md) — visual system, semantic tokens, Admin/Employee dialect.
4. [UX Contract](../UX-CONTRACT.md) — behavior and accessibility contracts.
5. [Component Ownership](../COMPONENT-OWNERSHIP.md) — canonical Blade/Flux/JS owners.
6. [Page Adoption Matrix](../PAGE-ADOPTION-MATRIX.md) — page coverage and adoption state.
7. [UI Foundation QA](../UI-FOUNDATION-QA.md) — test/build/browser evidence and unresolved QA.

Feature-specific design specs, audits, and QA reports are supporting detail only. Open them when the master plan or current task points to them; do not treat them as another program roadmap.

## Current next task

**T5.2 — Button contract hardening**, followed by **T5.3 — Field and Input**. Preserve current design, existing props/variants, Flux ownership, HTML semantics, attribute forwarding, and business behavior. Do not redesign screens while hardening these shared contracts.

## Current non-negotiable constraints

- Light and Dark themes remain supported.
- Admin uses Instrumen Presisi; Employee uses Hangat Operasional. Shared behavior does not require identical density/layout.
- Prefer existing Flux and `x-ui.*` owners; domain components compose them.
- Preserve route, authorization, validation, Livewire state/events, query/filter/sort/pagination/export, date/timezone, attendance, camera/GPS, and audit behavior.
- Do not add dependencies or a parallel component system without explicit owner approval.
- Source audit is not runtime QA. Only record tests, Pint, build, browser, and device checks as passed when actual evidence is supplied and tied to a commit.

## Historical documents

The original F0/F1 plan and standalone UI Foundation/application-wide plans are marked superseded and retained as link-safe historical pointers. The 2026-11-08 redesign spec and 2026-11-11 foundation spec are historical decision records; current theme and interaction decisions are governed by AGENTS.md, the current design authority, DESIGN.md, and UX-CONTRACT.md.
