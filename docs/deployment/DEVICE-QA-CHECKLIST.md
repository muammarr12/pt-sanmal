# Checklist Device QA — Alur Absensi (Kamera / GPS / Watermark)

**Produk:** SanMal · **Alur:** absensi masuk/pulang, konfirmasi foto, koreksi absensi, riwayat absensi.
**Tujuan:** verifikasi perilaku kamera, GPS, watermark, upload, dan state Livewire pada perangkat nyata. Checklist ini **tidak** digantikan oleh QA browser — kamera dan GPS hanya terverifikasi pada perangkat dengan sensor asli.

**Status:** siap dieksekusi owner. Semua butir wajib berstatus **Lulus** atau **Diterima dengan catatan** sebelum rilis dianggap tuntas untuk sisi perangkat.

---

## 0. Prasyarat

- [ ] Aplikasi ter-deploy di URL HTTPS (produksi atau staging) — kamera dan geolokasi **tidak** tersedia pada `http://` non-lokal.
- [ ] Akun pegawai aktif dengan profil pegawai tertaut dan jenis pekerjaan yang aktif (Onsite / Remote).
- [ ] Satu lokasi kerja dengan koordinat GPS dalam radius yang terkonfigurasi (`Site` / `Kantor`).
- [ ] Two akun uji: pegawai biasa (untuk uji penolakan akses) dan admin (untuk approve koreksi).
- [ ] Perangkat di bawah tersedia dan terisi penuh (kamera + lokasi), mode hemat data nonaktif saat uji.

| Perangkat | Peramban | Catatan |
|---|---|---|
| Android (Chrome, satu versi terbaru) | Chrome | uji izin kamera & lokasi |
| iOS (Safari, iOS 17+) | Safari | uji izin kamera & lokasi + perilaku viewport |
| Desktop (opsional, pembanding) | Chrome | kamera webcam + GPS browser |

---

## 1. Konteks (HTTPS & izin)

- [ ] Halaman `/absensi` terbuka pada URL HTTPS; tidak ada peringatan "kamera tidak aman".
- [ ] Saat tombol "Mulai absensi" ditekan, browser meminta izin **kamera** — izin diberikan dan kamera aktif (preview bergerak).
- [ ] Izin **lokasi** diminta; setelah diberikan, akurasi tampil (mis. "GPS siap · akurasi ±8 m").
- [ ] Menolak izin kamera → muncul pesan Bahasa Indonesia yang jelas dan alur berhenti dengan rapi (tidak ada error mentah / crash).
- [ ] Menolak izin lokasi → alur menampilkan status akurasi tidak tersedia dan tombol simpan tetap terlindungi (tidak dapat menyimpan tanpa lokasi valid).
- [ ] Memilih "Blokir" lalu memuat ulang halaman → aplikasi tetap Asking izin (tidak loop permintaan otomatis).

## 2. GPS

- [ ] Di dalam ruangan akurasi berkurang/berfluktuasi; status "menunggu lokasi lebih presisi" tampil bila akurasi > 100 m.
- [ ] Timeout GPS (5 detik pada `prepareAccess`) ditangani: pesan tampil, tombol dapat dicoba ulang, tidak ada state menggantung.
- [ ] Koordinat yang tercatat di layar sesuai lokasi fisik (selisih beberapa meter), dan ada timestamp akurasi yang masuk ke watermark.
- [ ] Denial atau loss GPS di tengah proses tidak meninggalkan state half-filled (kamera tetap bisa diulang).

## 3. Kamera & bukti foto

- [ ] Preview kamera live tampil; tombol Capture mengambil satu frame (bukan video).
- [ ] `waitForVideoFrame` (timeout 10 detik) tidak menggantung saat kamera gagal memberi frame.
- [ ] Foto yang diambil dapat dipratinjau sebelum konfirmasi, dan dapat diulang.
- [ ] Pada iOS Safari, kamera depan/belakang bisa dipilih bila UI menyediakan pilihan; pada Chrome Android, kamera belakang menjadi default.
- [ ] Ukuran file foto hasil capture diterima server (batas upload) dan error validasi tampil jelas bila file terlalu besar.

## 4. Watermark

- [ ] Watermark muncul **di atas** foto: nama pegawai, waktu (WITA), dan koordinat/akurasi.
- [ ] Watermark terbaca pada foto di layar gelap dan saat di-zoom; tidak terpotong di tepi.
- [ ] Waktu pada watermark cocok dengan waktu server (bukan hanya waktu perangkat): selisih ≤ 2 menit setelah sinkronisasi.
- [ ] Koordinat pada watermark sama dengan koordinat yang tercatat di server setelah simpan.

## 5. Simpan & alur normal

- [ ] "Absen Masuk" mengirim event; Server mencatat satu record `clock_in` dengan waktu efektif yang benar.
- [ ] Setelah simpan, status di layar berubah (kartu waktu, kalender, dan rekap admin ikut ter-update).
- [ ] Menekan "Buka" / "Simpan" dua kali tidak membuat record ganda (idempoten / guard submit).
- [ ] Jaringan lambat (throttle 3G): tombol masuk state loading, eventual error atau sukses terindikasi jelas, dan tidak ada data yang hilang sebagian.
- [ ] Gagal upload foto → pesan jelas, foto dapat diupload ulang tanpa mengulang absensi.
- [ ] Keluar dari aplikasi saat proses (background/refresh) tidak meninggalkan state Livewire rusak saat kembali.

## 6. Koreksi absensi

- [ ] Pegawai membuat koreksi dari `/koreksi-absensi/buat`: memilih event yang layak, meng alasan, dan mengunggah bukti opsional.
- [ ] Validasi: alasan wajib, rentang tanggal/waktu ditolak bila tidak valid.
- [ ] Setelah submit, permintaan muncul di `/admin/koreksi-absensi` dengan badge status dan konteks waktu asli vs yang diminta.
- [ ] Admin menyetujui → waktu efektif berubah, **timestamp asli tetap tersimpan** (terlihat di detail koreksi dan audit log).
- [ ] Admin menolak → status tercatat dan alasannya tampil ke pegawai.
- [ ] Pegawai dapat membatalkan permintaan yang masih berstatus menunggu.

## 7. Riwayat & bukti privat

- [ ] `/riwayat-absensi` menampilkan rekaman dengan filter periode dan tanggal yang benar (WITA).
- [ ] Detail event membuka foto bukti melalui route terotorisasi; pengguna lain **tidak** dapat membuka foto tersebut (uji dengan akun pegawai berbeda pada URL yang sama → 403/404).
- [ ] File bukti tidak dapat diakses langsung lewat path storage (`/storage/...`) — harus lewat route terotorisasi.
- [ ] Unduh/ekspor XLSX pada rentang terfilter memuat kolom yang sama dengan layar.

## 8. Akses lintas peran

- [ ] Pegawai tidak dapat membuka `/admin/*` (403), termasuk URL langsung.
- [ ] Admin dapat membuka halaman pegawai yang relevan tetapi tidak dapat membuat akun baru (khusus Superadmin).
- [ ] Aksi admin (approve koreksi, rotasi password sementara) tercatat pada audit log.

## 9. Aksesibilitas perangkat

- [ ] Semua target sentuh ≥ 44 px pada 360 px dan pada zoom 200 %.
- [ ] Fokus keyboard terlihat; urutan fokus pada form absensi masuk → lokasi → kamera → simpan.
- [ ] Modal koreksi/kamera bisa ditutup dengan Escape dan mengembalikan fokus ke pemicu.
- [ ] Dengan `prefers-reduced-motion` aktif, transisi hilang (sudah diverifikasi di browser; konfirmasi visual di perangkat).

---

## 10. Rekap hasil

| Perangkat | Tanggal | Tester | Hasil (Lulus/Gagal) | Catatan |
|---|---|---|---|---|
| Android Chrome | | | | |
| iOS Safari | | | | |
| Desktop Chrome | | | | |

**Temuan yang masih terbuka:**

| Temuan | Dampak | Tindak lanjut |
|---|---|---|
| | | |

Checklist ini dibuat pada `feature/ui-foundation-standardization` (Fase 4 rilis) dan tidak mengubah perilaku apa pun — hanya memberi langkah verifikasi perangkat nyata yang tidak dapat digantikan oleh QA browser.
