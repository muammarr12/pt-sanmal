# Dokumentasi PT SanMal

Pintu masuk dokumentasi repository. Mulai dari ringkasan, lalu buka hanya panduan yang relevan dengan pekerjaan.

## Mulai di sini

1. [Repository README](../README.md) — tujuan aplikasi dan stack.
2. [Project Status](PROJECT-STATUS.md) — status repository, risiko, dan kesiapan production.
3. [AI Agent Rules](../AGENTS.md) — aturan kerja wajib.
4. [Architecture & Development](ARCHITECTURE-AND-DEVELOPMENT.md) — struktur Laravel/Livewire, route, domain, dan testing.
5. [SanMal UI Redesign — Master Plan](superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md) — satu-satunya implementation plan aktif untuk seluruh program UI Redesign.
6. [UI Redesign Handoff](ui/redesign/HANDOFF.md) — landing page ringkas untuk AI agent dan junior developer.

## UI Redesign — sumber aktif

| Dokumen | Sumber kebenaran untuk |
|---|---|
| [Master Implementation Plan](superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md) | Task order, dependency, current status, next task, acceptance, progress ledger |
| [Application-wide UI/UX Design](superpowers/specs/2026-11-11-application-wide-ui-standardization-design.md) | Approved product/design direction and protected UX decisions |
| [DESIGN.md](../DESIGN.md) | Visual system, design tokens, typography, Light/Dark, role dialects |
| [UX Contract](ui/UX-CONTRACT.md) | Canonical interaction, accessibility, and component behavior |
| [Component Ownership](ui/COMPONENT-OWNERSHIP.md) | Canonical Blade/Flux/Alpine/JavaScript owners and usage boundaries |
| [Page Adoption Matrix](ui/PAGE-ADOPTION-MATRIX.md) | Active page inventory, adoption and verification state |
| [UI Foundation QA](ui/UI-FOUNDATION-QA.md) | Source audit, local command instructions, QA evidence, unresolved blockers |
| [Domain Status Tokens](ui/DOMAIN-STATUS-TOKENS.md) | Attendance, Overtime Operational, and Overtime Approval presentation mapping |
| [Semantic Color Audit](ui/SEMANTIC-COLOR-AUDIT.md) | Source-to-token migration and documented exceptions |
| [Redesign QA log template](ui/redesign/QA-LOG-TEMPLATE.md) | Reusable evidence format for page/workflow QA |
| [Redesign baseline findings](ui/redesign/F0-BASELINE-FINDINGS.md) | Historical baseline findings and their disposition |

## Pilih dokumen berdasarkan pekerjaan

| Jika pekerjaanmu... | Mulai dari |
|---|---|
| Memulai task UI Redesign apa pun | Master Implementation Plan → AGENTS.md → dokumen kontrak yang relevan |
| Mengubah komponen reusable | Master Plan (T5) → Component Ownership → UX Contract → source dan focused tests |
| Mengubah halaman Admin/Employee/Auth | Master Plan (T6–T8) → Page Adoption Matrix → spec/audit khusus halaman bila ditautkan |
| Mengubah tema, warna, typography, atau layout global | Master Plan (T0–T4) → DESIGN.md → Semantic Color Audit / UI Foundation QA |
| Memeriksa status test/build/browser | UI Foundation QA dan evidence ledger pada master plan |
| Mengubah aturan bisnis atau struktur Laravel | Architecture & Development + domain spec terkait + AGENTS.md |

Tidak perlu membaca semua dokumen pendukung untuk setiap task. Master plan menunjukkan dokumen mana yang perlu dibuka untuk task aktif. Source code dan test pada branch yang sedang diperiksa tetap menjadi acuan implementasi aktual.

## Dokumentasi teknis lain

| Dokumen | Kegunaan |
|---|---|
| [Attendance Phase 2 Spec](attendance-phase-2-spec.md) | Spesifikasi domain absensi |
| [Attendance Phase 2 Audit](attendance-phase-2-audit.md) | Audit implementasi domain absensi |
| [Attendance Google Drive Backup](attendance-google-drive-backup.md) | Catatan backup Google Drive |

## Aturan source of truth dan konflik

1. Source code, route definitions, automated tests, dan workflow CI pada branch yang diperiksa adalah bukti implementasi aktual.
2. `AGENTS.md` adalah aturan repository yang wajib diikuti.
3. Master Implementation Plan adalah satu-satunya sumber urutan task dan status program UI Redesign.
4. Application-wide UI/UX Design, `DESIGN.md`, dan `docs/ui/UX-CONTRACT.md` adalah sumber keputusan desain dan interaksi aktif.
5. Component Ownership dan Page Adoption Matrix menjelaskan owner serta cakupan; UI Foundation QA menyimpan bukti, bukan asumsi.
6. Dokumen yang ditandai superseded/historical tidak boleh dipakai untuk mengesampingkan keputusan aktif. Jangan mempertahankan duplikasi; perbaiki dokumen aktif yang menjadi sumber konflik.
