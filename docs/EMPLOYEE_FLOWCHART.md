# Flowchart Penggunaan Web — Role Employee

Dokumen ini memetakan perjalanan **pegawai (employee)** sejak halaman login
sampai aktivitas utama di portal SanMal. Kode aplikasi adalah sumber kebenaran;
diagram ini merangkum perilaku yang saat ini tersedia di route, controller,
Livewire component, dan test feature.

## Ruang lingkup

- Role: `employee`.
- Bahasa antarmuka: Bahasa Indonesia.
- Alur admin/superadmin belum termasuk dan akan dibuat sebagai dokumen terpisah.
- Jalur aktivasi akun, reset password, dan verifikasi email dicatat sebagai
  cabang pendukung karena tidak selalu terjadi pada setiap login.

## Cara membaca diagram

- Kotak miring menunjukkan halaman atau route.
- Belah ketupat menunjukkan keputusan atau validasi.
- Panah kembali ke halaman sebelumnya berarti pengguna memperbaiki input,
  menunggu keputusan, atau memilih aktivitas lain.

## 1. Alur utama: login sampai portal employee

```mermaid
flowchart TD
    A([Mulai]) --> B["Halaman Login<br/>GET /login"]
    B --> C{Email dan password valid?}
    C -- Tidak --> D[Pesan login gagal]
    D --> B
    C -- Ya --> E{Akun masih aktif?}
    E -- Tidak --> F[Logout otomatis<br/>Sesi dibatalkan]
    F --> B
    E -- Ya --> G{Wajib ganti password awal?}
    G -- Ya --> H["Ganti password awal<br/>GET /ganti-password-awal"]
    H --> I{Password baru valid<br/>dan berbeda dari password sementara?}
    I -- Tidak --> H
    I -- Ya --> J[Password sementara dihapus<br/>Sesi login diperbarui]
    J --> K["Beranda employee<br/>GET /dashboard"]
    G -- Tidak --> K
    K --> L{Profil pegawai terhubung?}
    L -- Tidak --> M[Tampilkan informasi profil belum tersedia<br/>Hubungi administrator]
    M --> N([Selesai sementara])
    L -- Ya --> O{Pilih aktivitas}

    O --> P[Absensi]
    O --> Q[Riwayat absensi]
    O --> R[Permohonan]
    O --> S[Lembur]
    O --> T[Profil]
    O --> U[Notifikasi]
    O --> V[Keamanan akun]
    O --> W["Logout<br/>POST /logout"]

    P --> O
    Q --> O
    R --> O
    S --> O
    T --> O
    U --> O
    V --> O
    W --> B
```

### Middleware yang berlaku setelah login

Halaman employee dilindungi oleh `auth`, `auth.session`,
`EnsureUserIsActive`, dan `EnsurePasswordIsChanged`. Dampaknya:

1. Tamu diarahkan ke halaman login.
2. Session yang tidak lagi cocok dengan password terbaru ditolak.
3. Akun nonaktif dikeluarkan dan diarahkan kembali ke login.
4. Akun yang masih memakai password sementara hanya boleh membuka halaman
   ganti password awal.

Verifikasi email **tidak menjadi prasyarat** untuk membuka portal. Verifikasi
tersedia dari menu Keamanan Akun dan diperlukan kembali setelah email login
diubah.

## 2. Jalur pendukung sebelum atau sesudah login

### Aktivasi akun baru

```mermaid
flowchart LR
    A[Admin membuat akun employee] --> B[Employee menerima link aktivasi]
    B --> C["Aktivasi akun<br/>GET /aktivasi-akun/{token}"]
    C --> D{Token masih valid<br/>dan akun aktif?}
    D -- Tidak --> E[Form ditolak / token tidak dapat dipakai]
    D -- Ya --> F[Employee membuat password]
    F --> G[Token dikonsumsi<br/>Akun siap login]
    G --> H[/Halaman Login/]
```

### Lupa password

```mermaid
flowchart TD
    A["Halaman Login"] --> B["Ajukan reset password<br/>GET /ajukan-reset-password"]
    B --> C[Isi email dan kirim permintaan]
    C --> D[Permintaan menunggu persetujuan admin]
    D --> E{Admin menyetujui?}
    E -- Tidak --> F[Permintaan ditolak]
    E -- Ya --> G[Employee menerima link reset]
    G --> H["Reset password disetujui<br/>GET /reset-password-disetujui/{token}"]
    H --> I{Password valid?}
    I -- Tidak --> H
    I -- Ya --> J[Password diperbarui<br/>Session lama diinvalidasi]
    J --> A
```

## 3. Beranda employee

```mermaid
flowchart TD
    A["Beranda employee<br/>/dashboard"] --> B[Tampilkan identitas dan tanggal hari ini]
    B --> C[Tampilkan status absensi hari ini]
    C --> D[Tampilkan jam masuk, jam pulang,<br/>durasi, dan status permohonan]
    D --> E{Aksi cepat}
    E --> F[Buka Absensi]
    E --> G[Buka Riwayat]
    E --> H[Buka Permohonan]
    E --> I[Buka Lembur]
    E --> J[Buka Profil]
    F --> K[/Halaman Absensi/]
    G --> L[/Riwayat Absensi/]
    H --> M[/Permohonan/]
    I --> N[/Lembur/]
    J --> O[/Profil/]
```

Menu utama employee yang tampil di sidebar/mobile navigation adalah:

| Menu | Route | Fungsi |
|---|---|---|
| Beranda | `/dashboard` | Ringkasan status hari ini dan shortcut |
| Absensi | `/absensi` | Clock-in, mulai lembur, clock-out, dan kalender absensi |
| Riwayat | `/riwayat-absensi` | Melihat detail absensi dan export |
| Permohonan | `/permohonan` | Mengelola izin, sakit, cuti, dan koreksi absensi |
| Lembur | `/lembur` | Membuat dan memantau pengajuan lembur |

Profil, notifikasi, keamanan akun, dan logout diakses melalui menu akun/header.

## 4. Flowchart absensi harian

```mermaid
flowchart TD
    A["Absensi<br/>GET /absensi"] --> B[Pilih tanggal pada strip minggu<br/>atau buka kalender bulanan]
    B --> C{Tanggal hari ini?}
    C -- Tidak --> D[Lihat indikator dan riwayat tanggal terpilih]
    D --> B
    C -- Ya --> E{Mode absensi saat ini}

    E -- clock-in --> F[Pilih jenis kerja:<br/>Kantor atau Onsite/Proyek]
    F --> G[Pilih lokasi atau proyek]
    E -- clock-in blocked --> H[Absensi hari ini sudah digunakan]
    H --> B
    E -- clock-out --> I[Siapkan bukti pulang]
    E -- overtime locked --> J[Jadwal lembur belum dimulai]
    J --> K{Batalkan lembur?}
    K -- Ya --> L[Status lembur menjadi dibatalkan]
    L --> I
    K -- Tidak --> B
    E -- overtime start --> M[Siapkan bukti mulai lembur]

    G --> N[Ambil selfie dari kamera<br/>atau unggah manual]
    I --> N
    M --> N
    N --> O[Ambil lokasi GPS dan address snapshot bila tersedia]
    O --> P{Data bukti valid?}
    P -- Tidak --> Q[Tampilkan error<br/>Selfie, lokasi, akurasi, atau input belum valid]
    Q --> N
    P -- Ya --> R[Tampilkan modal konfirmasi]
    R --> S{Pengguna mengonfirmasi?}
    S -- Tidak --> N
    S -- Ya --> T[Simpan absensi]
    T --> U{Aturan bisnis lolos?}
    U -- Tidak --> V[Tampilkan error bisnis<br/>dan pertahankan form untuk diperbaiki]
    V --> N
    U -- Ya --> W{Jenis absensi}
    W -- Clock-in --> X[Sesi absensi terbuka]
    W -- Mulai lembur --> Y[Lembur berjalan<br/>Sesi kerja tetap terbuka]
    W -- Clock-out --> Z[Sesi absensi ditutup<br/>Jika lembur aktif, lembur selesai]
    X --> AA[Toast berhasil]
    Y --> AA
    Z --> AA
    AA --> B
```

### Bukti yang digunakan

- Clock-in memerlukan jenis kerja; untuk kerja kantor dipilih lokasi kantor,
  sedangkan onsite memakai proyek.
- Clock-in, mulai lembur, dan clock-out memakai selfie sebagai bukti.
- GPS, akurasi, dan alamat disimpan bila tersedia; ketiadaan GPS dapat ditandai
  sebagai status lokasi yang perlu ditinjau, sesuai aturan pencatatan.
- Setelah clock-in, sistem memiliki **sesi terbuka** sampai clock-out dilakukan.

## 5. Flowchart lembur

Pengajuan lembur dapat dibuat dari halaman Lembur atau dari kontrol lembur di
halaman Absensi.

```mermaid
flowchart TD
    A["Lembur<br/>GET /lembur"] --> B[Isi jadwal mulai dan alasan opsional]
    B --> C{Input dan aturan jadwal valid?}
    C -- Tidak --> D[Tampilkan error validasi]
    D --> B
    C -- Ya --> E[Pengajuan tersimpan]
    E --> F[Status persetujuan: Menunggu]
    F --> G{Admin memutuskan}
    G -- Ditolak --> H[Status: Ditolak<br/>Tampilkan catatan admin bila ada]
    G -- Disetujui --> I[Status persetujuan: Disetujui]
    I --> J{Waktu jadwal sudah mulai?}
    J -- Belum --> K[Status operasional: Terjadwal]
    K --> L{Employee membatalkan?}
    L -- Ya --> M[Status operasional: Dibatalkan]
    L -- Tidak --> J
    J -- Ya --> N[Status: Menunggu foto mulai lembur]
    N --> O[Buka Absensi dan ambil selfie + bukti lokasi]
    O --> P{Konfirmasi mulai lembur berhasil?}
    P -- Tidak --> O
    P -- Ya --> Q[Status operasional: Lembur berjalan]
    Q --> R[Clock-out dari halaman Absensi]
    R --> S[Status operasional: Selesai]
```

Status persetujuan dan status operasional lembur ditampilkan terpisah:

| Jenis status | Nilai | Makna bagi employee |
|---|---|---|
| Persetujuan | Menunggu | Belum diputuskan admin |
| Persetujuan | Disetujui | Jadwal lembur dapat dilanjutkan sesuai waktunya |
| Persetujuan | Ditolak | Lembur tidak dapat dilanjutkan sebagai pengajuan disetujui |
| Operasional | Terjadwal | Jadwal sudah dibuat tetapi belum waktunya mulai |
| Operasional | Menunggu foto mulai lembur | Waktu mulai tercapai, bukti foto belum dikonfirmasi |
| Operasional | Lembur berjalan | Foto mulai lembur sudah tercatat |
| Operasional | Selesai | Clock-out sudah tercatat |
| Operasional | Dibatalkan | Employee membatalkan sebelum mulai aktual |
| Operasional | Perlu ditinjau admin | Ada kondisi yang membutuhkan pemeriksaan admin |

## 6. Flowchart permohonan izin, sakit, dan cuti

```mermaid
flowchart TD
    A["Permohonan<br/>GET /permohonan"] --> B[Lihat daftar, filter, urutkan,<br/>atau export]
    B --> C{Buat permohonan baru?}
    C -- Tidak --> D{Ada permohonan pending?}
    D -- Ya --> E{Batalkan?}
    E -- Ya --> F[Status: Dibatalkan]
    E -- Tidak --> B
    D -- Tidak --> B
    C -- Ya --> G["Form permohonan<br/>GET /permohonan/buat"]
    G --> H[Pilih jenis, periode, alasan,<br/>dan lampiran opsional]
    H --> I{Validasi lolos?}
    I -- Tidak --> J[Tampilkan error dan pertahankan input]
    J --> H
    I -- Ya --> K[Permohonan tersimpan]
    K --> L[Status: Menunggu]
    L --> M{Admin memutuskan}
    M -- Disetujui --> N[Status: Disetujui]
    M -- Ditolak --> O[Status: Ditolak + catatan admin bila ada]
    N --> P[Buka Permohonan untuk melihat keputusan]
    O --> P
    P --> B
    F --> B
```

Jenis yang tersedia pada daftar employee mencakup izin, sakit, cuti, lembur,
dan koreksi absensi. Permohonan izin/sakit/cuti dibuat melalui form
`/permohonan/buat`; lembur dan koreksi memiliki form/domain masing-masing.

## 7. Flowchart koreksi absensi

```mermaid
flowchart TD
    A["Ajukan Koreksi Absensi<br/>GET /koreksi-absensi/buat"] --> B[Pilih Clock In atau Clock Out]
    B --> C{Event sudah tercatat?}
    C -- Ya --> D[Pilih event absensi milik sendiri]
    C -- Tidak --> E{Ada sesi Clock In terbuka?}
    E -- Tidak --> F[Form tidak dapat dilanjutkan<br/>untuk kasus lupa Clock Out]
    E -- Ya --> G[Pilih Clock Out dan gunakan sesi terbuka]
    D --> H[Isi waktu yang benar, alasan,<br/>dan lampiran opsional]
    G --> H
    H --> I{Validasi dan aturan sesi valid?}
    I -- Tidak --> J[Tampilkan error]
    J --> H
    I -- Ya --> K[Pengajuan koreksi tersimpan]
    K --> L[Status: Menunggu persetujuan admin]
    L --> M{Admin memutuskan}
    M -- Disetujui --> N[Waktu/status absensi diperbarui]
    M -- Ditolak --> O[Status koreksi: Ditolak]
    N --> P[Buka Permohonan atau Riwayat untuk melihat hasil]
    O --> P
```

Aturan penting:

- Employee hanya dapat mengoreksi record miliknya sendiri.
- Clock Out yang terlupa harus menggunakan sesi Clock In yang masih terbuka.
- Waktu koreksi tidak boleh di masa depan.
- Waktu Clock Out harus setelah Clock In.
- Satu event/sesi tidak boleh memiliki lebih dari satu koreksi pending.

## 8. Riwayat absensi dan export

```mermaid
flowchart TD
    A["Riwayat Absensi<br/>GET /riwayat-absensi"] --> B[Rentang default:<br/>bulan berjalan sampai hari ini]
    B --> C[Filter tanggal dan arah urutan]
    C --> D[Tampilkan ringkasan status dan grup per tanggal]
    D --> E{Pilih detail event?}
    E -- Ya --> F[Lihat waktu, lokasi, status,<br/>dan selfie bila tersedia]
    E -- Tidak --> G{Export?}
    F --> G
    G -- Tidak --> C
    G -- Ya --> H[Request export XLSX dikirim ke background job]
    H --> I[Employee menerima notifikasi saat file siap]
    I --> J[Buka notifikasi dan unduh file]
```

Export riwayat employee dibatasi pada data employee tersebut. Foto selfie juga
hanya dapat dilihat/diunduh oleh pemilik record atau pihak yang berwenang.

## 9. Notifikasi

```mermaid
flowchart TD
    A[Perubahan status, jadwal lembur,<br/>export selesai, atau keamanan akun] --> B[Notifikasi tersimpan]
    B --> C[Badge notifikasi/header menampilkan yang belum dibaca]
    C --> D["Halaman Notifikasi<br/>GET /notifikasi"]
    D --> E{Aksi employee}
    E -- Buka --> F[Tandai notifikasi dibaca<br/>Redirect ke halaman terkait]
    E -- Tandai semua dibaca --> G[Semua notifikasi menjadi dibaca]
    E -- Hapus semua --> H[Inbox notifikasi dikosongkan]
    E -- Tidak ada aksi --> D
```

Notifikasi keputusan permohonan juga tercermin pada badge Permohonan. Saat
halaman Permohonan dibuka, keputusan yang sudah dibaca oleh employee tidak lagi
dihitung sebagai keputusan baru.

## 10. Profil dan keamanan akun

```mermaid
flowchart TD
    A[Menu akun] --> B["Profil<br/>GET /profil"]
    A --> C["Keamanan Akun<br/>GET /keamanan-akun"]

    B --> D{Aksi profil}
    D -- Simpan foto --> E[Validasi dan simpan foto profil]
    D -- Hapus foto --> F[Hapus foto profil]
    D -- Simpan nomor telepon --> G[Perbarui nomor telepon]
    E --> B
    F --> B
    G --> B

    C --> H[Konfirmasi password]
    H --> I{Aksi keamanan}
    I -- Ganti email --> J[Email diperbarui<br/>Verifikasi email di-reset]
    I -- Kirim ulang verifikasi --> K[Link verifikasi dikirim]
    I -- Ganti password --> L[Password diperbarui<br/>Session perangkat lain dicabut]
    J --> C
    K --> C
    L --> C
```

Data identitas/kepegawaian seperti nomor pegawai, jabatan, status, dan tanggal
bergabung ditampilkan sebagai informasi; pengelolaannya dilakukan admin.

## 11. Ringkasan status yang perlu dipahami employee

| Area | Status akhir yang terlihat | Tindakan employee berikutnya |
|---|---|---|
| Absensi | Hadir / belum lengkap / perlu ditinjau | Cek riwayat atau ajukan koreksi bila perlu |
| Permohonan | Menunggu / disetujui / ditolak / dibatalkan | Baca keputusan dan catatan admin |
| Lembur | Menunggu / disetujui / ditolak | Jika disetujui, konfirmasi mulai saat jadwal tiba |
| Lembur operasional | Terjadwal / menunggu foto / berjalan / selesai / dibatalkan | Ikuti langkah foto mulai dan clock-out |
| Koreksi absensi | Menunggu / disetujui / ditolak / dibatalkan | Periksa perubahan pada riwayat absensi |
| Notifikasi | Baru / sudah dibaca / diselesaikan | Buka untuk menuju konteks terkait |

## Referensi implementasi

- Route employee dan middleware: [`routes/web.php`](../routes/web.php),
  [`routes/settings.php`](../routes/settings.php).
- Navigasi employee: [`resources/views/layouts/app/sidebar.blade.php`](../resources/views/layouts/app/sidebar.blade.php).
- Dashboard: [`app/Http/Controllers/AdminDashboardController.php`](../app/Http/Controllers/AdminDashboardController.php)
  dan [`resources/views/pages/dashboard.blade.php`](../resources/views/pages/dashboard.blade.php).
- Absensi: [`app/Livewire/Employee/AttendancePage.php`](../app/Livewire/Employee/AttendancePage.php)
  dan [`resources/views/livewire/employee/attendance-page.blade.php`](../resources/views/livewire/employee/attendance-page.blade.php).
- Permohonan/koreksi/lembur: controller di
  [`app/Http/Controllers`](../app/Http/Controllers) dan view di
  [`resources/views/pages/employee`](../resources/views/pages/employee).
- Alur autentikasi dan middleware: [`docs/ARCHITECTURE.md`](ARCHITECTURE.md)
  dan [`docs/ROUTES.md`](ROUTES.md).

