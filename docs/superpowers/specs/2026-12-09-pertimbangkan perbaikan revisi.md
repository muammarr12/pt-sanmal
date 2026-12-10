# Pertimbangkan Perbaikan Revisi — Butuh Keputusan

**Repo:** `muammarr12/pt-sanmal` (branch `revisi`)
**Tanggal review:** 10 Desember 2026

Dokumen ini berisi temuan yang **bukan sekadar bug**. Tiap poin menyangkut keputusan bisnis, kebijakan, atau trade-off, sehingga perlu dipertimbangkan (dan idealnya dikonfirmasi ke client) sebelum diubah. Temuan yang jelas harus diperbaiki ada di `perbaikan revisi.md`.

---

## 1. Tidak ada 2FA untuk admin dan superadmin

**Tingkat:** sedang
**File:** `config/fortify.php`, `app/Models/User.php`

### Temuan
`config/fortify.php` hanya mengaktifkan `Features::emailVerification()`. Padahal model `User` sudah memiliki kolom 2FA (`two_factor_secret`, dst.), jadi fondasinya sudah ada. Akun admin dan superadmin dapat:
- melihat KTP, NPWP, dan nomor rekening pegawai,
- mengoreksi absensi dan menyetujui lembur (yang memengaruhi payroll),
- membuka password sementara pegawai.

Jika satu akun admin bocor, dampaknya langsung ke data pribadi dan penggajian.

### Opsi
| Opsi | Keterangan | Konsekuensi |
|---|---|---|
| A. Wajib 2FA untuk admin & superadmin | Aktifkan `Features::twoFactorAuthentication()`, paksa pengaturan 2FA saat login pertama | Paling aman; admin perlu aplikasi authenticator |
| B. 2FA opsional | Aktifkan fitur, tetapi tidak dipaksa | Mudah diadopsi, tetapi sering tidak dipakai |
| C. Tidak ada 2FA | Kondisi sekarang | Bergantung pada kekuatan password dan rate limit (lihat A1 di file perbaikan) |

### Pertimbangan
- Jumlah admin kecil, jadi beban operasional untuk Opsi A rendah.
- Siapkan kode pemulihan dan prosedur reset 2FA oleh superadmin jika admin kehilangan perangkat.
- Perlu keputusan: apakah pegawai biasa juga diwajibkan? Kemungkinan tidak, karena risikonya lebih rendah dan hambatan adopsinya tinggi.

### Rekomendasi
Opsi A untuk admin dan superadmin, setelah A1 (`trustProxies`) diperbaiki agar rate limit efektif.

---

## 2. Zona waktu dipilih pegawai dan bisa dimanipulasi

**Tingkat:** rendah–sedang (konsekuensi dari permintaan client poin 2)
**File:** `app/Actions/Attendance/RecordAttendance.php`

### Temuan
`RecordAttendance` menghitung `attendance_date` dari zona waktu yang dipilih pegawai (WIB/WITA/WIT), dan tidak ada lagi validasi terhadap lokasi GPS. Akibatnya:
- Di sekitar tengah malam, mengganti WITA ke WIT (atau ke WIB) menggeser tanggal sesi ke hari berikutnya (atau sebelumnya).
- Aturan "satu sesi per tanggal" (`hasClockInOnDate`) bisa dilewati. Contoh: Clock In/Out pukul 23:00 WITA, lalu pukul 23:30 WITA memilih WIT sehingga tanggal menjadi hari berikutnya dan Clock In kedua diterima.
- Durasi kerja tetap benar karena dihitung dalam UTC. Yang terdampak adalah tanggal rekap dan tampilan jam.

### Opsi
| Opsi | Keterangan | Konsekuensi |
|---|---|---|
| A. Pertahankan, terima risikonya | Selaras dengan permintaan client; risiko hanya di sekitar tengah malam | Tanggal rekap bisa tidak akurat pada kasus tepi |
| B. Kunci zona waktu per pegawai | Zona waktu default di profil; pilihan lain hanya untuk penugasan khusus | Mengurangi manipulasi, tetapi perlu fitur perubahan zona oleh admin |
| C. Kunci zona waktu per sesi | Pegawai hanya memilih zona saat Clock In; Clock Out dan lembur wajib mengikuti | Menutup celah ganti-zona di tengah sesi; sudah mirip perilaku default saat ini |
| D. Hitung `attendance_date` dari zona waktu kantor | Zona kantor tetap (mis. WITA) untuk penentuan tanggal; zona pilihan hanya untuk tampilan dan kolom keterangan | Paling konsisten, tetapi bisa berbeda dari yang client bayangkan untuk pegawai di WIB/WIT |

### Pertimbangan
- Client meminta pilihan zona waktu **hanya untuk keterangan pada rekap Excel raw** (poin 2). Opsi D paling selaras dengan maksud itu: zona pilihan menjadi label, bukan penentu tanggal.
- Jika opsi D dipilih, rekap Excel tetap menampilkan keterangan zona (WIB/WITA/WIT) dari kolom `timezone` seperti sekarang.
- Tambahkan test untuk kasus tengah malam (23:30 WITA dengan zona berbeda).

### Rekomendasi
Konfirmasi ke client apakah tanggal absensi harus mengikuti zona pilihan pegawai atau zona kantor. Jika tidak ada alasan kuat, pilih Opsi D (atau minimal Opsi C).

---

## 3. Lembur berstatus Pending ikut dihitung di payroll

**Tingkat:** sedang (keputusan desain Tahap 1)
**File:** `ConfirmOvertimeStart.php`, `DecideOvertimeRequest.php`, builder laporan

### Temuan
Sesuai desain Tahap 1, lembur yang belum diputuskan (Pending) tetap dapat dimulai (foto konfirmasi) dan ikut tercatat di Excel. Persetujuan admin menjadi **retroaktif**: lembur masuk kecuali ditolak.

Risikonya:
- Jika admin (mis. Supervisor yang merupakan satu-satunya admin) sedang cuti atau tidak sempat meninjau, seluruh lembur otomatis masuk payroll.
- Pegawai bisa mengajukan, menjalankan, dan menyelesaikan lembur tanpa pernah dilihat admin.
- Penolakan sesudah lembur berjalan membuat sesi berstatus "Perlu ditinjau", sehingga ada pekerjaan tambahan bagi admin.

Di sisi lain, desain ini dipilih agar lembur yang terlupa disetujui tetap tercatat dan tidak merugikan pegawai.

### Opsi
| Opsi | Keterangan | Konsekuensi |
|---|---|---|
| A. Pertahankan | Pending ikut dihitung; ada penanda jelas di Excel | Pegawai tidak dirugikan; risiko lembur tak terpantau |
| B. Pending tidak dihitung | Hanya Approved yang masuk payroll | Kontrol admin kuat; lembur lupa disetujui hilang dari rekap |
| C. Pending dihitung sementara + batas waktu | Tampilkan di Excel dengan label "Belum disetujui"; ada pengingat dan batas (mis. 3 hari) | Kompromi; butuh pengingat otomatis dan kebijakan batas |
| D. Hybrid | Pending dihitung, tetapi lembur di atas batas (mis. >2 jam) wajib Approved dulu | Mengurangi risiko terbesar; aturan lebih kompleks |

### Pertimbangan
- Apa pun opsinya, kolom status persetujuan perlu terlihat di Excel agar HR/keuangan bisa menyaring.
- Tambahkan ringkasan "Lembur belum diputuskan" di dashboard admin, jika belum ada.
- Jika ada lebih dari satu admin, risiko "tidak ada yang meninjau" berkurang.

### Rekomendasi
Tanyakan ke client siapa yang bertanggung jawab atas persetujuan lembur dan seberapa sering ditinjau. Jika admin hanya satu orang, pertimbangkan Opsi C atau D.

### Keputusan terkonfirmasi (10 Desember 2026)

**Lembur lebih dari 4 jam tetap masuk total perhitungan Excel** (perilaku desain saat ini, sama seperti lembur biasa: Pending maupun Approved dihitung ke total), dan pada tampilan web **tetap berstatus `Perlu ditinjau` (`OvertimeState::NeedsReview`)** sampai admin memutuskan.

Ini berlaku juga untuk kasus ekstrem seperti pegawai lupa Clock Out sehingga durasi sesi tercatat misalnya ~14 jam: angka tersebut tetap ikut terjumlah di ekspor Excel, tetapi sesi tersebut ditandai jelas sebagai perlu ditinjau di web/rekap. Penghapusan atau penyesuaian angka (mis. karena salah input durasi) dilakukan lewat mekanisme koreksi/review admin, bukan dengan mengecualikan sesi dari perhitungan ekspor.

HR/keuangan yang membaca Excel harus tetap melihat penanda status persetujuan sebelum menyetujui payroll; dashboard/rekap web adalah tempat untuk memvalidasi sesi dengan status `Perlu ditinjau`.

---

## 4. Direktur (superadmin) tidak punya jabatan yang sesuai

**Tingkat:** rendah–sedang (data/laporan)
**File:** `app/Enums/EmployeePosition.php`, `AdminEmployeeController` (validasi `position`)

### Temuan
`position` wajib diisi dengan salah satu dari 6 nilai enum (`Supervisor`, `Admin CS`, `Marketing`, `Teknisi Kalibrasi`, `QC`, `PKL/Magang`). Tidak ada padanan untuk Direktur. Akibatnya:
- Saat membuat atau mengedit akun superadmin/Direktur, form memaksa memilih salah satu jabatan yang tidak sesuai (mis. "Supervisor").
- Kolom **Jabatan** pada Ringkasan payroll akan keliru untuk Direktur.
- Daftar jabatan 6 nilai berasal dari client (poin 9), jadi menambah nilai baru perlu persetujuan.

### Opsi
| Opsi | Keterangan | Konsekuensi |
|---|---|---|
| A. Tambah jabatan "Direktur" | Tambah case baru di enum + label | Paling jelas; menyimpang dari daftar 6 jabatan client |
| B. `position` nullable untuk superadmin | Superadmin boleh tanpa jabatan; Excel menampilkan "—" atau peran | Tidak mengubah daftar client; perlu penanganan null di laporan |
| C. Tampilkan peran sebagai jabatan | Untuk superadmin, kolom Jabatan diisi dari `role` ("Direktur") | Tidak mengubah data; logika tampilan sedikit bercabang |
| D. Pertahankan | Direktur memakai salah satu jabatan yang ada | Tidak ada perubahan; data tidak akurat |

### Pertimbangan
- Sebelum memutuskan, cek apakah Direktur memang ikut absen dan masuk payroll. Jika tidak, mungkin tidak perlu `position` sama sekali.
- Jika memilih Opsi A atau B, perbarui validasi di `store`/`update`, enum, view form, export daftar pegawai, dan Ringkasan payroll, serta tambahkan test.

### Rekomendasi
Konfirmasi ke client. Jika Direktur perlu tampil di laporan, Opsi A paling bersih; jika tidak, Opsi B atau C.

---

## 5. Batas ukuran lampiran cuti/izin/sakit (1 MB)

**Tingkat:** rendah (dampak kegunaan nyata)
**File:** `app/Http/Controllers/LeaveRequestController.php`

### Temuan
Lampiran pengajuan dibatasi `max:1024` (1 MB). Sejak lampiran **wajib** (poin 5), pegawai harus mengunggah foto surat dokter atau bukti lain. Foto dari ponsel biasanya 2–5 MB, sehingga sering ditolak. Sebagai pembanding, unggahan KTP/NPWP sudah 5 MB.

### Opsi
| Opsi | Keterangan | Konsekuensi |
|---|---|---|
| A. Naikkan ke 5 MB | Ubah `max:1024` menjadi `max:5120` | Sederhana; konsisten dengan KTP/NPWP; penyimpanan bertambah |
| B. Kompresi di sisi klien | Perkecil gambar di browser sebelum unggah, batas server tetap rendah | UX baik dan hemat storage; perlu JS tambahan |
| C. Kombinasi | Batas server 5 MB + kompresi klien untuk gambar | Paling nyaman; paling banyak kerja |
| D. Pertahankan 1 MB | Kondisi sekarang | Pegawai kerap gagal unggah |

### Pertimbangan
- Perkiraan penyimpanan: 5 MB × jumlah pengajuan/bulan. Untuk perusahaan kecil ini kecil, tetapi tetap rencanakan retensi/backup.
- Jika menaikkan batas, cek juga `upload_max_filesize`, `post_max_size` di PHP, dan `livewire.temporary_file_upload.rules` bila pengajuan melalui Livewire.
- Perbarui teks bantuan di form agar batas yang tertulis sesuai.
- Format yang diterima saat ini `jpg, jpeg, png, pdf`; pertimbangkan `heic` jika banyak pegawai memakai iPhone (perlu konversi).

### Rekomendasi
Opsi A (5 MB) sebagai perbaikan cepat; tambahkan Opsi B bila keluhan unggah masih muncul.

---

## Ringkasan keputusan yang dibutuhkan

| # | Pertanyaan untuk client / tim | Default yang disarankan |
|---|---|---|
| 1 | Apakah admin dan superadmin wajib 2FA? | Ya |
| 2 | Tanggal absensi mengikuti zona pilihan pegawai atau zona kantor? | Zona kantor, pilihan pegawai sebagai label |
| 3 | Siapa yang menyetujui lembur dan apakah Pending boleh langsung masuk payroll? | Pending dihitung dengan label, plus pengingat dan batas |
| 4 | Apakah Direktur perlu jabatan di laporan? | Konfirmasi; jika perlu, tambah "Direktur" |
| 5 | Batas ukuran lampiran | 5 MB |

Setelah keputusan diambil, perbarui dokumen desain di `docs/superpowers/specs/` agar kebijakan tertulis dan test bisa mengikuti.
