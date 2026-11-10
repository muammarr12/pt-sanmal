# SanMal UI Redesign — Handoff (F1+)

Mulai dari sini untuk pekerjaan F2–F6.

## Current focused task — Admin Employee Management

- Design spec: `docs/superpowers/specs/2026-11-10-admin-employee-management-redesign-design.md`
- Implementation plan: `docs/superpowers/plans/2026-11-10-admin-employee-management-redesign.md`
- Audit report: `docs/ui/redesign/AUDIT-F3-admin-employee-management.md` — source/contract findings; no production code changed during audit.
- Scope: Admin employee index, create, edit.
- Product decisions: phone tampil di index saja dan tidak masuk search; desktop index dapat sort pada Akun, Nomor, Role, dan Jabatan (owner-approved scope extension 2026-11-10); edit memakai satu workspace dengan divider; Superadmin dapat mengubah role Employee/Admin dari Edit (bukan role Superadmin); credential tetap reveal on-demand.
- Spec, plan, implementasi, dan audit remediation saat ini berada pada branch `feature/admin-employee-management-redesign` (PR #39). Perubahan implementasi telah menjadi bagian dari branch ini; tidak ada lagi asumsi PR implementasi bertingkat untuk task ini.
- QA report: `docs/ui/redesign/QA-F3-admin-employee-management.md`. Audit remediation S-01–S-04 dan P-01 telah diterapkan; build dan browser QA tetap NOT RUN sampai tersedia environment runtime.

## Sumber resmi

- Spec: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md`
- Plan F0/F1: `docs/superpowers/plans/2026-11-08-ui-redesign-f0-f1.md`
- Baseline findings: `docs/ui/redesign/F0-BASELINE-FINDINGS.md`
- QA template: `docs/ui/redesign/QA-LOG-TEMPLATE.md`
- Audit konsistensi teks/surface: `docs/ui/redesign/TEXT-SURFACE-COLOR-AUDIT.md`

## Aturan eksekusi

- Setiap fase shippable; tidak ada half-skinned page.
- Kontrak terlindungi pada instruksi repository yang berlaku tidak boleh berubah.
- QA perangkat nyata (kamera/GPS) milik owner; bukan penghalang mulai fase berikutnya.
- Bukti QA dicatat per fase pada `docs/ui/redesign/QA-F{n}-{slug}.md`.
- Dokumen V1 diarsipkan di `docs/ui/v1-archive/` (baca sebagai sejarah).
- Selalu ikuti `AGENTS.md` terbaru untuk branch isolation, base branch, tema, test, dan workflow. Catatan historis pada dokumen fase tidak mengesampingkan instruksi repository yang lebih baru.

## Catatan desain terkini

- Teks utama/sekunder/muted harus memakai token semantic SanMal, bukan warna netral Tailwind secara langsung.
- Teks muted tidak boleh diturunkan opacity-nya lagi; pilih token sesuai tingkat hierarchy.
- Date/time controls memakai foreground token utama; popup native tetap mengikuti browser/OS.
- Utility netral legacy di dalam dialek admin/employee sementara dipetakan melalui compatibility layer di `resources/css/app.css`; view baru wajib memakai token secara eksplisit.
- Admin menggunakan dialek Instrumen Presisi; Employee menggunakan dialek Hangat Operasional.
- Tema mengikuti `AGENTS.md` aktif. Jika dokumen historis menyebut kebijakan tema yang berbeda, instruksi repository terbaru menjadi acuan.

## Fase berikutnya

- F2 Employee mobile (dialek Hangat)
- F3 Admin data master, termasuk task manajemen pegawai yang dispesifikasikan di atas
- F4 Admin operasional
- F5 Shared & auth
- F6 QA menyeluruh
