# Flowchart Penggunaan Web — Role Pegawai

Dokumen ini memetakan perjalanan **pegawai (`employee`)** sejak aktivasi akun dan login sampai seluruh aktivitas utama di portal **SanMal**. Kode aplikasi adalah sumber kebenaran; diagram ini telah diperbarui dan diverifikasi pada commit `3b18de0`.

> Untuk panduan praktis siap baca bagi Pegawai, Admin, dan Superadmin, lihat [`PANDUAN_PENGGUNA.pdf`](PANDUAN_PENGGUNA.pdf).

## Ruang Lingkup

- Role: `employee` (serta area **Aktivitas Saya** bagi `admin`/`superadmin` yang terhubung ke profil pegawai).
- Bahasa antarmuka: Bahasa Indonesia; mendukung tema terang dan gelap.
- Jalur aktivasi akun, ganti password awal, lupa password, dan verifikasi email dicatat sebagai cabang pendukung.

## 1. Alur Utama: Login sampai Portal Pegawai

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
    J --> K["Beranda pegawai<br/>GET /dashboard"]
    G -- Tidak --> K
    K --> L{Profil pegawai terhubung?}
    L -- Tidak --> M[Tampilkan informasi profil belum tersedia<br/>Hubungi administrator]
    M --> N([Selesai sementara])
    L -- Ya --> O{Pilih aktivitas}

    O --> P[Absensi]
    O --> Q[Riwayat]
    O --> R[Permohonan]
    O --> S[Lembur]
    O --> T[Profil]
    O --> U[Notifikasi]
    O --> V[Pusat Unduhan]
    O --> W[Keamanan Akun]
    O --> X["Log out<br/>POST /logout"]

    P --> O
    Q --> O
    R --> O
    S --> O
    T --> O
    U --> O
    V --> O
    W --> O
    X --> B
```

### Middleware yang Berlaku Setelah Login

Seluruh halaman pegawai (termasuk request AJAX Livewire) dilindungi `auth`, `auth.session`, `EnsureUserIsActive`, dan `EnsurePasswordIsChanged`:

1. Pengguna belum login diarahkan ke `/login`.
2. Sesi lama yang tidak cocok dengan password terbaru otomatis ditolak.
3. Akun nonaktif (`is_active = false`) langsung dikeluarkan dan diarahkan ke `/login`.
4. Akun yang masih memakai password sementara (berlaku 24 jam) wajib mengganti password di `/ganti-password-awal` sebelum membuka menu lain.

Verifikasi email **bukan prasyarat** untuk membuka portal, namun tersedia di menu **Keamanan Akun** (`/keamanan-akun`) dan perlu diulang apabila alamat email login diubah.

## 2. Jalur Pendukung Sebelum atau Sesudah Login

### Aktivasi Akun Baru

```mermaid
flowchart LR
    A[Superadmin membuat akun pegawai] --> B[Pegawai menerima email aktivasi<br/>atau password sementara berlaku 24 jam]
    B --> C["Aktivasi akun<br/>GET /aktivasi-akun/{token}"]
    C --> D{Token valid & akun aktif?}
    D -- Tidak --> E[Token ditolak / kedaluwarsa<br/>Minta admin kirim ulang]
    D -- Ya --> F[Pegawai membuat password baru]
    F --> G[Token dikonsumsi<br/>Akun siap login]
    G --> H[/Halaman Login/]
```

### Lupa Password (Berbasis Persetujuan Admin)

```mermaid
flowchart TD
    A["Halaman Login"] --> B["Ajukan reset password<br/>GET /ajukan-reset-password"]
    B --> C[Isi email & kirim permintaan]
    C --> D[Menunggu persetujuan admin<br/>di /admin/pengajuan?tab=reset-password]
    D --> E{Admin menyetujui?}
    E -- Tidak --> F[Permintaan ditolak]
    E -- Ya --> G[Pegawai menerima email tautan reset]
    G --> H["Reset password disetujui<br/>GET /reset-password-disetujui/{token}"]
    H --> I{Password baru valid?}
    I -- Tidak --> H
    I -- Ya --> J[Password diperbarui<br/>Sesi perangkat lain diinvalidasi]
    J --> A
```

## 3. Navigasi Portal Pegawai

### Sidebar Desktop & Mobile Dock

| Menu Sidebar | Mobile Dock (Bawah) | URI | Fungsi |
|---|---|---|---|
| Beranda | Beranda | `/dashboard` | Ringkasan status hari ini & aksi cepat |
| Absensi | Tombol tengah (ikon jam) | `/absensi` | Clock-in, mulai lembur, clock-out, dan kalender |
| Riwayat | Riwayat | `/riwayat-absensi` | Detail riwayat absensi, foto selfie, & ekspor |
| Permohonan | Pengajuan | `/permohonan` | Daftar terpadu izin/sakit/cuti, lembur, & koreksi |
| Lembur | *(via Pengajuan / sidebar)* | `/lembur` | Pengajuan & pemantauan status lembur |

Menu akun & utilitas di header/sidebar: **Tema Terang/Gelap**, **Notifikasi** (`/notifikasi`), **Profil** (`/profil`), **Pusat Unduhan** (`/ekspor`), **Keamanan Akun** (`/keamanan-akun`), dan **Log out**.

## 4. Flowchart Absensi Harian

```mermaid
flowchart TD
    A["Absensi<br/>GET /absensi"] --> B[Pilih tanggal di strip mingguan<br/>atau kalender bulanan]
    B --> C{Tanggal hari ini?}
    C -- Tidak --> D[Lihat indikator & riwayat tanggal terpilih]
    D --> B
    C -- Ya --> E{Mode absensi saat ini}

    E -- clock-in --> F[Pilih jenis kerja:<br/>Kantor atau Onsite/Proyek]
    F --> G[Pilih lokasi kantor atau proyek aktif]
    E -- clock-in blocked --> H[Sesi absensi hari ini sudah ditutup]
    H --> B
    E -- clock-out --> I[Siapkan bukti pulang]
    E -- overtime locked --> J[Jadwal lembur disetujui belum mulai]
    J --> K{Batalkan lembur?}
    K -- Ya --> L[Status lembur menjadi Dibatalkan]
    L --> I
    K -- Tidak --> B
    E -- overtime start --> M[Siapkan bukti mulai lembur]

    G --> N[Ambil foto selfie kamera<br/>atau unggah manual maks. 200 KB]
    I --> N
    M --> N
    N --> O[Ambil lokasi GPS akurasi ≤ ±100 m<br/>& snapshot alamat bila tersedia]
    O --> P{Validasi bukti lolos?}
    P -- Tidak --> Q[Tampilkan pesan error<br/>Perbaiki foto atau lokasi]
    Q --> N
    P -- Ya --> R[Tampilkan modal konfirmasi]
    R --> S{Konfirmasi kirim?}
    S -- Tidak --> N
    S -- Ya --> T[Simpan absensi]
    T --> U{Aturan bisnis lolos?}
    U -- Tidak --> V[Tampilkan error & pertahankan form]
    V --> N
    U -- Ya --> W{Jenis absensi}
    W -- Masuk --> X[Sesi absensi terbuka]
    W -- Mulai lembur --> Y[Lembur berjalan<br/>Sesi kerja tetap terbuka]
    W -- Pulang --> Z[Sesi ditutup<br/>Jika lembur aktif, lembur selesai]
    X --> AA[Toast berhasil]
    Y --> AA
    Z --> AA
    AA --> B
```

### Ketentuan Bukti & Zona Waktu

- **Foto selfie wajib:** format `JPG`, `JPEG`, `PNG`, atau `WEBP`, ukuran maksimal **200 KB** (otomatis dikompresi dari kamera).
- **Lokasi GPS:** bila tersedia, akurasi harus **≤ ±100 meter**. Untuk kerja **Kantor**, zona waktu sesi ditetapkan ke zona perusahaan (**WITA**); untuk kerja **Onsite (Proyek)**, zona waktu diresolusi otomatis dari koordinat GPS Indonesia (**WIB / WITA / WIT**). Bila GPS tidak tersedia, absensi tetap dapat dicatat dengan status lokasi `Tidak tersedia` untuk ditinjau admin.

## 5. Flowchart Lembur

Pengajuan lembur dapat dibuat di halaman **Lembur** (`/lembur`, Livewire SFC `pages::employee.lembur`) maupun dari kontrol lembur di halaman **Absensi** (`/absensi`).

```mermaid
flowchart TD
    A["Lembur<br/>GET /lembur"] --> B[Isi jadwal mulai, estimasi selesai,<br/>dan alasan opsional]
    B --> C{Validasi jadwal lolos?}
    C -- Tidak --> D[Tampilkan error validasi]
    D --> B
    C -- Ya --> E[Pengajuan tersimpan<br/>Persetujuan: Menunggu persetujuan]
    E --> F{Keputusan Admin}
    F -- Ditolak --> G[Status: Ditolak + catatan admin]
    F -- Disetujui --> H[Persetujuan: Disetujui]
    H --> I{Waktu jadwal sudah tiba?}
    I -- Belum --> J[Operasional: Terjadwal]
    J --> K{Batalkan lewat modal konfirmasi?}
    K -- Ya --> L[Operasional: Dibatalkan]
    K -- Tidak --> I
    I -- Ya --> M[Operasional: Menunggu foto mulai lembur]
    M --> N[Buka /absensi & kirim foto + lokasi mulai lembur]
    N --> O{Berhasil?}
    O -- Tidak --> N
    O -- Ya --> P[Operasional: Lembur berjalan]
    P --> Q[Lakukan Clock-out di /absensi]
    Q --> R[Operasional: Selesai]
```

> Bila pegawai lupa mengambil foto mulai lembur, admin dapat memberikan **pengecualian foto** (status menjadi `Perlu ditinjau admin`) agar pegawai tetap bisa melakukan clock-out, kemudian admin melakukan **finalisasi lembur**. Pegawai juga dapat mengekspor daftar lembur ke XLSX via `/lembur/ekspor`.

## 6. Flowchart Permohonan Izin, Sakit, dan Cuti

```mermaid
flowchart TD
    A["Permohonan<br/>GET /permohonan"] --> B[Lihat daftar terpadu, filter,<br/>urutkan, atau ekspor XLSX]
    B --> C{Buat permohonan baru?}
    C -- Tidak --> D{Ada permohonan Menunggu?}
    D -- Ya --> E{Batalkan?}
    E -- Ya --> F[Status: Dibatalkan]
    E -- Tidak --> B
    D -- Tidak --> B
    C -- Ya --> G["Form Permohonan<br/>GET /permohonan/buat"]
    G --> H[Pilih jenis Izin/Sakit/Cuti,<br/>tanggal mulai-selesai, alasan min. 5 karakter,<br/>& lampiran opsional JPG/PNG/PDF maks. 1 MB]
    H --> I{Validasi lolos?}
    I -- Tidak --> J[Tampilkan error & pertahankan input]
    J --> H
    I -- Ya --> K[Status: Menunggu]
    K --> L{Keputusan Admin}
    L -- Disetujui --> M[Status: Disetujui<br/>Tercermin pada Rekap Harian]
    L -- Ditolak --> N[Status: Ditolak + catatan admin]
    M --> B
    N --> B
    F --> B
```

## 7. Flowchart Koreksi Absensi (4 Jenis)

```mermaid
flowchart TD
    A["Ajukan Koreksi Absensi<br/>GET /koreksi-absensi/buat"] --> B{Pilih jenis koreksi}
    B -- Koreksi waktu event --> C[Pilih record Masuk / Mulai lembur / Pulang<br/>milik sendiri yang sudah tercatat]
    B -- Lupa absen pulang --> D[Pilih sesi Clock In terbuka<br/>yang bukan sesi aktif hari ini]
    B -- Lupa absen satu hari --> E[Isi waktu Masuk & Pulang,<br/>zona waktu WIB/WITA/WIT,<br/>serta Kantor/Lokasi atau Onsite/Proyek]
    B -- Lupa mulai lembur --> F[Isi waktu Mulai lembur<br/>pada sesi terkait]
    C --> G[Isi alasan min. 5 karakter<br/>& lampiran opsional JPG/PNG/PDF maks. 1 MB]
    D --> G
    E --> G
    F --> G
    G --> H{Validasi & aturan sesi lolos?}
    H -- Tidak --> I[Tampilkan error]
    I --> G
    H -- Ya --> J[Status: Menunggu persetujuan]
    J --> K{Keputusan Admin}
    K -- Disetujui --> L[Waktu/record absensi diperbarui<br/>Lembur & temuan terkait diselaraskan]
    K -- Ditolak --> M[Status: Ditolak + catatan admin]
```

Aturan penting:
- Pegawai hanya dapat mengoreksi data miliknya sendiri dan dapat membatalkan koreksi selama masih berstatus `Menunggu persetujuan`.
- Waktu koreksi tidak boleh berada di masa depan, dan waktu Pulang harus setelah waktu Masuk.
- Satu event/sesi tidak boleh memiliki lebih dari satu koreksi `Menunggu persetujuan` secara bersamaan.

## 8. Riwayat Absensi, Ekspor & Pusat Unduhan

```mermaid
flowchart TD
    A["Riwayat Absensi<br/>GET /riwayat-absensi"] --> B[Filter rentang tanggal & urutan]
    B --> C[Lihat ringkasan status, detail event,<br/>lokasi, & foto selfie]
    C --> D{Ekspor XLSX?}
    D -- Tidak --> B
    D -- Ya --> E{Jumlah baris ≤ 500?}
    E -- Ya --> F[File XLSX langsung terunduh]
    E -- Tidak, ≤ 10.000 --> G[Diantrekan ke latar belakang<br/>Redirect ke Pusat Unduhan /ekspor]
    G --> H[Notifikasi dikirim saat file siap]
    H --> I["Pusat Unduhan<br/>GET /ekspor"]
    I --> J[Unduh file XLSX<br/>Tersimpan selama 7 hari]
```

## 9. Notifikasi, Profil & Keamanan Akun

- **Notifikasi (`/notifikasi`):** menampilkan pembaruan keputusan permohonan/koreksi/lembur, jadwal lembur, serta notifikasi file ekspor siap diunduh. Mendukung tandai dibaca per item, tandai semua dibaca, dan hapus semua.
- **Profil (`/profil`):** memperbarui foto profil dan nomor telepon; data kepegawaian (nomor pegawai, jabatan, status kepegawaian, tanggal bergabung) dikelola oleh Admin/Superadmin.
- **Keamanan Akun (`/keamanan-akun`):** dilindungi konfirmasi password untuk mengganti email login, mengirim ulang tautan verifikasi email, dan mengganti password (otomatis mencabut sesi perangkat lain).
