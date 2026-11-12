# Plan Optimasi Keterbacaan & Efisiensi Token AGENTS.md

> **For agentic workers:** REQUIRED SUB-SKILL: Gunakan `superpowers:executing-plans` untuk mengeksekusi rencana ini secara terstruktur.

**Goal:** Memangkas redundansi dan merestrukturisasi `AGENTS.md` agar jauh lebih ringkas (~50% reduksi token), mudah dibaca oleh model AI yang lebih hemat (seperti Gemini Flash, Claude Haiku, GPT-4o-mini) atau junior developer, dengan instruksi handoff yang jelas, langsung to-the-point, dan bebas dari kalimat birokratis yang berulang.

**Architecture & Diagnosis Keterbacaan:**
Saat ini `AGENTS.md` memiliki panjang 188 baris (~2.177 kata) yang selalu di-inject ke setiap konteks percakapan:
1. **Bagian 8 & 9 (Pelaporan & Source Escaping/Git API):** Banyak membahas kasus hipotetis handoff via GitHub API / transport-layer escaping dan hand-counting backslash yang memakan ratusan token tanpa manfaat praktis bagi agen coding lokal.
2. **Bagian 6 (Testing):** Berisi uraian panjang mengenai CI, PHPStan baseline debt, dan SQLite vs MariaDB yang membingungkan agen murah dan sering memicu agen menjalankan *full test suite* yang lambat.
3. **Bagian 10 (Review Guardrails):** Mengulang poin-poin yang sudah tertulis di Bagian 1, 3, dan 4.

**Rencana Perampingan:**
- Menggabungkan aturan menjadi 6 seksi utama yang padat, terstruktur, dan actionable:
  1. **Prinsip Utama & Branch Workflow** (Singkat, jelas, branch target).
  2. **Stack & Arsitektur** (Ringkasan singkat stack).
  3. **Paradigma Desain UI/UX (Modern Non-Template)**:
     - Ganti border kontainer dengan *soft layered shadows* (`shadow-[...]`).
     - Kebebasan eksplorasi layout, responsif gap, dan micro-interaction/animasi halus.
     - Dukung penuh Light & Dark mode.
  4. **Kontrak yang Dilindungi (Do Not Break)**:
     - Logika bisnis, auth, nama field, query URL, dan alur Livewire.
  5. **Pengujian Cepat & Efisien (Token-Friendly)**:
     - Hapus kewajiban full suite per perubahan UI.
     - Standar verifikasi: `./vendor/bin/pest <file_test_terkait>`, `composer lint:check` (Pint), dan `npm run build`.
  6. **Panduan Handoff Per Rute**:
     - Checklist langkah implementasi per halaman (Admin $\rightarrow$ Employee $\rightarrow$ Auth).

---

## Proposed Changes

### [MODIFY] `AGENTS.md`
- Tulis ulang `AGENTS.md` dengan gaya bahasa yang ringkas, direktif, berbutir rapi, dan mudah di-*parse* oleh AI context window kecil.
- Pangkas redundansi penjelasan filosofis; fokus pada *what to do* dan *what to avoid*.

### [MODIFY] `DESIGN.md`
- Sinkronkan aturan shadow dan radius modern agar konsisten dengan `AGENTS.md`.

---

## Verification Plan

### Automated Checks
```bash
# 1. Pastikan jumlah kata berkurang minimal 40-50%
wc -w AGENTS.md

# 2. Pastikan file format PHP/Blade tetap valid dan Pint passing
composer lint:check
npm run build
```

### Review Keterbacaan
- Verifikasi bahwa model hemat/junior dev langsung memahami:
  - Mana branch yang dikerjakan.
  - Apa aturan visual yang berlaku (shadow vs border).
  - Test command apa yang harus dijalankan tanpa boros token.
  - Batasan mana yang tidak boleh dilanggar.
