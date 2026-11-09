# Implementation Plan: Admin Daily Attendance Redesign

Tanggal: 2026-11-10
Status: Draft untuk review; belum ada implementasi
Design spec: `docs/superpowers/specs/2026-11-10-admin-daily-attendance-design.md`

> Ikuti TDD: tulis test yang gagal, implementasikan perubahan minimum, jalankan test terkait, lalu commit per task. Jangan mengubah business rules yang ada tanpa test dan persetujuan eksplisit.

## Task 1 — Audit kontrak data dan komponen yang akan dipakai

**Files to inspect**
- `app/Services/DailyAttendanceStatusService.php`
- `app/Http/Controllers/AdminDailyAttendanceController.php`
- Model/enum dan relasi untuk attendance records, leave requests, overtime requests, attendance corrections, notifications/review findings, project/location.
- Halaman Livewire admin yang paling dekat sebagai referensi pola.
- `resources/views/pages/admin/daily-attendance.blade.php`
- `resources/views/components/admin/attendance/daily-employee-card.blade.php`
- `resources/css/app.css`, `resources/js/app.js`, Flux wrappers dan pagination conventions.

**Steps**
1. Petakan sumber data untuk setiap aktivitas yang benar-benar membutuhkan tindakan admin, status lifecycle, tanggal efektif, timestamp, dan route tindakan.
2. Petakan policy/authorization pada endpoint foto, lokasi, detail permohonan, lembur, dan koreksi.
3. Audit pola Livewire 4 yang sudah dipakai di halaman admin; jangan menyalin pola Livewire 3.
4. Verifikasi komponen Flux yang terpasang dan wrappers SanMal yang sudah ada.
5. Catat query budget dan cara menghitung KPI lintas seluruh pegawai.

**Acceptance**
- Tabel mapping sumber data/status/route tersedia dalam dokumentasi atau komentar service.
- Tidak ada asumsi status atau route yang tidak ditemukan di codebase.
- Pilihan reuse komponen dicatat; tidak membuat komponen duplikat.

## Task 2 — Tambahkan test untuk KPI dan filter harian

**Likely files**
- Test baru di `tests/Feature/Admin/DailyAttendance...` mengikuti konvensi aktual.
- Service query/DTO baru hanya jika diperlukan.

**Steps**
1. Test default tanggal Asia/Makassar.
2. Test status filter dan pencarian nama.
3. Test Perlu Perhatian: satu pegawai dengan beberapa aktivitas dihitung satu kali.
4. Test KPI dihitung untuk seluruh hasil filter, bukan current page.
5. Test pegawai Hadir juga dapat masuk Perlu Perhatian.
6. Test hasil kosong dan pagination reset ketika filter berubah.
7. Test URL state dapat dipulihkan melalui query string.

**Acceptance**
- Test awal gagal karena fitur belum ada, lalu lulus setelah implementasi.
- Tidak ada N+1 query; tambahkan assertion/query-count bila test suite mendukung.

## Task 3 — Bangun read model aktivitas harian secara batch

**Likely files**
- Service baru/ekstensi service laporan harian yang sudah ada.
- DTO/value object timeline bila pola proyek mendukung.
- Unit/feature tests service.

**Steps**
1. Buat satu kontrak item timeline yang konsisten: kind, label, occurred_at, status, description, source reference, dan authorized action URL bila ada.
2. Ambil event attendance, request cuti/izin/sakit, overtime, correction/review, dan temuan lain yang tervalidasi dari Task 1.
3. Kelompokkan berdasarkan employee dan tanggal laporan Asia/Makassar.
4. Urutkan berdasarkan timestamp efektif; gunakan tie-breaker deterministik.
5. Pisahkan status kehadiran utama dari status aktivitas sekunder.
6. Sediakan agregat KPI dan indikator aktivitas melalui query batch/aggregate; jangan memuat semua detail hanya untuk menghitung badge.
7. Detail disclosure memakai data yang sudah disiapkan untuk halaman atau satu mekanisme lazy fetch batch yang terukur; jangan N+1 per pegawai.

**Acceptance**
- Test untuk overlap event, multi-activity, timezone boundary, dan status yang coexist.
- Query tidak bertambah linear terhadap jumlah pegawai.
- Tidak ada synthetic attendance event atau durasi yang tidak dapat diverifikasi.

## Task 4 — Implementasikan halaman Livewire 4 dan URL filters

**Likely files**
- Komponen Livewire halaman admin baru mengikuti namespace/pola aktual.
- Route `admin.daily-attendance` di `routes/web.php`.
- View halaman Livewire.

**Steps**
1. Ubah route dari controller page ke full-page Livewire component hanya setelah memastikan middleware/name/authorization tetap sama.
2. Tambahkan URL-bound properties untuk date, search, attendance status, attention/activity filter, dan filter tambahan yang tervalidasi.
3. Gunakan pagination Livewire; reset page saat filter/date/search berubah.
4. Pertahankan default date Asia/Makassar dan validasi format date/filter whitelist.
5. Pertahankan endpoint export dan correction yang sudah ada; ubah hanya jika ada kebutuhan yang dibuktikan.
6. Render KPI global dari read model, bukan hasil paginator saat ini.
7. Tambahkan loading/empty/no-results/error states dengan geometri stabil.

**Acceptance**
- Test Livewire untuk query state, filter kombinasi, URL restore, pagination, authorization, dan default date.
- Export dan koreksi tetap memiliki route contract yang kompatibel.

## Task 5 — Implementasikan layout desktop/mobile dengan Tailwind + Flux

**Likely files**
- View halaman Livewire.
- Shared employee summary/detail component bila memang reusable.
- CSS hanya bila utility + token yang ada tidak mencukupi.

**Steps**
1. Header dan date navigation dengan Flux controls yang sudah digunakan proyek.
2. KPI cards menggunakan semantic SanMal tokens.
3. Toolbar filter menggunakan Flux input/select/date-picker sesuai kemampuan versi terpasang.
4. Desktop: native semantic table; setiap pegawai satu primary row dan disclosure detail row.
5. Mobile: employee card dengan struktur dan informasi yang setara.
6. Status badges memakai semantic status mapping yang konsisten.
7. Pakai Tailwind responsive utilities, bukan breakpoint JS atau inline style.
8. Gunakan Flux modal untuk koreksi hanya jika tetap dibutuhkan; aksi approval menaut ke flow admin yang sudah ada.
9. Pastikan pagination mengikuti pola global SanMal.

**Acceptance**
- Tidak ada horizontal overflow pada mobile.
- Tabel punya header semantik, tombol sort bila ada benar-benar operasional, dan disclosure button punya aria-expanded/controls.
- Tidak memperkenalkan hard-coded colors atau styling terpisah dari token.

## Task 6 — Implementasikan disclosure Alpine yang ringan

**Likely files**
- Employee row/detail Blade component.
- Mobile card/detail Blade component.
- `resources/js/app.js` hanya bila ada Alpine.data component yang benar-benar perlu reusable.

**Steps**
1. Gunakan Alpine bawaan Livewire untuk expanded/collapsed state yang bersifat presentasional.
2. Gunakan button native, `aria-expanded`, `aria-controls`, dan keyboard behavior bawaan.
3. Jangan entangle data besar; jangan request Livewire untuk sekadar membuka/menutup detail jika data sudah tersedia.
4. Hindari nested accordion dan hindari menaruh modal di dalam disclosure.
5. Pastikan detail yang disembunyikan tidak membingungkan screen reader dan fokus.

**Acceptance**
- Disclosure berfungsi dengan keyboard dan touch.
- Tidak ada duplikasi Alpine runtime atau state business di client.

## Task 7 — Test integrasi, regression, dan browser QA

**Steps**
1. Jalankan formatter, PHPStan/Larastan, test feature/unit, dan build frontend.
2. Tambahkan/ubah browser test untuk desktop dan mobile.
3. Verifikasi light/dark, empty/no-results/loading/error, filter URL, pagination, open disclosure, dan route actions.
4. Verifikasi bukti foto/lokasi hanya tampil untuk user yang berhak.
5. Bandingkan dengan halaman Admin Kehadiran dan halaman admin lain yang sudah distandardisasi.
6. Periksa query count/performance dengan dataset representatif.
7. Audit accessibility dasar: focus, contrast, labels, semantic table, disclosure state, reduced motion.
8. Catat baseline test failure yang sudah ada secara terpisah; jangan menyamarkan regression baru.

**Acceptance**
- Semua pemeriksaan yang relevan lulus atau baseline/unresolved risk dilaporkan eksplisit.
- Tidak ada perubahan fitur di luar scope.

## Urutan commit yang disarankan

1. `test(admin): define daily attendance filters and KPI behavior`
2. `feat(attendance): add batched daily activity read model`
3. `feat(admin): add Livewire daily attendance query state`
4. `feat(admin): redesign daily attendance responsive view`
5. `test(admin): cover daily attendance interactions and regression`

## Catatan versi dokumentasi

- Repository saat audit menggunakan Tailwind CSS `^4.0.7` (resolved package family 4.1), Livewire `^4.1`, dan Flux `^2.13.1`.
- Referensi implementasi harus mengikuti Livewire 4.x dan Flux 2, bukan contoh Livewire 3.
- Alpine disediakan melalui Livewire; jangan menambahkan Alpine CDN/package terpisah.
- Context7 rujukan: Tailwind CSS official docs, Livewire 4.x docs, Flux UI official docs. Dokumentasi versi upstream membantu API, tetapi kontrak final tetap harus dicocokkan dengan lockfile dan implementasi yang ada di repo.


## Guardrails implementasi — wajib mengikuti UI contract

Sebelum implementasi, baca bagian **UI contract**, **Interaction contract**, **Data contract**, dan **Anti-scope** pada design spec. Jika permintaan baru tidak tercantum di sana, jangan menambahkannya diam-diam.

### Task 1A — Canonical UI ownership dan audit baseline

1. Cari dan dokumentasikan komponen existing untuk page header, KPI/card, badge, search, select, date picker, pagination, modal, flash/toast, empty state, dan disclosure.
2. Audit minimal satu halaman admin sibling yang telah distandardisasi untuk membandingkan page spacing, card, table, filter, typography, theme, focus, dan feedback.
3. Root `DESIGN.md` dan `UX-CONTRACT.md` tidak ditemukan pada branch yang diperiksa. Jangan mengklaim ada kontrak global tersebut; reuse token dan shared components runtime yang nyata.
4. Catat canonical owner untuk setiap capability. Jika belum ada, pilih primitive native atau shared component yang sudah dipakai; komponen screen-local hanya jika memang tidak ada owner dan tidak akan menduplikasi perilaku berulang.
5. Jangan memulai implementasi table/filter/date controls sebelum audit ownership selesai.

### Task 5A — UI implementation checklist

- Implementasikan hanya komposisi: header + export, date navigation, empat KPI, toolbar filter, daftar pegawai, pagination.
- Desktop menggunakan native semantic table dengan tujuh kolom sesuai spec; mobile menggunakan employee cards.
- Satu primary row/card per pegawai. Detail berada di disclosure inline tepat di bawah entri tersebut.
- Jangan menambahkan chart, tab, view toggle, sorting, bulk actions, column picker, project/location filters, atau dashboard widget.
- Gunakan existing SanMal tokens/wrappers. Tidak ada raw color, custom theme, atau redesign global.
- Semua label/copy/accessibility names menggunakan bahasa Indonesia dan terminologi enum/domain aktual.
- Implementasikan loading, empty dataset, no-results, error, expanded, disabled, dan busy states sesuai shared patterns.
- Perubahan visual harus diverifikasi di light/dark dan desktop/mobile sebelum dianggap selesai.

### Task 6A — Interaction boundary

- Livewire: tanggal, search, filter status, filter aktivitas, pagination, URL state, query data dan KPI.
- Alpine: disclosure open/close saja; tidak ada domain state, approval, correction, atau fetch data per row.
- Flux: gunakan komponen/wrapper existing setelah API versi terpasang dan ownership diverifikasi.
- Tailwind: layout/responsive/state classes yang mengacu pada token semantic existing.
- Native table/buttons/links: semantics, disclosure control, navigasi, dan action semantics.
- Jangan menambahkan package, Alpine runtime, global event bus, endpoint khusus toggle, atau JS state manager.

### Task 7A — Review scope dan UI regression

Reviewer harus menolak perubahan yang:
1. menambah area/fitur yang tidak ada di UI contract;
2. mengubah urutan informasi/kolom tanpa alasan yang disetujui;
3. menghitung KPI dari paginator page;
4. menggabungkan status kehadiran dengan status perhatian;
5. membuat request per pegawai saat disclosure dibuka;
6. memindahkan business rules ke Blade/Livewire/Alpine;
7. mengganti komponen/tokens global tanpa scope terpisah;
8. menampilkan bukti atau action tanpa otorisasi existing.

Screenshot/browser QA harus menyertakan: halaman default desktop, satu row expanded, mobile card expanded, no-results, dan light/dark. Catat viewport dan hasil aktual.
