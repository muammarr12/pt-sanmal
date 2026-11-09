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
