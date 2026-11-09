# Admin Kehadiran UI Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Merapikan halaman Admin → Kehadiran: empat metrik pemantauan, satu disclosure filter, finding aktif langsung terlihat sebagai kartu dua kolom tanpa filter internal, section finding dinamis, dan proses peninjauan melalui dialog.

**Architecture:** Perubahan dibatasi pada halaman Volt Kehadiran, komponen filter admin yang sudah dipakai halaman tersebut, dan feature test halaman. Komponen filter menerima opsi grid serta slot actions tanpa mengubah default pemakai lain. Dialog menggunakan primitive modal proyek dan state Livewire yang terikat Alpine; domain finding, authorization, audit, serta query aktivitas tidak diubah.

**Tech Stack:** PHP ^8.3, Laravel ^13.17, Livewire ^4.1 / Volt, Blade, Alpine.js, Flux UI, Pest ^5, Tailwind.

**Spec:** `docs/superpowers/specs/2026-11-09-admin-attendance-ui-refinement-design.md`

## Global Constraints

- Pertahankan guard halaman `isManager()`.
- Pertahankan default rentang tanggal hari ini pada `Asia/Makassar`.
- Perlu Ditinjau tidak menggunakan disclosure atau dropdown/filter internal; tampilkan semua finding aktif yang sesuai cakupan tanggal dan pegawai filter utama.\n- Section Perlu Ditinjau hanya muncul jika ada finding aktif; jika tidak ada, section dan komponennya tidak dirender.\n- Statistik terdiri dari Pegawai, Hadir (pegawai unik dengan catatan absensi), Perlu Ditinjau (finding aktif), dan Belum Ada.
- Filter memiliki tepat satu disclosure; field dua kolom desktop dan satu kolom mobile.
- Dialog Tinjau menggunakan modal shared `x-ui.modal`, bukan modal buatan baru.
- Aktivitas Terbaru tetap full-width; pertahankan tabel desktop dan daftar mobile yang sudah ada.
- Pertahankan filter, pagination, export, detail bukti, foto/GPS, koreksi timestamp, dan seluruh aksi Livewire yang ada.
- Jangan mengubah domain detector, status finding, permission, audit log, database, route, atau copy kebijakan.

## Review Focus

- Filter tidak lagi memiliki dua disclosure dan tombol reset tetap tersedia di dalam panel yang sama.
- Filter grid dua kolom tidak mengubah pemakai `x-admin.attendance-filters` pada halaman lain.
- Hanya finding aktif (Open dan InReview) yang ditampilkan; finding historis tidak ditampilkan di section ini. Status dan konteks tidak hilang pada kartu.\n- Tidak ada dropdown status/jenis/prioritas finding di section; tanggal dan pegawai mengikuti filter utama.\n- Section benar-benar hilang saat activeCount nol, sementara statistik Perlu Ditinjau tetap menampilkan angka nol.\n- Statistik Hadir menghitung pegawai unik, bukan jumlah event absensi.
- Dialog menampilkan finding yang dipilih, mempertahankan input ketika validasi/server gagal, dan tertutup setelah aksi berhasil atau dibatalkan.
- Mobile satu kolom; modal tetap dapat discroll dan ditutup dengan Escape/backdrop sesuai kontrak shared modal.

---

### Task 1: Single filter disclosure and compact filter grid

**Files:**
- Modify: `resources/views/components/admin/attendance-filters.blade.php`
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Existing component inputs `filters`, `values`, `options` remain unchanged.
- Add optional `gridClass` prop defaulting to the existing `sm:grid-cols-2 lg:grid-cols-5`.
- Default slot renders inside the filter controls as a full-width action row; empty slot preserves all existing callers.
- Page uses `gridClass="sm:grid-cols-2 lg:grid-cols-2"` and places Reset filter in the slot.

- [ ] **Step 1: Add regression tests** asserting the page has exactly one filter disclosure trigger, no outer `x-admin.filter-panel`, a two-column desktop filter class, Reset filter inside the filter component slot, and the default grid class remains available to other callers.
- [ ] **Step 2: Run focused page tests and verify the new assertions fail for the current nested disclosure / five-column layout.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php --filter="filter"`

Expected: FAIL only on the new assertions; existing page tests remain otherwise valid.
- [ ] **Step 3: Add the optional `gridClass` prop and slot placement** in `attendance-filters.blade.php`; replace the nested filter-panel wrapper on the Kehadiran page with the existing filter component, set the two-column grid, and move Reset filter into the slot.
- [ ] **Step 4: Run the focused page tests.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php --filter="filter"`

Expected: PASS.
- [ ] **Step 5: Commit** as `ui: simplify admin attendance filters`.

### Task 2: Always-visible finding cards and review dialog

**Files:**
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Add public bool `showFindingReviewModal = false` to the Volt component.
- `startFindingReview(int $findingId)` keeps its current authorization/action behavior and sets the modal state true after the finding is prepared.
- `cancelFindingReview()` clears review fields/validation and sets modal state false.
- Successful `resolveFinding()` and `dismissFinding()` clear selected finding and close the modal; failures keep it open and preserve values.
- Use shared `<x-ui.modal id="attendance-finding-review" title="..." model="reviewOpen" max-width="max-w-2xl">`; Alpine `reviewOpen` is entangled with the Livewire bool.
- Finding cards use a two-column desktop grid and one-column mobile layout; desktop finding table is removed in favor of cards so the visual structure is consistent.

- [ ] **Step 1: Add regression tests** asserting Perlu Perhatian has no disclosure control or `x-show`, finding cards are rendered in a responsive two-column grid, the review form is inside the shared modal, opening a finding sets modal state and displays the selected employee, cancellation closes/clears it, and failed resolve retains the modal and entered note.
- [ ] **Step 2: Run focused page tests and verify the new assertions fail against the current collapsible/table/inline-review UI.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php --filter="finding"`

Expected: FAIL on the new layout/modal assertions before implementation.
- [ ] **Step 3: Implement always-visible responsive finding cards** retaining priority, status, employee, reason, effective ClockIn, duration, overtime context, last detection, and Tinjau/Lanjutkan actions.
- [ ] **Step 4: Move the existing review form into the shared modal** with entangled open state. Keep current Livewire actions, validation mapping, authorization exceptions, and recoverable error messages. Close on cancel/success only; keep open on errors.
- [ ] **Step 5: Run focused page tests.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php --filter="finding"`

Expected: PASS.
- [ ] **Step 6: Run all admin attendance page tests.**

Run: `php artisan test tests/Feature/AdminAttendancePageTest.php`

Expected: PASS; existing activity, export, GPS/photo, correction, filtering, pagination, WITA defaults and role guard tests remain green.
- [ ] **Step 7: Commit** as `ui: present attendance findings and review in dialog`.

### Task 3: Branch verification and review

**Files:**
- Modify tests from Tasks 1–2 only if verification exposes a missing regression assertion.
- No unrelated files.

- [ ] **Step 1: Run formatting and static checks.**

Run: `composer lint:check && composer types:check`

Expected: PASS for changed code, noting any existing repository-wide baseline separately.
- [ ] **Step 2: Run the full test suite.**

Run: `php artisan test`

Expected: report exact results; existing known unrelated failures must be identified, not hidden.
- [ ] **Step 3: Inspect the final diff** for accidental domain/query/route changes and ensure shared component defaults remain unchanged.
- [ ] **Step 4: Trigger/check GitHub Actions on the latest branch head** and record actual CI result.
- [ ] **Step 5: Record completion and limitations** in this plan/PR summary. Do not claim browser visual verification if unavailable.

