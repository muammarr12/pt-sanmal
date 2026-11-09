# Admin Kehadiran — Monitoring Workspace & Review Findings

- **Status:** Draft untuk persetujuan
- **Tanggal:** 2026-11-09
- **Branch acuan:** `feature/ui-redesign`
- **Area:** Admin → Kehadiran
- **Ukuran:** Project (UI + backend + data model)

## 1. Intent

Mendesain ulang halaman Admin → Kehadiran menjadi **Split Monitoring Workspace**: admin dapat memantau aktivitas absensi terbaru sekaligus menemukan indikasi yang perlu ditinjau, tanpa mencampur fakta absensi dengan kesimpulan pelanggaran kebijakan.

Sistem saat ini belum memiliki kebijakan jam kerja umum yang lengkap: jadwal harian, hari kerja/weekend, toleransi keterlambatan, dan batas durasi kerja belum menjadi dasar penilaian universal. Karena itu, tahap awal menggunakan deteksi berbasis fakta dan durasi yang dapat dihitung dari data absensi yang tersedia.

## 2. Temuan kondisi kode saat ini

Berdasarkan branch `feature/ui-redesign`:

- Halaman `resources/views/pages/admin/⚡kehadiran.blade.php` adalah Livewire Volt dan membatasi akses melalui `isManager()`.
- Halaman menampilkan ringkasan, filter, aktivitas terbaru, pagination, detail bukti, GPS, foto, ekspor, serta koreksi timestamp.
- Daftar `notYetPresent` hanya dihitung saat rentang tanggal tepat satu hari dan filter tambahan tertentu kosong. Daftar ini mengecualikan akun nonaktif, cuti disetujui, dan koreksi status harian. Ia tidak mengetahui jadwal kerja atau weekend.
- `AttendanceRecord` sudah memiliki `session_anchor_id`, event ClockIn/ClockOut, koreksi timestamp, dan metode untuk memperoleh waktu efektif tanpa mengubah bukti asli.
- `RecordAttendance::openSession()` mendefinisikan sesi terbuka sebagai ClockIn anchor yang belum memiliki event ClockOut. Event mulai lembur tidak menutup sesi.
- Sistem sudah memiliki `OvertimeRequest`, status approval, status sesi lembur (`scheduled`, `awaiting_photo`, `in_progress`, `completed`, `cancelled`, `needs_review`), serta relasi ke ClockIn/OvertimeStart/ClockOut.
- Sistem sudah memiliki cuti dan koreksi status harian. Karena itu, fitur baru harus mengintegrasikan sumber data ini dan tidak membuat duplikasi alur approval yang sudah ada.
- Tidak ditemukan model kebijakan jadwal kerja umum dalam file yang diperiksa. `DESIGN.md` pada root branch tidak ditemukan saat pemeriksaan.

## 3. Goals

1. Menjadikan aktivitas absensi terbaru tetap sebagai area utama monitoring.
2. Menambahkan panel antrean **Perlu Perhatian** yang berisi temuan terdeteksi, bukan vonis pelanggaran.
3. Memberikan alasan, waktu deteksi, prioritas, konteks sesi, dan status tindak lanjut untuk setiap temuan.
4. Memungkinkan admin meninjau, memberi catatan, menyelesaikan, atau menandai temuan sebagai bukan masalah.
5. Mempertahankan bukti absensi asli, jejak koreksi, dan audit trail.
6. Menyiapkan arsitektur kebijakan kerja untuk kelak menilai keterlambatan, ketidakhadiran, dan durasi kerja berdasarkan aturan perusahaan.

## 4. Non-goals

- Menentukan atau mengubah jam kerja resmi perusahaan pada tahap ini.
- Menganggap Sabtu/Minggu otomatis hari kerja atau hari libur.
- Menentukan keterlambatan atau ketidakhadiran sebagai pelanggaran sebelum jadwal kerja ditetapkan.
- Mengubah bukti asli `recorded_at`, foto, koordinat, atau snapshot.
- Mengganti workflow permohonan lembur, cuti, atau koreksi absensi yang sudah ada.
- Membuat keputusan disipliner atau payroll otomatis dari temuan.
- Menambahkan global search atau navigasi baru yang tidak diperlukan oleh pola aplikasi saat ini.

## 5. Approaches considered

### A. Activity-first
Mempertahankan halaman sebagai daftar aktivitas dengan ringkasan sederhana. Perubahan backend minimal, tetapi admin tetap harus menemukan indikasi secara manual.

### B. Exception-first
Menjadikan antrean anomali sebagai konten utama. Ini memerlukan klasifikasi yang matang dan berisiko memberi kesan bahwa sistem sudah mengetahui aturan kerja, padahal kebijakannya belum tersedia.

### C. Split Monitoring Workspace — dipilih
Membagi halaman menjadi dua fokus yang saling melengkapi: aktivitas terbaru dan antrean Perlu Perhatian. Deteksi awal hanya memakai fakta teknis yang tersedia; penilaian berbasis kebijakan ditunda sampai aturan kerja dikonfigurasi.

**Alasan pemilihan:** mempertahankan kegunaan halaman yang sudah ada, memberi admin jalur tindak lanjut yang nyata, dan menghindari false positive dari asumsi jam kerja yang belum disepakati.

## 6. Prinsip domain dan terminologi

- **Attendance event:** bukti kejadian absensi yang tercatat.
- **Session:** rangkaian event yang berakar pada ClockIn anchor.
- **Finding / temuan:** indikasi yang dihasilkan rule detector dan membutuhkan perhatian.
- **Review:** tindakan admin untuk memeriksa temuan.
- **Policy evaluation:** penilaian berdasarkan kebijakan jadwal kerja yang berlaku.
- **Perlu Ditinjau:** temuan yang belum selesai diperiksa; bukan label pelanggaran.
- **Belum Ada Catatan:** status faktual untuk pegawai pada tanggal tertentu; tidak identik dengan mangkir.

UI harus konsisten menggunakan istilah “indikasi”, “temuan”, dan “perlu ditinjau”. Hindari istilah “pelanggaran”, “terlambat”, atau “mangkir” untuk rule yang belum didukung kebijakan.

## 7. Deteksi awal (policy-independent)

Rule awal yang disepakati:

### 7.1 Sesi terbuka terlalu lama
- Kondisi: terdapat sesi ClockIn yang belum memiliki ClockOut efektif dan umur sesi mencapai lebih dari 12 jam.
- Ambang 12 jam adalah konfigurasi awal yang dapat diubah, bukan konstanta permanen dan bukan batas jam kerja resmi.
- Buat satu temuan aktif per sesi dan rule; jangan membuat temuan baru setiap kali scheduler berjalan.
- Tampilkan ClockIn efektif, durasi berjalan, waktu terakhir diperiksa, dan status lembur terkait.
- Jika ada lembur aktif/terjadwal/menunggu konfirmasi pada sesi tersebut, tampilkan konteks itu dan hindari menyebutnya sebagai pelanggaran. Temuan tetap dapat ditampilkan untuk memastikan sesi memang masih berjalan. Builder harus memeriksa status OvertimeRequest secara spesifik sebelum memutuskan suppression atau prioritas.
- Jika sesi ditutup dengan ClockOut, temuan terbuka diperbarui menjadi selesai otomatis dengan alasan “Sesi telah ditutup”, tanpa menghapus riwayat review.

### 7.2 Event/session yang secara teknis tidak konsisten
- Kandidat rule: urutan waktu event tidak masuk akal terhadap anchor/sesi atau event tidak terhubung secara ambigu.
- Jangan aktifkan rule ini sebelum implementer menginventarisasi invariant yang sudah dijamin oleh action, database constraint, dan jalur internal pembuatan event. Hindari mengulang validasi yang sudah mustahil dilanggar atau menandai data historis yang sah.
- Jika kelak diaktifkan, temuan harus menyimpan event terkait dan penjelasan yang dapat dipahami admin.

### 7.3 Koreksi absensi
- Koreksi yang diajukan/disetujui adalah konteks audit, bukan anomali otomatis.
- Tampilkan sebagai filter/konteks atau tautan ke detail koreksi yang sudah ada; jangan membuat temuan duplikat tanpa rule yang jelas.

### 7.4 Belum ada catatan pada satu tanggal
- Pertahankan daftar yang ada sebagai informasi “Belum Ada Catatan”, bukan temuan pelanggaran.
- Hanya tampilkan pada satu tanggal yang dipilih dan saat filter yang relevan tidak membuat cakupan ambigu.
- Tetap kecualikan cuti disetujui dan koreksi status harian sesuai perilaku saat ini.
- Sampai kebijakan hari kerja tersedia, jangan menyimpulkan pegawai seharusnya bekerja pada tanggal tersebut. Beri penjelasan bahwa ini hanya pemeriksaan catatan untuk tanggal yang dipilih.

## 8. Future policy foundation

Rancang fondasi yang dapat menampung kebijakan tanpa mengaktifkan evaluasi kebijakan sekarang.

Konsep minimum yang perlu dipertimbangkan:
- `work_schedules` / definisi pola jadwal: nama, zona waktu, jam mulai/selesai, aturan lintas tengah malam, durasi istirahat bila diperlukan, status aktif, dan periode berlaku.
- `work_schedule_days` atau representasi setara: hari dalam minggu yang dijadwalkan bekerja, sehingga weekend tidak diasumsikan.
- Penugasan jadwal ke pegawai/tim dengan tanggal mulai dan berakhir, agar perubahan jadwal historis tidak mengubah penilaian masa lalu.
- Parameter kebijakan: toleransi keterlambatan dan batas durasi/istirahat jika perusahaan menyetujuinya.
- Kalender hari libur/pengecualian dan integrasi dengan cuti yang telah ada.
- Aturan lembur tetap menggunakan domain `OvertimeRequest` yang sudah ada; hindari membuat tabel lembur kedua.

**Batas tahap ini:** schema dan domain policy dapat dirancang sebagai fase terpisah. Jangan membuat UI pengaturan jadwal atau mengaktifkan penilaian keterlambatan/ketidakhadiran sebelum kebijakan bisnis disetujui. Builder perlu memeriksa apakah fondasi jadwal lebih tepat dibuat dalam scope implementasi ini atau dipisahkan menjadi milestone berikutnya; rekomendasi desain adalah memisahkan milestone policy agar scope dan migrasi tetap terkendali.

## 9. Temuan dan workflow review

Desain backend perlu menyediakan entitas temuan yang persisten, bukan hanya menghitung daftar dinamis di Blade.

Field konseptual minimum:
- identitas rule dan versi rule;
- employee;
- referensi sesi/attendance event bila relevan;
- tanggal konteks dalam zona waktu sesi;
- severity/priority;
- status review;
- waktu pertama dan terakhir terdeteksi;
- snapshot data minimum yang menjelaskan temuan;
- assignee/reviewer bila fitur penugasan memang dibutuhkan;
- catatan review dan resolusi;
- metadata penutupan otomatis oleh detector.

Status yang direkomendasikan:
- `open`: baru terdeteksi dan belum ditinjau;
- `in_review`: sedang ditinjau;
- `resolved`: selesai dengan tindak lanjut/penjelasan;
- `dismissed`: ditandai bukan masalah/false positive dengan alasan wajib.

Aturan lifecycle:
- Temuan yang sama harus di-upsert berdasarkan kombinasi rule + entitas sumber (mis. session anchor), bukan dibuat berulang.
- Deteksi ulang memperbarui `last_detected_at`, bukan menghapus catatan review.
- Perubahan status review harus mencatat aktor, waktu, status sebelumnya/baru, dan alasan bila relevan.
- Temuan tidak boleh mengubah attendance record.
- Jika sumber berubah (misalnya sesi mendapat ClockOut), detector menutup temuan secara otomatis dan menyimpan alasan.
- Jika rule versi baru mengubah semantik, jangan diam-diam mengubah temuan lama; simpan rule version atau strategi migrasi yang eksplisit.
- Hindari hard delete temuan yang pernah dilihat atau ditindaklanjuti.

Builder harus memilih detail skema final (misalnya tabel findings + finding activities) berdasarkan konvensi repository, indeks, foreign key, soft delete, dan kebutuhan audit yang ada.

## 10. UI workspace

### 10.1 Struktur
- Gunakan page header dan sistem navigasi admin yang sudah ada.
- Area ringkasan singkat di atas untuk jumlah catatan/aktivitas, temuan terbuka, dan indikator relevan lain yang benar-benar tersedia.
- Konten utama dibagi menjadi:
  1. **Perlu Perhatian**: antrean temuan, jumlah terbuka, prioritas, alasan ringkas, durasi/waktu, dan aksi “Tinjau”.
  2. **Aktivitas Terbaru**: tabel/list aktivitas absensi yang sudah ada.
- Filter aktivitas yang ada tetap tersedia: rentang tanggal, pegawai, klien, lokasi, proyek, pencarian, jenis absensi, dan jenis kerja.
- Filter temuan perlu disesuaikan dengan status, rule, prioritas, tanggal, dan pegawai; jangan membuat kontrol yang tidak didukung query backend.
- Detail temuan menampilkan bukti sumber dan konteks sesi, serta tautan ke detail absensi yang sudah ada.
- Panel “Belum Ada Catatan” tetap dibedakan secara visual dan semantik dari antrean temuan.

### 10.2 Responsive
- Desktop: panel temuan dan aktivitas dapat tampil berdampingan atau bertumpuk sesuai lebar konten; tabel aktivitas tetap terbaca.
- Mobile: antrean temuan tampil sebagai kartu ringkas dengan alasan dan aksi yang jelas; aktivitas mengikuti pola kartu mobile yang sudah ada.
- Jangan memaksakan tabel lebar pada viewport kecil.

### 10.3 Design system
- Reuse IBM Plex Sans/Mono, token warna, spacing, radius, badge, page header, filter panel, export button, photo preview, dan pola modal yang sudah ada.
- Warna severity hanya untuk prioritas temuan yang nyata; status review dan severity harus dibedakan.
- Jangan menggunakan angka mockup sebagai data riil. Seluruh angka harus berasal dari query.

## 11. Permissions and audit

- Pertahankan guard halaman saat ini (`isManager()`) untuk akses monitoring.
- Verifikasi authorization policy untuk setiap aksi review di backend, bukan hanya menyembunyikan tombol.
- Tentukan apakah admin dan superadmin sama-sama dapat meninjau berdasarkan role/kontrak role yang sudah berlaku; jangan memperluas hak tanpa memeriksa policy/role yang ada.
- Semua perubahan status temuan harus diaudit.
- Temuan tidak boleh mengizinkan perubahan langsung terhadap bukti absensi.
- Koreksi timestamp tetap memakai workflow koreksi yang sudah ada.

## 12. Data, timezone, and scheduling

- Gunakan zona waktu event/sesi untuk menghitung durasi dan tanggal konteks; aplikasi saat ini menggunakan Asia/Makassar sebagai default dan menyimpan timezone pada attendance record.
- Durasi sesi dihitung dari waktu ClockIn efektif terhadap waktu sekarang, dengan memperhatikan koreksi yang disetujui.
- Jangan menganggap tanggal kalender server sebagai tanggal lokal pegawai.
- Detector harus idempotent dan aman berjalan berkala.
- Tentukan strategi pemrosesan: scheduler periodik untuk menemukan sesi melewati ambang, ditambah event-driven close saat ClockOut tersimpan. Jangan hanya mengandalkan halaman dibuka admin.
- Indeks untuk pencarian status, rule, employee, source reference, dan timestamps perlu dipertimbangkan.
- Perhatikan race condition saat ClockOut terjadi bersamaan dengan detector.

## 13. Loading, empty, and error states

- Loading/skeleton untuk panel temuan dan aktivitas.
- Empty state antrean: “Tidak ada temuan yang perlu ditinjau.”
- Error state panel independen agar kegagalan antrean tidak menghilangkan aktivitas (dan sebaliknya).
- Empty state filter menjelaskan bahwa tidak ada hasil pada filter yang dipilih.
- Temuan dismissed/resolved tetap dapat ditemukan melalui filter riwayat bila dibutuhkan.
- Aksi review harus memberi feedback sukses/gagal dan mencegah submit ganda.

## 14. Acceptance criteria

1. Admin dapat melihat aktivitas terbaru dan antrean temuan pada satu workspace.
2. Sesi ClockIn yang terbuka lebih dari threshold konfigurasi menghasilkan satu temuan, bukan temuan duplikat setiap scheduler run.
3. Threshold 12 jam dapat diubah melalui konfigurasi yang terdokumentasi.
4. Temuan menyebut indikasi dan alasannya; tidak pernah menyebut keterlambatan/mangkir tanpa kebijakan aktif.
5. Status lembur yang sudah ada ditampilkan sebagai konteks; detector tidak membuat domain lembur baru.
6. Saat ClockOut tercatat, temuan sesi terbuka diselesaikan otomatis dengan audit alasan.
7. Admin yang berwenang dapat memulai review, menyelesaikan, atau dismiss dengan alasan; semua tindakan tercatat.
8. Bukti absensi asli tidak berubah oleh detector atau workflow review.
9. “Belum Ada Catatan” tidak muncul sebagai temuan pelanggaran dan tidak menganggap weekend sebagai hari kerja.
10. Filter, pagination, detail bukti, GPS, foto, ekspor, dan koreksi yang ada tetap berfungsi.
11. Layout desktop dan mobile tetap usable.
12. Tes mencakup threshold sebelum/sesudah 12 jam, sesi dengan overtime states, ClockOut race/idempotency, koreksi timestamp, timezone Asia/Makassar, dan authorization.

## 15. Open implementation decisions (builder-owned)

- Skema final tabel temuan dan audit event, dengan konvensi repository.
- Cara menjalankan detector (scheduled command/job) dan cara menutup temuan pada ClockOut.
- Apakah rule ketidakkonsistenan event layak diaktifkan setelah audit invariant.
- Prioritas visual awal untuk sesi >12 jam dan penyesuaiannya terhadap status overtime.
- Apakah konfigurasi threshold diletakkan di config/env atau tabel settings; rekomendasi awal config yang mudah diubah dan terdokumentasi, kecuali kebutuhan admin UI memang sudah ada.
- Apakah policy schedule foundation dipisahkan ke milestone lanjutan; rekomendasi: pisahkan agar policy bisnis dapat disepakati sebelum migrasi dan evaluasi.

## 16. Delivery boundaries

Dokumen ini adalah spesifikasi desain, bukan izin implementasi. Setelah persetujuan, langkah berikutnya adalah membuat implementation plan yang memisahkan:
1. backend findings + detector + audit;
2. UI workspace;
3. tests, migration safety, and verification;
4. policy scheduling sebagai milestone terpisah kecuali scope disetujui ulang.

Tidak ada kode aplikasi yang diubah sebagai bagian dari penyusunan spesifikasi ini.



## 16. Implementasi UI Task 5 — keputusan tambahan

Keputusan yang dikonfirmasi saat eksekusi Task 5:

- Saat halaman pertama kali dibuka, aktivitas dan temuan dibatasi pada tanggal hari ini berdasarkan zona waktu `Asia/Makassar`.
- Penetapan tanggal dilakukan di server melalui `CarbonImmutable::now('Asia/Makassar')`; tanggal browser dan timezone server tidak menjadi sumber kebenaran.
- Filter tanggal yang sudah ada berlaku untuk aktivitas dan temuan agar rentang data tetap konsisten. Filter pegawai yang sudah ada juga dipakai bersama.
- Filter khusus temuan hanya mencakup status, rule, dan prioritas; tidak menambah kontrol tanggal/pegawai duplikat.
- Status default antrean adalah aktif (`open` + `in_review`). Status selesai dan bukan masalah tetap dapat dicari melalui filter status.
- Tombol Reset filter mengembalikan tanggal ke hari ini (WITA), mengosongkan filter aktivitas/temuan lain, dan mengembalikan status antrean ke aktif.
- Panel Perlu Perhatian menampilkan badge jumlah temuan aktif yang dinamis. Panel terbuka secara default jika ada temuan aktif atau hasil histori sesuai filter; panel tertutup jika tidak ada hasil yang cocok. Query error membuka panel dan menyediakan aksi coba lagi. Tombol disclosure memakai elemen button, `aria-expanded`, dan `aria-controls`.
- Kegagalan query temuan harus menampilkan status error khusus, bukan empty state yang memberi kesan query berhasil dan hasilnya nol. Aktivitas tetap dapat digunakan jika query temuan gagal; admin dapat mencoba query kembali.
- Default date hari ini tidak dihitung sebagai filter tambahan aktif. Pemilihan tanggal historis tetap dihitung sebagai filter aktif.
- Validasi catatan penyelesaian/alasan dismiss ditautkan ke field terkait. Kegagalan penyimpanan menampilkan pesan yang dapat dipulihkan tanpa menutup konteks review.
- Detail durasi berjalan dihitung ulang dari waktu ClockIn efektif pada timezone sesi, bukan hanya memakai angka snapshot detector yang mungkin sudah kedaluwarsa.
- Tidak ada library frontend baru. Gunakan Alpine.js dan Livewire yang sudah tersedia serta komponen UI SanMal.
