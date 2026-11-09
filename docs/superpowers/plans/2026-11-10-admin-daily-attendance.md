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


## Task 1 — Hasil audit baseline (10 November 2026)

Audit dilakukan pada source branch `feature/admin-daily-attendance-redesign` (yang membawa source `feature/ui-redesign`). Tidak ada perubahan production code.

### A. Canonical UI ownership

| Capability | Owner existing | Keputusan untuk Rekap Harian |
|---|---|---|
| Page container/rhythm | `x-ui.page` | Reuse. |
| Admin page header | `x-admin.page-header` → `x-ui.page-header` | Reuse wrapper Admin yang sudah dipakai halaman saat ini. |
| KPI/stat card | Belum ada primitive KPI khusus | Susun dari native semantic markup + `x-ui.card`; jangan membuat komponen stat generik untuk satu halaman. |
| Surface/card | `x-ui.card` | Reuse hanya untuk surface yang memang perlu; jangan card-in-card. |
| Status badge | `x-ui.badge` (Flux-backed) | Reuse; warna/label tetap dipetakan dari enum/domain, bukan di komponen generik. |
| Employee identity | `x-ui.avatar` + markup identitas halaman | Reuse avatar; tidak ada employee identity card generik yang cocok untuk tabel baru. |
| Search/input | `x-ui.input` → Flux input | Reuse. |
| Select | `x-ui.select` → Flux select | Reuse. |
| Date selection | `x-admin.date-calendar-filter` memakai native `input[type=date]` pada mobile dan `x-attendance.calendar` pada desktop | Visual/calendar primitive tersedia, tetapi wrapper saat ini submit GET ke route Rekap Harian dan bukan kontrol Livewire URL-state. Jangan reuse wrapper apa adanya untuk komponen Livewire; pertahankan pola visual dengan binding yang sesuai. |
| Filter composition | `x-admin.filter-panel`, `x-admin.attendance-filters` | Filter panel dapat menjadi referensi layout. `attendance-filters` memiliki client/location/project/employee/type filters yang lebih luas dan tidak cocok dipasang utuh untuk scope filter halaman ini. |
| Pagination | Paginator Laravel/Livewire melalui `links()` | Tidak ditemukan wrapper pagination SanMal khusus. Gunakan paginator native sesuai owner query yang dipilih. |
| Flash/success/error | `x-admin.flash-message` → `x-ui.flash-message` | Reuse. Tidak ditemukan toast terpisah yang perlu dibuat. |
| Empty state | `x-ui.empty-state` dan adapter `x-admin.empty-state` | Reuse; gunakan mode/semantics yang sesuai dengan tabel atau card list. |
| Modal | `x-ui.modal` (Alpine shell) dan Flux modal | Keduanya tersedia. Koreksi status yang sekarang memakai Flux modal tetap pada flow existing kecuali desain/implementasi membuktikan perlu perubahan. |
| Disclosure/accordion | Tidak ditemukan shared disclosure component | Gunakan native button + Alpine local state di row/card; jangan membuat abstraksi generik dari satu halaman. |
| Table/list | Native semantic table dan native article/card composition | Tidak ada universal table wrapper; pilih native table untuk desktop sesuai design spec. |
| Photo evidence | `x-ui.photo-preview` | Reuse jika bukti foto memang tersedia dan authorized. |

Source branch memiliki primitive source di `resources/views/components/ui/`, adapter Admin di `resources/views/components/admin/`, dan attendance-specific composition di `resources/views/components/admin/attendance/`. Dokumentasi UI katalog/foundation ditemukan pada default branch `main`, tetapi belum ada di branch kerja ini; karena itu keputusan audit di atas dicocokkan langsung ke source branch, bukan menganggap dokumentasi main sebagai file yang sudah tersedia di branch.

### B. Halaman sibling sebagai referensi

- Halaman Admin Kehadiran adalah Livewire 4 Single-File Component: `resources/views/pages/admin/⚡kehadiran.blade.php`, diregistrasikan sebagai `Route::livewire('kehadiran', 'pages::admin.kehadiran')`.
- Pola yang dapat diadopsi: `WithPagination`, computed properties untuk query, `updated()` untuk invalidasi computed state dan reset pagination, komponen `x-ui.*`/ `x-admin.*`, `x-ui.modal`, serta Alpine hanya untuk state presentasional.
- Halaman tersebut juga memisahkan workspace temuan dari daftar aktivitas, memakai query aggregate/count terpisah, dan menangani kegagalan workspace temuan secara eksplisit.
- Jangan menyalin filter client/location/project/work type atau pola daftar event-nya: kebutuhan Rekap Harian adalah satu pegawai per entri, bukan satu attendance record per baris.
- Route admin berada di dalam middleware `auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`, dan role Admin/Superadmin. Pertahankan middleware/name route yang ada saat nanti mengubah route page.

### C. Mapping sumber aktivitas, status, tanggal, dan tindakan

| Aktivitas | Source + lifecycle yang ditemukan | Tanggal yang relevan | Tindakan existing |
|---|---|---|---|
| Bukti clock-in/out | `AttendanceRecord`; status harian disusun oleh `DailyAttendanceStatusService` | Tanggal sesi/anchor dan effective timestamp; laporan dapat memakai timezone `Asia/Makassar` | Detail bukti dan foto memakai route admin selfie yang dilindungi role middleware. |
| Permohonan cuti/izin/sakit | `LeaveRequest`; enum `LeaveRequestStatus`: `pending`, `approved`, `rejected`, `cancelled`. Service status harian hanya memasukkan permohonan `approved` ke status kehadiran. | Rentang `start_date`–`end_date` yang overlap dengan tanggal laporan. | `admin.leave-requests.show`, `admin.leave-requests.decide`; lampiran melalui route admin permohonan yang sudah ada. |
| Permohonan lembur | `OvertimeRequest`; dua dimensi berbeda: `approval_status` (`pending`, `approved`, `rejected`) dan `state` (`scheduled`, `awaiting_photo`, `in_progress`, `completed`, `cancelled`, `needs_review`). | Model memiliki `session_date`, jadwal, dan final range; jangan menyamakan `state` dengan approval status. | `admin.overtime-requests.show`, `admin.overtime-requests.decide`, `admin.overtime-requests.finalize`, serta photo-exception action. |
| Permintaan koreksi absensi pegawai | `AttendanceCorrection`; lifecycle status tersimpan sebagai string `pending`, `approved`, `rejected`, `cancelled`. | `attendance_date` dan relasi record/session anchor. | `admin.attendance-corrections.show`, `admin.attendance-corrections.decide`, lampiran melalui route admin koreksi. |
| Temuan absensi | `AttendanceFinding`; enum status `open`, `in_review`, `resolved`, `dismissed`; query halaman Kehadiran saat ini menganggap `open` dan `in_review` sebagai temuan aktif. | `context_date`; waktu deteksi/review adalah timestamp terpisah. | Livewire actions `startFindingReview`, `resolveFinding`, `dismissFinding` pada halaman Kehadiran melalui `ReviewAttendanceFinding`; policy mensyaratkan manager. |
| Koreksi status harian oleh admin | `DailyStatusCorrection`; keputusan admin yang menjadi override final pada service status harian. Ini bukan permintaan pegawai yang menunggu keputusan. | `attendance_date`. | Form POST `admin.daily-attendance.correct`; audit log direkam. Jangan masukkan ke Perlu Perhatian sebagai pending request. |

### D. Temuan status dan keputusan yang belum boleh diasumsikan

1. `DailyAttendanceStatus::NoRecord` bernilai `no_record` dan label saat ini **“Belum ada data”**. Service mengembalikannya ketika tidak ada event aktual, tidak ada leave request approved, dan tidak ada koreksi admin.
2. `DailyAttendanceStatus::Absent` bernilai `absent`, tetapi service tidak menyimpulkan status ini dari ketiadaan event; status tersebut tersedia sebagai opsi koreksi eksplisit admin.
3. Keputusan pemilik produk (10 November 2026): KPI **Belum Hadir** menggunakan `NoRecord` saja. `Absent` tidak menjadi KPI dan tidak boleh disimpulkan dari ketiadaan event. `Absent` tetap ada sebagai status koreksi eksplisit admin. Jadi KPI tidak mengklaim pegawai terbukti mangkir; ia menghitung pegawai tanpa catatan absensi/leave/correction pada tanggal tersebut.
4. Status utama `Present`, `Incomplete`, `Permission`, `Sick`, `Leave`, `Absent`, `NeedsReview`, dan `NoRecord` tetap mengikuti enum dan service. Jangan membuat status kehadiran baru dari badge aktivitas. `Absent` tetap valid untuk koreksi admin tetapi dikecualikan dari KPI Belum Hadir.
5. `DailyAttendanceStatusService` saat ini menjalankan tiga pengambilan data batch untuk event, approved leave, dan daily status corrections; controller memanggil service hanya untuk page berisi 50 pegawai. KPI baru yang menghitung semua pegawai terfilter harus memakai aggregate/read model global yang terukur, bukan menjumlahkan paginator page atau memanggil service per pegawai.
6. Controller Rekap Harian saat ini mengambil seluruh `Employee` dengan `user` tanpa filter status aktif; jangan diam-diam mengubah cakupan pegawai menjadi hanya akun aktif sebelum aturan domain disepakati.
7. Durasi kerja tidak disediakan sebagai nilai siap pakai oleh service status harian saat ini. Jangan menampilkan angka durasi hasil perkiraan atau menjumlahkan rentang yang belum tervalidasi.

### E. Keputusan implementasi hasil audit

- Pertahankan domain service sebagai sumber kebenaran status; view/Blade tidak boleh menentukan status, durasi, atau actionable state.
- Reuse primitive UI yang sudah tersedia. Tidak ada alasan saat ini untuk menambah package, primitive KPI generik, table wrapper generik, pagination wrapper, toast, atau disclosure component.
- Gunakan Livewire 4 SFC sebagai pola referensi karena halaman Admin Kehadiran sudah memakai pola tersebut; URL filter harus mengikuti Livewire 4 `#[Url]` dan pagination reset yang didokumentasikan.
- Alpine hanya mengelola disclosure open/close. Flux/komponen wrapper existing tetap memiliki controls/modal.
- Foto absensi ditayangkan melalui route admin selfie di dalam middleware role Admin/Superadmin. Koordinat GPS/alamat saat ini dibaca langsung dari `AttendanceRecord` pada halaman Kehadiran yang membatasi akses manager; tidak ditemukan policy/endpoint lokasi terpisah pada audit ini. Jika timeline menampilkan foto/lokasi, pertahankan batas manager-only dan jangan memperluas akses hanya karena data relasi tersedia.

**Status Task 1: complete — audit source, status lifecycle, route/action ownership, UI ownership, dan baseline selesai.** Keputusan KPI dari pemilik produk sudah diterapkan: `NoRecord` saja dihitung sebagai Belum Hadir; `Absent` dikecualikan dan hanya merupakan opsi koreksi eksplisit admin. Tidak ada production code diubah.


### Task 1 — Penegasan hasil setelah klarifikasi pemilik produk

- KPI **Belum Hadir** hanya menghitung `DailyAttendanceStatus::NoRecord` (`no_record`).
- `DailyAttendanceStatus::Absent` (`absent`) tidak memiliki KPI dan tidak dihitung sebagai NoRecord; status ini tetap tersedia untuk koreksi eksplisit admin.
- `NoRecord` diproduksi service ketika tidak ada attendance event, approved leave, atau daily status correction. Ini adalah “belum ada catatan”, bukan bukti ketidakhadiran.
- KPI harus dihitung terhadap seluruh employee set yang memenuhi filter, sebelum pagination. Baseline controller saat ini mencakup seluruh Employee tanpa filter `user.is_active`; jangan mengubah cakupan ini secara diam-diam.
- Catatan implementasi: test Task 2 harus membuktikan pegawai `NoRecord` masuk KPI, pegawai dengan koreksi `Absent` tidak masuk KPI Belum Hadir, dan status kehadiran utama tidak tertukar dengan actionable activity.

### Task 1 — Referensi teknis Context7

- Livewire `4.4.8`: full-page component menggunakan `Route::livewire()`, URL-bound properties menggunakan `#[Url]`, dan pagination memakai `WithPagination` dengan reset saat filter berubah. Rujukan: dokumentasi Livewire 4.x yang diambil melalui Context7.
- Flux UI: komponen core yang terverifikasi mencakup input, select, modal, badge, button, toast, dll.; date picker dan pagination component tercantum sebagai Flux Pro. Untuk Rekap Harian, prioritaskan wrapper/primitive SanMal yang sudah ada dan jangan mengasumsikan date picker Flux tersedia sebelum lockfile dan source package dicek.


## Klarifikasi cakupan pegawai historis — wajib masuk implementasi

Keputusan pemilik produk (10 November 2026): Rekap Harian menampilkan pegawai berdasarkan periode keaktifan pada tanggal laporan, bukan berdasarkan `is_active` saat ini saja.

- Tanggal nonaktif adalah hari terakhir pegawai masih tampil; mulai hari berikutnya pegawai tidak tampil.
- Tanggal aktivasi kembali adalah hari pertama pegawai tampil kembali.
- Terapkan employee set historis yang sama pada daftar, KPI global, search/filter, pagination, dan export. Untuk export rentang tanggal, evaluasi keanggotaan per tanggal laporan.
- Jangan menghapus atau mengubah histori attendance maupun aktivitas domain saat akun dinonaktifkan.
- `email_verified_at` bukan penentu roster; jangan menambahkan role filter tanpa keputusan terpisah.

### Penyesuaian task implementasi

**Task 2 — Read model / query histori keaktifan**
1. Audit seluruh jalur mutasi `users.is_active`, bukan hanya `UpdateEmployee`.
2. Verifikasi transisi tercatat pada audit log dengan identitas user, `old_values.is_active`, `new_values.is_active`, dan timestamp yang dapat dipercaya.
3. Implementasikan pembentukan interval keaktifan dari transisi audit secara batch; jangan query audit per pegawai.
4. Jangan mengandalkan nilai `is_active` terkini untuk menentukan roster tanggal lampau.
5. Jika histori transisi tidak lengkap/tidak dapat dipercaya, dokumentasikan data gap dan hentikan asumsi tanggal; jangan menebak.

**Task 3/4 — Query state dan export**
- Gunakan cakupan historis yang sama untuk tanggal terpilih, KPI, filter/search, dan pagination.
- Pastikan export rentang tanggal menyertakan pegawai hanya pada tanggal yang berada dalam periode aktifnya.
- Pertahankan route/format export dan authorization existing kecuali ada kebutuhan terverifikasi yang disetujui.

**Test tambahan wajib**
- Aktif sebelum tanggal nonaktif: tampil.
- Tanggal nonaktif: tetap tampil.
- Sehari setelah tanggal nonaktif: tidak tampil.
- Tanggal aktivasi kembali: tampil kembali.
- KPI dihitung dari roster historis penuh sebelum pagination.
- Export rentang tanggal mengikuti periode aktif per tanggal dan tidak menghilangkan histori sebelum nonaktif.
