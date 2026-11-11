# UI Redesign — Developer & AI Agent Guide

Mulai dari [master implementation plan](../superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md). Dokumen tersebut adalah satu-satunya roadmap, task ledger, dan sumber status program UI Redesign.

## Urutan membaca

1. [Master implementation plan](../superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md) — task, dependency, acceptance, status, dan next step.
2. [Repository agent rules](../../AGENTS.md) — workflow wajib dan protected contracts.
3. [Visual system](../../DESIGN.md) — token, typography, Light/Dark, dan dialek Admin/Employee.
4. [UX contract](UX-CONTRACT.md) — interaction dan accessibility behavior.
5. [Component ownership](COMPONENT-OWNERSHIP.md) — owner komponen Blade, Flux, Alpine, dan JavaScript.
6. [Page adoption matrix](PAGE-ADOPTION-MATRIX.md) — route/page coverage dan status adoption.
7. [UI foundation QA](UI-FOUNDATION-QA.md) — evidence, command, dan unresolved QA.
8. [Domain status tokens](DOMAIN-STATUS-TOKENS.md) — mapping presentasi status domain.
9. [Semantic color audit](SEMANTIC-COLOR-AUDIT.md) — hasil migrasi token dan pengecualian.

## Workspace saat ini

- Branch kerja: `feature/ui-foundation-standardization`
- Target integrasi: `feature/ui-redesign`
- Umbrella PR: [#41](https://github.com/leonsmith128/pt-sanmal/pull/41)
- Branch kerja adalah workspace integrasi, bukan roadmap terpisah.
- Jangan membuat branch/worktree baru, merge, rebase, atau mengubah base PR tanpa persetujuan owner.
- Periksa divergence dan commit aktual sebelum keputusan integrasi.

## Task aktif

**T6 — Admin workflow refinement menggunakan component-first global slices.** T5 telah diterima owner sebagai fondasi behavior-safe. Saat mengerjakan komponen reusable dari halaman Admin, inventarisasi dan selesaikan seluruh consumer komponen itu pada 40 route aktif sebelum menutup component slice. Setelah itu, selesaikan komposisi layout setiap route Admin. Lanjutkan pola yang sama pada T7 Employee/shared dan T8 Auth/system.

## Aturan inti

- Light dan Dark tetap didukung.
- Admin menggunakan dialek Instrumen Presisi; Employee menggunakan Hangat Operasional.
- Perluas owner Flux dan `x-ui.*` yang sudah ada; jangan membuat sistem komponen paralel.
- Lindungi route, authorization, validation, Livewire state/event, query/filter/sort/pagination/export, date/timezone, attendance, camera/GPS, dan audit behavior.
- Source adoption bukan visual refinement atau runtime verification. Matrix memiliki status terpisah untuk visual/layout refinement. Catat test, Pint, build, browser, dan device QA hanya jika benar-benar dijalankan dan buktinya terkait commit.
- Jangan menyelesaikan component hanya pada halaman tempat component ditemukan; semua consumer di seluruh route harus konsisten dalam sizing, spacing, grid/flex, dan responsivitas.
- T9 adalah final regression/visual gate, bukan tempat menunda perbaikan layout yang sudah diketahui.
- Jika dokumen ini berbeda dari source atau keputusan owner terbaru, verifikasi dan perbarui dokumen aktif; jangan menghidupkan kembali kontrak lama.
