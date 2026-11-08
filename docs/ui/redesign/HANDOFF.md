# SanMal UI Redesign — Handoff (F1+)

Mulai dari sini untuk pekerjaan F2–F6.

## Sumber resmi

- Spec: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md`
- Plan F0/F1: `docs/superpowers/plans/2026-11-08-ui-redesign-f0-f1.md`
- Baseline findings: `docs/ui/redesign/F0-BASELINE-FINDINGS.md`
- QA template: `docs/ui/redesign/QA-LOG-TEMPLATE.md`
- Audit konsistensi teks/surface: `docs/ui/redesign/TEXT-SURFACE-COLOR-AUDIT.md`

## Aturan eksekusi

- Satu branch + satu PR: `feature/ui-redesign`.
- Setiap fase shippable; tidak ada half-skinned page.
- Kontrak terlindungi (spec §4) tidak boleh berubah.
- QA perangkat nyata (kamera/GPS) milik owner; bukan penghalang mulai fase berikutnya.
- Bukti QA dicatat per fase pada `docs/ui/redesign/QA-F{n}-{slug}.md`.
- Dokumen V1 diarsipkan di `docs/ui/v1-archive/` (baca sebagai sejarah).

## Catatan desain terkini

- Teks utama/sekunder/muted harus memakai token semantic SanMal, bukan warna netral Tailwind secara langsung.
- Teks muted tidak boleh diturunkan opacity-nya lagi; pilih token sesuai tingkat hierarchy.
- Date/time controls memakai foreground token utama; popup native tetap mengikuti browser/OS.
- Utility netral legacy di dalam dialek admin/employee sementara dipetakan melalui compatibility layer di `resources/css/app.css`; view baru wajib memakai token secara eksplisit.

## Fase berikutnya

- F2 Employee mobile (dialek Hangat)
- F3 Admin data master
- F4 Admin operasional
- F5 Shared & auth
- F6 QA menyeluruh
