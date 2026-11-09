# Desain: Redesign Rekap Harian Admin

Tanggal: 2026-11-10
Status: Draft untuk review
Target branch: `feature/ui-redesign`

## Tujuan

Mengubah `/admin/rekap-harian` menjadi halaman pemantauan operasional harian yang employee-centric. Admin dapat memahami kondisi seluruh pegawai pada satu tanggal, menemukan pegawai yang membutuhkan tindak lanjut, dan memeriksa kronologi tanpa berpindah halaman untuk sekadar memahami konteks.

## Kondisi saat ini (terverifikasi pada `feature/ui-redesign`)

- Route `admin.daily-attendance` menggunakan `AdminDailyAttendanceController::daily()`, bukan Livewire.
- View `resources/views/pages/admin/daily-attendance.blade.php` menampilkan dua informasi ringkas (jumlah pegawai pada halaman dan tanggal), filter kalender/export, grid kartu pegawai, serta pagination 50.
- `DailyAttendanceStatusService` menggabungkan event absensi aktual, approved leave requests, dan koreksi admin. Batch pengambilan data menggunakan tiga query utama untuk menghindari N+1.
- Kartu pegawai menampilkan status, event waktu, alasan/review flag, dan modal koreksi. Belum ada timeline komprehensif untuk semua aktivitas.
- Stack aktual: Laravel 13, Livewire 4.1, Flux 2.13, Tailwind CSS 4.1, Vite Plus. Alpine sudah tersedia melalui Livewire dan aplikasi mendaftarkan Alpine.data sebelum Alpine mulai.
- Data laporan memakai kalender perusahaan Asia/Makassar (WITA).

## Sasaran desain

1. Satu pegawai = satu entri utama.
2. Desktop memakai tabel semantik dengan satu baris per pegawai; mobile memakai kartu. Jangan memaksa tabel desktop ke viewport kecil.
3. Baris/kartu dapat diperluas untuk melihat kronologi aktivitas pada tanggal terpilih.
4. Informasi utama tetap ringkas: identitas, status kehadiran, clock-in, clock-out, durasi (jika dapat dihitung secara valid), indikator aktivitas tambahan, dan affordance expand.
5. KPI utama: total pegawai, hadir, perlu perhatian, belum hadir. KPI perlu perhatian menghitung jumlah pegawai unik, bukan jumlah aktivitas; jumlah aktivitas dapat menjadi rincian sekunder.
6. Filter: tanggal, status kehadiran, kategori aktivitas/perlu perhatian, pencarian nama; proyek/lokasi hanya jika data dan kebutuhan domain mendukung.
7. Ekspor Excel yang ada dipertahankan.
8. Light/dark, token semantik SanMal, aksesibilitas keyboard, dan responsive behavior harus konsisten dengan UI admin terbaru.

## Definisi bisnis

### Perlu Perhatian

Pegawai dihitung satu kali jika memiliki minimal satu aktivitas yang membutuhkan tindakan admin. Aktivitas meliputi pengajuan izin/cuti/sakit atau lembur yang menunggu keputusan, permintaan koreksi/peninjauan absensi, serta temuan absensi yang membutuhkan tindak lanjut. Aktivitas selesai/disetujui tanpa tindakan tersisa tidak masuk hitungan. Status kehadiran tetap dimensi terpisah; pegawai berstatus Hadir dapat sekaligus Perlu Perhatian.

### Kronologi

Detail diperluas mengurutkan seluruh aktivitas yang relevan berdasarkan waktu kejadian/pengajuan, dan mengidentifikasi jenis aktivitas, status, sumber, serta tautan tindakan/detail yang sudah ada. Jangan menciptakan alur approval baru atau menggandakan aturan bisnis yang dimiliki controller/service yang sudah ada.

### Data dan waktu

- Tanggal laporan mengikuti `Asia/Makassar`.
- Jangan membuat event clock-in/out sintetis.
- Durasi hanya ditampilkan bila pasangan event dan aturan sesi dapat diverifikasi; selain itu tampilkan status yang jelas, bukan angka perkiraan.
- Semua query untuk daftar, KPI, dan detail harus batch/aggregate; hindari query per kartu atau saat tiap disclosure dibuka.

## Pendekatan implementasi yang dipilih

1. **Tailwind CSS 4**: layout, grid/responsive, spacing, typography, state styling, dan penyesuaian kecil menggunakan utility classes. Gunakan token CSS semantic SanMal yang sudah ada; jangan memperkenalkan warna hard-coded atau skema warna halaman baru.
2. **Flux UI 2**: gunakan komponen yang sudah sesuai untuk controls (date picker, select/menu, buttons, badges, modal bila koreksi tetap memerlukannya, pagination bila cocok). Jangan memaksa Flux Table untuk expandable rows jika struktur native table lebih semantik dan lebih mudah diakses.
3. **Livewire 4**: pindahkan interaksi pencarian/filter/pagination dan query-state ke satu komponen halaman Livewire (atau pola yang paling konsisten dengan halaman admin Livewire yang ada setelah audit). Simpan filter committed di URL agar dapat dibagikan/di-refresh. Server tetap menjadi sumber kebenaran untuk data, otorisasi, status, dan tindakan.
4. **Alpine**: gunakan hanya untuk state disclosure lokal (row/card expanded/collapsed) dan interaksi presentasional kecil yang tidak perlu round-trip. Alpine berasal dari Livewire; jangan memasang atau menginisialisasi Alpine kedua. Jangan memindahkan filter, approval, koreksi, atau business logic ke Alpine.

## Batasan dan non-goals

- Tidak mengubah aturan penentuan status harian yang sudah dimiliki `DailyAttendanceStatusService`, kecuali perubahan terpisah yang dibuktikan perlu dan disetujui.
- Tidak membuat ulang alur persetujuan cuti/izin/lembur/koreksi.
- Tidak mengubah format/kontrak ekspor Excel.
- Tidak mengubah timezone perusahaan.
- Tidak menambahkan dependency frontend.
- Tidak menampilkan data pribadi/bukti sensitif tanpa otorisasi yang sudah berlaku.
- Tidak melakukan refactor global komponen UI atau design token sebagai bagian dari fitur ini.

## Struktur tampilan

1. Header: judul dan deskripsi singkat; aksi ekspor.
2. Navigasi tanggal: tanggal aktif, previous/next, pemilih kalender, shortcut Hari Ini.
3. KPI: total pegawai, hadir, perlu perhatian (pegawai unik), belum hadir.
4. Toolbar filter: pencarian pegawai, status, aktivitas/perlu perhatian, filter tambahan bila didukung data.
5. Daftar pegawai: tabel desktop dan kartu mobile.
6. Detail expand: ringkasan event, timeline aktivitas, permohonan, koreksi/temuan, bukti dan lokasi jika tersedia/diizinkan.
7. States: loading/skeleton stabil, empty, no-results, error, pagination, filter reset.

## Risiko yang harus dituntaskan saat implementasi

- Menentukan sumber data dan definisi tepat untuk pending overtime, leave, correction, review, dan attendance findings tanpa mengarang status.
- Menghitung KPI global secara akurat dan efisien, bukan hanya dari halaman pagination.
- Menyusun timeline dari sumber data lintas domain dengan urutan dan timezone yang konsisten.
- Menjaga akses bukti foto/lokasi melalui route policy/controller yang sudah ada.
- Menghindari duplikasi data/query saat row expanded.
- Memastikan perubahan route dari controller ke Livewire tidak memutus export/koreksi atau query-string compatibility.

## Kriteria penerimaan

- Default membuka tanggal hari ini menurut Asia/Makassar.
- Filter tanggal/status/aktivitas/search bekerja bersama, reset page saat filter berubah, dan state dapat dipulihkan dari URL.
- KPI mencerminkan seluruh hasil filter, bukan hanya 50 pegawai pada halaman aktif.
- Perlu Perhatian menghitung pegawai unik; indikator aktivitas dapat menunjukkan beberapa aktivitas pada satu pegawai.
- Desktop table dan mobile cards menyajikan informasi serta tindakan yang ekuivalen.
- Disclosure dapat digunakan keyboard, memiliki accessible name/state, dan tidak menyebabkan request server yang tidak perlu.
- Timeline menggabungkan aktivitas relevan secara kronologis tanpa mengubah business rules.
- Ekspor dan koreksi status tetap berfungsi dengan otorisasi serta audit log yang sama.
- Light/dark dan token semantik konsisten.
- Test unit/feature/Livewire dan browser QA mencakup filter, KPI, timeline, disclosure, pagination, responsive, dark/light, dan aksesibilitas dasar.


## UI contract — spesifikasi visual dan komposisi

Bagian ini adalah kontrak tampilan. Implementer tidak boleh menambah area, panel, kontrol, atau variasi layout baru tanpa alasan yang disetujui.

### Arah visual

- Ikuti visual language halaman admin SanMal yang sudah distandardisasi: permukaan bersih, hirarki tipografi tegas, border halus, radius dari token dialect, dan status memakai semantic color.
- Jangan mengubah sidebar, navbar, global shell, typography system, spacing scale, atau design tokens.
- Gunakan komponen yang sudah ada: `x-admin.page-header`, `x-ui.page`, `x-ui.card`, `x-ui.badge`, `x-ui.button`, `x-admin.filter-panel`, flash/empty-state, serta Flux wrappers. Audit komponen aktual sebelum membuat alternatif.
- Tailwind hanya menyusun layout dan state. Semua warna, border, surface, radius, dan focus ring harus memakai token/komponen SanMal yang sudah ada; jangan menulis warna hex/rgb atau kelas warna Tailwind mentah untuk status.
- Tidak ada ilustrasi dekoratif, chart, tab, view toggle, atau dashboard widget tambahan. Halaman ini adalah daftar kerja harian, bukan dashboard analitik.

### Wireframe desktop

```text
┌─────────────────────────────────────────────────────────────────────────────┐
│ Rekap Harian                                           [Export Excel]        │
│ Pemantauan kehadiran dan aktivitas pegawai pada tanggal terpilih             │
├─────────────────────────────────────────────────────────────────────────────┤
│ [‹] [10 November 2026       ▦] [›] [Hari ini]                                │
├─────────────────────────────────────────────────────────────────────────────┤
│ [Total Pegawai] [Hadir] [Perlu Perhatian] [Belum Hadir]                     │
├─────────────────────────────────────────────────────────────────────────────┤
│ [Cari nama pegawai...] [Status kehadiran ▾] [Aktivitas ▾] [Reset]             │
├─────────────────────────────────────────────────────────────────────────────┤
│ Pegawai       Status      Masuk    Pulang   Durasi       Aktivitas     Detail│
│ Andi Saputra  Hadir       08:02    17:05    8j 03m       2 perhatian      [+]│
│ Budi Santoso  Belum hadir —        —        —            1 perhatian      [+]│
│ Citra Dewi    Izin        —        —        —            —                [+]│
├─────────────────────────────────────────────────────────────────────────────┤
│ Menampilkan 1–50 dari N pegawai                           [Pagination]       │
└─────────────────────────────────────────────────────────────────────────────┘
```

Wireframe menunjukkan urutan dan hirarki, bukan data, angka, atau copy final. Kolom tindakan hanya untuk disclosure; tindakan domain berada di detail aktivitas atau route existing.

### Header dan tanggal

- Gunakan page header SanMal yang sudah ada, judul `Rekap Harian` dan deskripsi satu baris yang menjelaskan konteks tanggal/perusahaan.
- Export Excel tetap menjadi satu-satunya page-level action di kanan header. Jangan menambahkan tombol refresh, notification, atau grid/table toggle.
- Navigasi tanggal diletakkan tepat di bawah header: previous day, tanggal aktif + date picker, next day, dan shortcut Hari Ini.
- Tanggal default adalah hari ini berdasarkan `Asia/Makassar`. Tanggal adalah date-only, bukan instant UTC yang dikonversi di browser.
- Pada mobile, kontrol tanggal boleh wrap menjadi dua baris; urutan dan fungsi kontrol tidak berubah.

### KPI

Tampilkan empat KPI dengan urutan tetap:
1. Total Pegawai.
2. Hadir.
3. Perlu Perhatian.
4. Belum Hadir.

- Satu baris empat kolom pada desktop lebar; dua kolom pada mobile.
- Gunakan card/surface dan typography KPI yang sudah dipakai komponen ringkasan SanMal. Angka tabular, label ringkas, tanpa grafik/sparkline.
- Perlu Perhatian = jumlah pegawai unik yang memiliki >= 1 aktivitas actionable. Jika berguna, jumlah aktivitas dapat ditampilkan sebagai teks sekunder di detail/filter, tetapi bukan angka KPI utama.
- Belum Hadir = jumlah pegawai dengan status `NoRecord` saja; status `Absent` tidak dihitung dalam KPI.
- KPI mengikuti tanggal dan filter yang berlaku; total dihitung atas seluruh hasil filter sebelum pagination.
- KPI **Belum Hadir** menghitung pegawai dengan status `DailyAttendanceStatus::NoRecord` (`no_record`) saja. Status `Absent` (`absent`) bukan sumber KPI; enum tersebut tetap tersedia untuk koreksi eksplisit admin. Jangan menganggap ketiadaan catatan sebagai bukti pegawai benar-benar tidak hadir.

### Toolbar filter

Urutan kontrol:
1. Search pegawai.
2. Filter status kehadiran.
3. Filter aktivitas dengan opsi `Semua aktivitas` dan `Perlu Perhatian`; kategori spesifik hanya ditambahkan jika source data/action-nya terverifikasi dan kebutuhan pengguna mendukung.
4. Reset filter hanya muncul/aktif ketika ada filter non-default.

- Desktop: satu toolbar horizontal jika ruang cukup; kontrol search mengambil ruang fleksibel.
- Mobile: search full width, filter berada pada baris berikutnya dan boleh horizontal-wrap; jangan membuat filter drawer baru.
- Date bukan filter dropdown karena sudah ditangani date navigator.
- Project/location/unit filter tidak masuk scope awal. Tambahkan hanya jika data domain, route, dan kebutuhan operasional terbukti ada.
- Search harus punya label accessible, tombol clear saat terisi, debounce, aman terhadap IME, dan stale response.
- Filter committed tersimpan di URL; disclosure open/closed tidak masuk URL.

### Tabel desktop

Gunakan native semantic table pada viewport desktop (mulai breakpoint `lg`, kecuali shell admin menetapkan breakpoint berbeda yang sudah menjadi standar).

Kolom, urutan, dan tujuan:
1. **Pegawai** — avatar yang sudah ada, nama, nomor pegawai sebagai teks sekunder.
2. **Status** — satu status kehadiran utama.
3. **Masuk** — waktu clock-in efektif atau em dash.
4. **Pulang** — waktu clock-out efektif atau em dash.
5. **Durasi** — hanya durasi tervalidasi; em dash jika tidak tersedia/tidak valid.
6. **Aktivitas** — indikator sekunder berupa jumlah/label aktivitas yang membutuhkan perhatian; tidak menggantikan status kehadiran.
7. **Detail** — tombol disclosure icon-only dengan accessible label.

- Satu pegawai tepat satu primary row. Saat dibuka, satu detail row tepat di bawahnya dengan `colspan` seluruh kolom.
- Jangan menambahkan checkbox, bulk actions, sorting, column picker, sticky first column, atau row navigation dalam scope ini.
- Jangan mengubah row menjadi satu tombol besar; tombol disclosure adalah kontrol terpisah.
- Header kolom memakai label singkat dan kontras sesuai token. Angka/waktu memakai tabular numerals.
- Pagination mempertahankan pola proyek dan ukuran halaman existing (50) kecuali audit menunjukkan standar global berbeda. Tampilkan range dan total jika paginator mendukung.

### Kartu mobile

Pada viewport di bawah breakpoint desktop, render employee card, bukan tabel horizontal yang diperkecil.

Urutan informasi:
1. Header kartu: avatar, nama + nomor pegawai, badge status.
2. Grid dua kolom: Masuk dan Pulang.
3. Durasi sebagai informasi sekunder bila tersedia.
4. Ringkasan aktivitas actionable (mis. `2 perlu perhatian`) jika ada.
5. Tombol disclosure dengan label `Lihat aktivitas` / `Tutup aktivitas`.

- Informasi dan tindakan setara dengan desktop; hanya susunannya yang berubah.
- Hindari kartu bertingkat yang dekoratif, status berulang, dan elemen yang memaksa scroll horizontal.
- Gunakan satu employee card component/presenter bersama untuk menjaga kesetaraan data; markup desktop dan mobile boleh berbeda jika diperlukan untuk semantik/responsive.

### Expanded detail dan timeline

Detail yang dibuka berada tepat di bawah row/card pegawai tersebut. Tidak ada modal untuk membaca timeline, nested accordion, tabs, atau halaman detail baru.

Urutan detail:
1. **Ringkasan hari** — event attendance dan keterangan status/temuan yang relevan.
2. **Aktivitas pada tanggal ini** — timeline vertikal kronologis.
3. **Bukti pendukung** — foto/lokasi hanya untuk event yang memilikinya dan jika user berwenang.
4. **Tindakan** — link/button ke flow existing yang sesuai untuk aktivitas tersebut.

Setiap item timeline hanya memuat:
- waktu lokal WITA;
- jenis aktivitas;
- label/status;
- deskripsi singkat yang sudah disediakan domain;
- sumber (mis. Clock In, pengajuan lembur, permintaan koreksi);
- tindakan existing jika tersedia dan diizinkan.

Urutan menggunakan waktu kejadian/pengajuan yang relevan dan tie-breaker deterministik. Aktivitas tanpa timestamp yang dapat dipercaya tidak boleh diberi waktu rekaan; tampilkan sebagai item tanpa waktu atau tandai belum diketahui.

Tidak ada pembuatan sistem notifikasi, activity feed global, approval center, audit log baru, atau event bus baru. Timeline adalah read-only composition dari sumber data existing. Aksi approval/koreksi harus menuju handler/route existing, tidak mengimplementasikan ulang transisi status.

### Status, warna, dan copy

- Status kehadiran utama dan status aktivitas actionable harus ditampilkan terpisah.
- Badge status menggunakan enum/status mapping dan semantic badge variant yang sudah ada. Jangan menentukan warna dari string label di Blade.
- Status selalu memiliki teks; warna tidak menjadi satu-satunya pembawa makna.
- Gunakan bahasa Indonesia yang konsisten dengan istilah existing: Hadir, Belum Hadir/Belum Ada Catatan (sesuai enum), Izin, Sakit, Cuti, Perlu Ditinjau, Menunggu Persetujuan.
- Jangan menampilkan status yang tidak didukung enum/model aktual.

### State visual

- **Initial/loading:** skeleton atau loading indicator mengikuti pola Livewire/SanMal yang ada; ukuran area KPI/toolbar/table tidak berubah saat loading.
- **Empty dataset:** empty state khusus bila tidak ada pegawai yang dapat ditampilkan.
- **No results:** pesan berbeda ketika filter/search tidak menghasilkan pegawai, dengan aksi Reset Filter.
- **Error:** gunakan flash/inline error pattern existing; jangan tampilkan exception/backend message mentah.
- **Expanded:** tombol disclosure memperlihatkan expanded state; panel detail memiliki surface/border sekunder yang membedakannya tanpa card-in-card berlebihan.
- **Disabled/busy:** kontrol memiliki state visual dan accessible state yang konsisten dengan komponen UI bersama.
- **Dark mode:** seluruh state di atas harus memakai semantic tokens dan diverifikasi pada light serta dark.

## Interaction contract

| Elemen | Aksi | State/persistence | Batasan |
|---|---|---|---|
| Previous/Next date | Ganti satu tanggal | URL date diperbarui; page reset | Tanggal dihitung di timezone laporan |
| Date picker | Pilih tanggal | URL date diperbarui; page reset | Date-only, locale Indonesia |
| Hari Ini | Kembali ke tanggal WITA hari ini | URL date diperbarui | Tidak mengubah filter lain |
| Search | Filter nama pegawai | Debounce; query URL committed | IME-safe, clear button, stale-safe |
| Status filter | Filter status kehadiran | URL; page reset | Whitelist enum valid |
| Activity filter | Semua / Perlu Perhatian | URL; page reset | Tidak mengubah status kehadiran |
| Reset | Kembalikan filter non-date ke default | URL dibersihkan sesuai default | Tanggal tetap |
| Disclosure | Buka/tutup detail pegawai | State lokal Alpine | Tidak ada server request hanya untuk toggle |
| Export Excel | Jalankan export existing | Sesuai kontrak existing | Pertahankan konfirmasi/rentang dan authorization |
| Action activity | Navigasi ke flow existing | Sesuai route existing | Jangan buat approval flow baru |

## Data contract dan batas backend

Satu row view model harus menyediakan nilai yang dibutuhkan tampilan tanpa query dari Blade:
- employee identity: id, name, employee number, avatar source yang sudah diizinkan;
- attendance: primary status enum/value + localized label, clock-in/out effective timestamps, validated duration;
- attention: boolean actionable dan count aktivitas actionable;
- activity summary: kumpulan item timeline yang telah dinormalisasi untuk tanggal terpilih;
- action: route/name + authorization state yang berasal dari server, bukan dirakit dari input client.

KPI query menghasilkan aggregate untuk seluruh employee set yang cocok dengan tanggal dan filter, bukan paginator page. Definisi aggregate harus diselaraskan dengan sumber status aktual.

Batas backend:
- Controller/service existing tetap menjadi sumber aturan domain. Livewire component mengorkestrasi state dan memanggil query/service; jangan memindahkan business rules ke component.
- Jangan menambah endpoint hanya untuk disclosure; prefer data batch untuk satu halaman. Lazy loading hanya boleh dipilih jika ukuran payload terbukti bermasalah dan mekanismenya batch/terukur.
- Jangan melakukan query per employee, per timeline item, atau per KPI card.
- Blade tidak boleh memanggil relasi yang belum eager-loaded, query model, menghitung durasi bisnis, atau menentukan apakah aktivitas actionable.
- Jangan membuat model/tabel/enum baru kecuali data source existing terbukti tidak dapat mewakili requirement dan perubahan domain disetujui terpisah.
- Jangan mengubah schema database, permission policy, audit logging, export format, atau lifecycle status sebagai bagian dari UI redesign.
- Data bukti sensitif hanya disajikan melalui URL/controller existing yang memeriksa authorization.

## Anti-scope / perubahan yang dilarang tanpa persetujuan

- Dashboard analitik, chart, grafik tren, heatmap, kalender mingguan/bulanan baru.
- Tab, view toggle, bulk selection/action, sorting, column customization.
- Filter proyek/lokasi/unit yang belum terverifikasi.
- Halaman detail pegawai/aktivitas baru atau activity feed lintas tanggal.
- Sistem approval, notification, review queue, atau audit log baru.
- Revisi status/enum, aturan keterlambatan, perhitungan lembur/durasi, dan kalender kerja.
- Redesign sidebar/navbar, global theme, design tokens, atau komponen admin lain.
- Dependency frontend baru atau runtime Alpine kedua.

## Referensi visual dan ownership

- Baseline tampilan adalah halaman admin SanMal pada branch target dan komponen shared yang sudah ada, bukan mockup generik.
- Mockup percakapan sebelumnya hanya referensi komposisi; sample date/nama/angka di dalamnya bukan data atau requirement.
- Repository tidak memiliki root `DESIGN.md` atau `UX-CONTRACT.md` pada branch yang diaudit. Karena itu, spesifikasi halaman ini tidak boleh mengklaim sebagai global design system. Implementer wajib mengaudit komponen/token actual dan menggunakan owner yang sudah ada.
- Bila owner untuk date picker, select, badge, table pagination, toast, atau modal belum jelas, selesaikan reuse/ownership pada Task 1 sebelum menulis komponen baru.

## Kriteria visual QA

Review pada viewport desktop lebar, tablet, dan mobile sempit serta light/dark:
- hirarki header → tanggal → KPI → filter → daftar pegawai terbaca jelas;
- tidak ada horizontal overflow pada mobile;
- desktop table memiliki header semantik dan row disclosure yang sejajar;
- mobile card memuat semua field penting tanpa memotong nilai;
- status dan perhatian dapat dibedakan tanpa mengandalkan warna;
- expanded timeline memiliki urutan waktu, grouping, dan tindakan yang jelas;
- loading/empty/no-results/error tidak mengubah geometri halaman secara mengejutkan;
- focus-visible, hover, active, disabled, busy, dan keyboard disclosure bekerja;
- tampilan konsisten dengan satu halaman admin SanMal yang telah distandardisasi.


### Task 1 — Cakupan pegawai berdasarkan periode keaktifan (klarifikasi 10 November 2026)

Pemilik produk menetapkan bahwa keanggotaan pegawai pada Rekap Harian bersifat historis dan mengikuti tanggal laporan, bukan hanya nilai `users.is_active` saat ini.

- Jika akun dinonaktifkan pada tanggal D, pegawai tetap termasuk dalam Rekap Harian untuk tanggal D (hari terakhir aktif), tetapi tidak ditampilkan mulai tanggal D+1.
- Jika akun diaktifkan kembali pada tanggal R, pegawai kembali termasuk mulai tanggal R.
- Dengan demikian, periode aktif bersifat inklusif pada tanggal aktivasi dan tanggal nonaktif terakhir. Untuk beberapa siklus aktif/nonaktif, keanggotaan tanggal laporan ditentukan dari transisi status yang berlaku pada tanggal tersebut.
- Histori attendance, koreksi, cuti/izin/sakit, lembur, dan audit tidak dihapus atau diubah ketika akun dinonaktifkan.
- Export historis harus menerapkan cakupan yang sama per tanggal dalam rentang export: pegawai disertakan pada tanggal yang berada dalam periode aktifnya, bukan sekadar berdasarkan status aktif saat export dijalankan.
- Filter tanggal, daftar pegawai, pencarian, pagination, dan seluruh KPI wajib memakai employee set historis yang sama. KPI tetap dihitung sebelum pagination.
- `email_verified_at` tidak menentukan keanggotaan pegawai. Akun yang aktif tetapi belum memverifikasi email tetap mengikuti periode aktifnya.
- Jangan menambahkan filter role baru tanpa keputusan domain terpisah.

**Sumber transisi dan batasan data:** `UpdateEmployee` saat ini mencatat perubahan `is_active` dalam `audit_logs.old_values` dan `new_values`, dengan `created_at` sebagai waktu transisi. Implementasi harus mengidentifikasi log transisi untuk user yang tepat dan membentuk interval keaktifan dari urutan perubahan tersebut. Jangan memakai `is_active` saat ini sebagai satu-satunya penentu histori. Sebelum implementasi, audit semua jalur yang dapat mengubah `is_active` dan pastikan transisinya tercatat. Jika ditemukan akun/riwayat yang tidak memiliki transisi audit yang dapat dipercaya, laporkan sebagai data gap dan jangan menebak tanggal nonaktif.

**Acceptance tambahan:**
- Pegawai aktif pada tanggal sebelum tanggal nonaktif tetap tampil ketika tanggal tersebut dipilih.
- Pegawai tetap tampil pada tanggal nonaktifnya dan tidak tampil pada hari berikutnya.
- Pegawai yang diaktifkan kembali muncul lagi mulai tanggal aktivasi kembali.
- Perilaku di atas konsisten pada list, semua KPI, filter/search, pagination, dan export rentang tanggal.
- Uji setidaknya satu siklus aktif → nonaktif → aktif kembali, serta beberapa siklus bila model data mendukungnya.
- Data historis dan audit tidak dihapus/ditulis ulang oleh proses pembentukan roster historis.
