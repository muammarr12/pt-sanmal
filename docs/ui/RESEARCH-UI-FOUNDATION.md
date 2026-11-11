# Riset dan Audit UI Foundation SanMal

**Tanggal:** 2026-11-11  
**Branch audit:** feature/ui-foundation-standardization  
**PR:** #41 → feature/ui-redesign  
**Status:** Catatan berbasis source repository dan dokumentasi primer yang sudah diverifikasi. Deep Research eksternal belum menghasilkan laporan final pada sesi ini; bagian rekomendasi di bawah tidak diklaim sebagai hasil laporan final tersebut.

## Ringkasan keputusan

1. **Employee tetap mobile-first dan task-oriented.** Prioritaskan tindakan absensi hari ini, status masuk/pulang, lokasi/kamera saat dibutuhkan, riwayat ringkas, lalu permohonan. Jangan memaksa pola dashboard Admin ke Employee.
2. **Admin tetap berorientasi sistem informasi.** Prioritaskan ringkasan operasional, filter yang terlihat dan dapat dipahami, tabel/rekap padat, status yang dapat dipindai, serta aksi yang dekat dengan data. Admin tetap responsive; mobile boleh memakai disclosure atau record card jika seluruh informasi dan aksi tetap tersedia.
3. **Satu bahasa interaksi, dua dialek visual.** Source AGENTS.md dan DESIGN.md menetapkan Admin “Instrumen Presisi” dan Employee “Hangat Operasional”. Komposisi/density/radius boleh berbeda, tetapi fokus, disabled, error, loading, theme, dan aksesibilitas harus konsisten.
4. **Jangan menambah komponen generik baru bila owner sudah ada.** Flux adalah primitive; API aplikasi yang diprioritaskan adalah x-ui.*; keluarga x-admin.*, x-employee.*, x-attendance.*, dan x-dashboard.* menyusun konteks domain.
5. **Tema tetap dimiliki Flux.** Jangan membuat state theme Alpine/localStorage kedua. Gunakan semantic CSS variables untuk warna dan hindari animasi foreground/background/border ketika theme berubah.
6. **UI async harus scoped.** Gunakan wire:loading dengan wire:target untuk aksi yang benar-benar sedang berjalan. Jangan mengganti seluruh halaman menjadi spinner untuk request kecil.
7. **Jangan menyatakan flicker selesai hanya dari source review.** Head order sudah benar, namun gejala refresh/navigasi belum direproduksi di browser pada sesi ini.

## Fakta yang diverifikasi dari repository

| Area | Fakta source |
|---|---|
| Stack | composer.json: PHP ^8.3, Laravel ^13.17, Livewire ^4.1, Flux ^2.13.1. package.json: Tailwind ^4.0.7, Vite Plus 1.5.0, Flatpickr 4.6.13. composer.lock mengunci Flux v2.20.1. |
| Theme owner | resources/views/partials/head.blade.php memanggil @fluxAppearance sebelum @fonts dan @vite. Flux v2.20.1 menyimpan preferensi pada localStorage['flux.appearance'] dan menambah/menghapus class .dark pada document.documentElement. |
| Theme toggle | Layout Admin/Employee dan Auth mengubah $flux.appearance; tidak ditemukan alasan untuk menambahkan theme store kedua. |
| Tokens | resources/css/app.css mendefinisikan semantic tokens untuk surface, text, border, focus, icon, dan status; .dark mengubah nilai variable yang sama. Tailwind dark variant memakai ancestor .dark. |
| Shared fields | [data-flux-control] menetapkan background/border/text dari semantic variables dan hanya mentransisikan box-shadow; tidak ada transisi warna pada aturan shared control tersebut. |
| Shared buttons | x-ui.button membungkus flux:button, meneruskan atribut, dan memakai class sanmal-button-primary/secondary/danger/ghost. CSS custom button hanya mentransisikan box-shadow. Flux v2.20.1 button stub tidak menambahkan transisi warna pada tombol; ketika loading, Flux mentransisikan opacity child untuk indikator loading. |
| Loading | Flux button otomatis mengenali submit dan wire:click untuk loading; ia menambahkan wire:loading.attr dan wire:target bila diperlukan. Wrapper x-ui.button meneruskan atribut pemanggil ke Flux. |
| Ownership | docs/ui/COMPONENT-OWNERSHIP.md dan docs/ui/UX-CONTRACT.md menetapkan owner untuk button, fields, date picker, empty state, feedback, modal, filters, navigation, dan loading. Tidak ada universal table wrapper. |
| Page shell | Authenticated shell memakai Flux sidebar/header, role-aware navigation, dan shared toast. Auth shell memiliki komposisi terpisah yang lebih fokus. |
| Date | x-ui.date-picker + resources/js/components/date-picker.js adalah owner date-only; Employee Week Date Strip tetap terpisah. |

## Rekomendasi layout berdasarkan pekerjaan pengguna

### Employee — mobile-first / Hangat Operasional

Urutan informasi yang disarankan pada halaman absensi:

1. Konteks hari ini: tanggal lokal WITA, nama/lokasi kerja bila relevan.
2. Status kehadiran yang mudah dikenali: belum absen, sudah masuk, sedang bekerja, sudah pulang, atau perlu tindak lanjut.
3. Aksi utama tunggal sesuai state: **Absen Masuk** atau **Absen Pulang**. Jangan tampilkan dua aksi utama yang sama kuat bila salah satunya belum valid.
4. Persyaratan aksi yang relevan: izin kamera/lokasi, preview foto, akurasi GPS, status pengiriman, dan instruksi pemulihan bila gagal.
5. Riwayat hari/minggu dan tautan ke riwayat lengkap.
6. Permohonan/koreksi/lembur sebagai tindakan sekunder.

Aturan:
- Sediakan touch target sekitar 44 × 44 CSS px untuk kontrol utama.
- Hindari tabel lebar pada viewport ponsel; gunakan ringkasan record/card hanya bila setiap nilai penting dan aksinya tetap ada.
- Jangan mengasumsikan jaringan stabil. Saat submit, cegah double submit, pertahankan input/bukti, tampilkan status proses dan pesan kegagalan yang dapat ditindaklanjuti.
- Jangan mengubah alur kamera, GPS, watermark, timestamp, atau aturan attendance sebagai bagian dari styling.

### Admin — Instrumen Presisi / information-dense

Pola halaman:
- Header: judul, konteks periode/entitas, satu primary action.
- Ringkasan: hanya metrik yang membantu keputusan di halaman tersebut, bukan kumpulan kartu dekoratif.
- Filter: tampilkan filter yang paling sering dipakai; filter tambahan dapat progressive disclosure. Pertahankan URL/query state.
- Data: tabel semantik untuk perbandingan kolom dan rekap; internal horizontal scroll harus jelas dan tidak menggeser seluruh halaman.
- Aksi: row action dekat record; destructive action diberi intent danger dan konfirmasi sesuai dampak.
- Mobile: jangan memaksakan desktop table kecil. Gunakan disclosure/record card untuk detail per entitas, tetapi jangan menghilangkan kolom yang diperlukan untuk membandingkan banyak record.

Admin tetap responsive dan mobile-first dalam arti aksesibilitas, konten, dan layout adaptif; yang berbeda adalah prioritas density dan alat kerja, bukan pengabaian mobile.

## Kontrak state komponen

### Button

API aplikasi saat ini tetap ringkas: primary, outline, danger, ghost. Jangan memperluas variant hanya untuk setiap kombinasi warna/ukuran.

| State | Kontrak |
|---|---|
| Default | Intent dan hirarki aksi jelas; primary hanya untuk tindakan utama. |
| Hover | Feedback ringan; tidak boleh menyamar sebagai selected. |
| Focus-visible | Outline token focus terlihat dan tidak terpotong. |
| Active/pressed | Feedback inset; tidak menggeser layout. |
| Disabled | Tidak menerima hover/pressed affordance; alasan disable dijelaskan bila tidak jelas. |
| Busy | Aksi yang sedang berjalan dinonaktifkan; indikator scoped pada action; label tidak berubah ukuran/menyebabkan layout shift. |
| Link | Navigasi menggunakan anchor semantics; mutasi menggunakan button semantics. |

Flux loading bukan pengganti pesan error atau konfirmasi sukses. Sukses ditampilkan melalui feedback setelah server mengonfirmasi tindakan.

### Form controls

Semua field standar memakai owner x-ui.field dan wrapper x-ui.input/select/textarea/checkbox jika tersedia. Kontrak minimal: label, description, value/binding, required, disabled, invalid, error yang terhubung, focus-visible, dan atribut wire:*, x-*, aria-*, data-* tetap diteruskan.

### Page / request states

| State | Pola yang tepat |
|---|---|
| Initial loading data besar | Skeleton hanya bila struktur konten sudah diketahui; pertahankan dimensi agar tidak terjadi layout shift. |
| Action/request singkat | wire:loading wire:target="namaAction" pada tombol/area terkait; jangan skeleton seluruh halaman. |
| Upload/kamera/GPS | Progress atau status langkah yang nyata; jangan menampilkan persentase palsu. |
| Loaded | Konten final dengan status dan waktu yang jelas. |
| Empty | x-ui.empty-state untuk koleksi yang memang belum memiliki data. |
| No results | Bedakan dari empty: data ada, tetapi filter saat ini tidak menemukan hasil; sediakan reset filter. |
| Error | Pesan dekat konteks, jelaskan apa yang gagal dan tindakan berikutnya; jangan hanya toast untuk error penting. |
| Stale/offline | Tandai data terakhir diperbarui; jangan menganggap data lama sebagai kondisi real-time. |
| Success | Konfirmasi setelah server mengonfirmasi; jangan optimistic UI untuk clock-in/out atau tindakan audit penting tanpa kebijakan eksplisit. |

Skeleton bukan dekorasi. Gunakan hanya untuk loading awal yang cukup lama dan bentuk kontennya stabil. Untuk interaksi filter Livewire yang cepat, pertahankan konten lama atau gunakan indikator kecil agar halaman tidak berkedip.

## Tema dan flicker — hasil audit awal

### Sudah benar pada source saat ini
- @fluxAppearance sudah sebelum @vite di partial head.
- Flux v2.20.1 menjalankan applyAppearance(localStorage...) secara synchronous pada inline script dan mengatur class .dark pada elemen html.
- app.css menggunakan @custom-variant dark (&:where(.dark, .dark *)).
- Shared control dan tombol SanMal tidak menganimasikan warna; kontrol/tombol hanya menganimasikan elevation/box-shadow.
- Reduced motion sudah diatur untuk shared controls, button, menu items, links, dan datepicker.

### Kandidat yang masih harus diverifikasi
- [data-flux-menu-item] masih mentransisikan background-color dan color.
- .sanmal-link masih mentransisikan color dan text-decoration-color.
- Flatpickr calendar day/navigation masih mentransisikan warna untuk interaksi; ini seharusnya tidak ikut menganimasikan perubahan theme global.
- Page-local utility transition-colors atau raw inline style di halaman yang belum diaudit dapat mengalahkan kontrak shared component.
- Livewire Navigate menyediakan livewire:navigating dan event.detail.onSwap(); dokumentasi menyebutnya sebagai titik untuk menerapkan style kritis sebelum swap. Namun jangan menambahkan listener theme kedua sebelum membuktikan bahwa navigasi benar-benar mengubah class root atau mengganti shell/body dengan theme yang salah.

**Kesimpulan:** tidak ada dasar source yang cukup untuk menambah delay, memasang observer global, mematikan semua transition, atau membuat theme state kedua. Untuk mengunci penyebab flash refresh/navigation, diperlukan satu rekaman manual dengan browser, route, urutan tindakan, dan waktu kemunculan flash. Ini bukan permintaan Playwright.

## Pola implementasi sederhana yang dianjurkan

### Theme
- Satu owner: Flux Appearance.
- CSS hanya membaca semantic variables; jangan menyimpan preferensi kedua pada Alpine.
- Jangan menambahkan dark:bg-... baru jika token semantic bg-sanmal-... sudah tersedia.
- Hindari transition-all dan transition-colors pada elemen yang ikut berubah saat theme switch.

### Livewire loading
Gunakan target yang spesifik:

~~~blade
<x-ui.button type="submit" wire:target="save">
    Simpan
    <span wire:loading wire:target="save">Menyimpan…</span>
</x-ui.button>
~~~

Catatan: gunakan kontrak loading Flux yang sudah ada pada tombol; contoh ini hanya menunjukkan scoping target. Jangan menumpuk indikator custom jika Flux sudah menampilkan indikator otomatis pada button yang sama.

### Alpine dan Livewire
- Alpine: state lokal presentasi (popover terbuka, disclosure, preview UI).
- Livewire: state server/domain (filter query, validasi, mutation, authorization).
- Hindari menyimpan nilai yang sama pada Alpine dan Livewire kecuali memakai sinkronisasi yang memang dibutuhkan dan sudah menjadi pola owner.
- Untuk interaksi yang mengubah data absensi, server tetap otoritatif; UI disabled/loading hanya perlindungan pengalaman pengguna, bukan authorization.

### Laravel / Blade
- Gunakan Blade component untuk markup reusable dan atribut merge/forwarding.
- Gunakan Livewire untuk interaksi yang memerlukan state server; halaman request-response sederhana tetap boleh memakai Controller + Blade.
- Jangan memindahkan aturan domain ke Blade atau generic UI component.
- Validasi dan otorisasi tetap pada server; error field tampil dekat kontrol dan tidak hanya dalam toast.

## Prioritas pekerjaan berikutnya

1. **T3 Theme diagnosis:** manual reproduction terbatas pada satu halaman Employee, satu Admin, dan Auth. Catat browser, route, refresh vs wire:navigate, dan apakah flash mengenai body, field, button, atau overlay. Jangan menulis fix sebelum data ini ada.
2. **T4 Token drift:** audit residual hardcoded colors dan utility transition per shared owner; klasifikasikan semantic role sebelum mengubah.
3. **T5 Shared component hardening:** pastikan x-ui.button meneruskan atribut dan loading target; field wrappers menjaga label/error/bindings. Tambah test hanya untuk kontrak yang memang rusak/berubah, bukan test UI massal.
4. **T6–T8 Adoption:** migrasi per workflow setelah foundation diterima; jangan big-bang redesign.
5. **T9 QA:** build + test yang sudah ada + manual smoke checklist Light/Dark, keyboard, reduced motion, viewport 360/768/1280. Playwright tidak menjadi prasyarat sesuai keputusan owner.

## Checklist manual minimum (tanpa Playwright)

- [ ] Dark aktif → hard refresh → sebelum interaksi pertama tidak terlihat permukaan Light.
- [ ] Dark aktif → pindah halaman melalui wire:navigate → shell, form, dan button tetap Dark.
- [ ] Ulangi toggle Light ↔ Dark pada halaman Admin, Employee, dan Auth; warna berpindah tanpa warna intermediate.
- [ ] Coba form invalid, disabled, dan submit-busy di kedua tema.
- [ ] Keyboard Tab/Shift+Tab: focus-visible jelas; Enter/Space mengaktifkan kontrol yang benar.
- [ ] Reduced motion aktif: tidak ada animasi non-esensial.
- [ ] Mobile 360px: aksi Employee mudah dijangkau; tabel Admin tidak memotong data/aksi penting.

## Sumber primer

- Laravel 13 documentation — Blade components: https://laravel.com/docs/13.x/blade#components
- Laravel 13 documentation — validation: https://laravel.com/docs/13.x/validation
- Livewire 4.4.8 — Loading states and wire:target: https://livewire.laravel.com/docs/4.x/wire-loading
- Livewire 4.4.8 — Navigate lifecycle and onSwap: https://livewire.laravel.com/docs/4.x/navigate
- Flux v2.20.1 — Appearance implementation: https://github.com/livewire/flux/blob/v2.20.1/src/AssetManager.php
- Flux v2.20.1 — Button implementation/loading: https://github.com/livewire/flux/blob/v2.20.1/stubs/resources/views/flux/button/index.blade.php
- Tailwind CSS — Dark mode variants: https://tailwindcss.com/docs/dark-mode
- Tailwind CSS — Transition property: https://tailwindcss.com/docs/transition-property
- Tailwind CSS — Motion/reduced motion: https://tailwindcss.com/docs/hover-focus-and-other-states#prefers-reduced-motion

## Batas verifikasi

Catatan ini adalah audit source dan dokumentasi. Tidak ada PHP/Pest, Pint, Vite build, atau browser runtime yang dijalankan dari koneksi GitHub pada sesi ini. Jangan menandai flicker, visual contrast, keyboard behavior, atau mobile layout sebagai lulus sampai diperiksa di browser.