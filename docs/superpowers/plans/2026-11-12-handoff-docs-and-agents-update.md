# Plan Pembaruan AGENTS.md & Dokumentasi UI Handoff

> **For agentic workers:** REQUIRED SUB-SKILL: Gunakan `superpowers:executing-plans` untuk mengeksekusi rencana ini secara terstruktur.

**Goal:** Memperbarui `AGENTS.md`, `DESIGN.md`, dan `docs/ui/UI-FOUNDATION-QA.md` untuk menyelaraskan aturan kerja dengan arahan terbaru owner: beralih ke paradigma desain modern berbasis shadow berlapis (bukan border kaku), mengizinkan eksplorasi layout/gap/animasi, fokus pada pengujian terfokus yang hemat token, dan memberikan instruksi yang jelas serta dapat dieksekusi oleh model AI yang lebih murah (misal Gemini Flash, GPT-4o-mini, Claude Haiku) atau junior dev tanpa terjebak over-engineering atau regulasi yang terlalu membebani.

**Architecture:**
- **AGENTS.md:** Diperbarui agar aturan desain mencerminkan paradigma shadow, melonggarkan batasan strict yang menghambat kreativitas UI, menginstruksikan strategi pengujian terfokus (targeted testing) untuk efisiensi token, dan menyederhanakan workflow review.
- **DESIGN.md:** Diperbarui dengan panduan shadow berlapis (*layered soft shadows*), radius modern (`rounded-xl` / `rounded-2xl`), dan micro-interactions yang elegan.
- **docs/ui/UI-FOUNDATION-QA.md & docs/ui/PAGE-ADOPTION-MATRIX.md:** Diperbarui untuk mencatat checkpoint terbaru bahwa fondasi border-to-shadow telah selesai diimplementasikan dan siap dilanjutkan ke iterasi rute-rute berikutnya.

---

## Proposed Changes

### 1. `AGENTS.md`
- [MODIFY] `AGENTS.md`
  - Perbarui Bagian 3 (Aturan Desain UI):
    - Tambahkan prinsip desain modern: Ganti border kontainer dengan *soft layered shadows*.
    - Perbolehkan perubahan layout, penyesuaian gap responsif, dan penambahan animasi interaktif halus (CSS transitions, Tailwind, Alpine.js tanpa node runtime di produksi).
    - Hindari desain kaku bergaya "AI Template".
  - Perbarui Bagian 6 (Testing & Verifikasi):
    - Hapus kewajiban menjalankan full suite pada setiap perubahan UI kecil.
    - Wajibkan hanya **targeted focused test** (`./vendor/bin/pest <file_test_terkait>`), `composer lint:check` (Pint), dan `npm run build`. Ini menghemat waktu dan token secara signifikan bagi AI agent murah.
  - Perbarui Bagian 10 (Guardrails):
    - Berikan instruksi langsung dan praktis per rute/halaman agar mudah diikuti developer junior/agen yang lebih ringan.

### 2. `DESIGN.md`
- [MODIFY] `DESIGN.md`
  - Tambahkan spesifikasi token shadow berlapis:
    - Card normal: `shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]`
    - Card hover/interactive: `shadow-[0_8px_24px_-4px_rgba(14,59,107,0.12),0_2px_6px_rgba(0,0,0,0.06)] hover:-translate-y-0.5`
    - Modal / Dropdown / Floating: `shadow-2xl` dengan `rounded-2xl`
  - Rekomendasi gap responsif pada halaman (`gap-4 sm:gap-6`).

### 3. `docs/ui/UI-FOUNDATION-QA.md`
- [MODIFY] `docs/ui/UI-FOUNDATION-QA.md`
  - Catat log checkpoint transisi border-ke-shadow dan perbaikan layout T6 sebagai status terkini yang terverifikasi (commit `fc0af47c`).

---

## Verification Plan

### Automated Tests
```bash
# 1. Pastikan lint formatting tetap 100% lulus
composer lint:check

# 2. Jalankan focused UI test suite
./vendor/bin/pest tests/Feature/UiCardComponentTest.php tests/Feature/UiLayoutComponentsTest.php tests/Feature/ReportUiComponentsTest.php tests/Feature/UiModalComponentTest.php

# 3. Validasi build aset
npm run build
```

### Manual Review
- Periksa keterbacaan teks dan instruksi di `AGENTS.md` agar ramah bagi AI hemat token dan junior dev.
