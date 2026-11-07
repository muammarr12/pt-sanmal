# Instruksi untuk AI Coding Agent (Mode Redesign SanMal UI)

Repository ini sedang dalam program redesain UI/UX menyeluruh. Acuan kerja bukan lagi finalisasi V1.

## 1. Cara memulai setiap tugas

1. Pastikan branch `feature/ui-redesign` dan working tree.
2. Periksa status dan commit terbaru.
3. Baca spec `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` dan handoff `docs/ui/redesign/HANDOFF.md`.
4. Baca file implementasi, route, model, migration, test, komponen terkait sebelum mengubah.
5. Bedakan fakta dari source, keputusan, rekomendasi, asumsi.

## 2. Mode program redesain

- Perubahan layout/komponen luas diizinkan di dalam scope fase yang sedang dikerjakan.
- Kontrak terlindungi tetap tidak boleh dilanggar:
  - authorization dan role;
  - validasi dan field;
  - Livewire property, action, event, lifecycle, binding, parameter;
  - query, filter, sort, pagination, export;
  - attendance session dan timestamp;
  - kamera, GPS, watermark, upload;
  - Clock In, Clock Out, lembur;
  - overtime dua-dimensi status;
  - audit trail dan data historis.
- Setiap fase shippable; tidak ada half-skinned page yang dianggap selesai.
- Gunakan komponen yang ada sebelum membuat yang baru.

## 3. Arsitektur dan tampilan

- Blade + Controller untuk halaman sederhana; Livewire 4 untuk state reaktif.
- Native Livewire 4 SFC tetap pola yang valid.
- Dua dialek: Admin "Instrumen Presisi", Employee "Hangat Operasional".
- Light-only pada fase pertama; dark mode dihapus dari kode.
- Bahasa UI konsisten Indonesia.
- Aksesibilitas: teks ≥ 4.5:1, kontrol ≥ 3:1, target sentuh ≥ 44px (employee utama 48px), teks ≥ 12px.

## 4. Git workflow

- Satu branch + satu PR: `feature/ui-redesign` ke `main`.
- Commit per fase, kecil dan fokus.
- Jangan merge sebelum QA fase tercatat dan owner menyetujui.
- AGENTS.md ini tidak di-track git.

## 5. Pengujian

- Jalankan test relevan setiap perubahan.
- Untuk PHP, jalankan Pint.
- Verifikasi build frontend bila menyentuh CSS/JS/font.
- Laporkan file berubah, kontrak dipertahankan, test dijalankan, keterbatasan.
