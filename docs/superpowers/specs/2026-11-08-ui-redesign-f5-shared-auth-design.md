# F5 — Shared & Auth: Desain Fase (Pilihan B "Kartu terpusat di atas background brand")

Tanggal: 2026-11-08 · Status: menunggu persetujuan owner · Induk spec: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (§7 dialek Employee, §8 scope halaman shared/auth, §9 F5) · Fase sebelumnya: F4 (commit `5fd7912`).

## Intent

Menyempurnakan halaman shared dan auth (login, ajukan reset password, reset password disetujui, aktivasi akun, ganti password awal, verifikasi email, notifikasi desktop, dan keamanan akun) ke dalam bahasa visual dialek masing-masing. Halaman auth di-restrukturisasi menjadi **kartu terpusat di atas background brand navy** (Pilihan B) untuk menciptakan kesan pertama yang kuat dan membedakan halaman masuk dari halaman dalaman. Notifikasi dan keamanan akun difinish dialek saja (polish), tanpa mengubah layout/struktur form. Kontrak form, validasi, route, dan Livewire tidak berubah. Locale `id` penuh di seluruh shell aplikasi.

## Pendekatan (sudah dipilih owner)

- **B — Kartu terpusat di atas background brand navy (dipilih):** halaman auth (login, ajukan reset, reset disetujui, aktivasi, ganti password awal, verifikasi email) memakai latar belakang brand navy `#0E3B6B` di desktop dengan kartu putih di tengah; kuning `#E7A007` hanya aksen tombol primer dan indikator kecil. Di mobile latar dikurangi jadi surface ringan (`#F2F7FB` employee / `#FAFBFC` admin) agar tidak berat secara visual. Notifikasi dan keamanan akun difinish dialek saja.
- **A — Kartu terpusat, latar ringan (ditolak untuk fase ini):** kurang "berbranding" saat pertama kali membuka aplikasi, terlalu mirip halaman dalaman.
- **C — Split layout (ditolak untuk fase ini):** terlalu kompleks, risiko horizontal scroll pada 360px, perlu penyesuaian signifikan untuk mobile.
- **D — Minimal polish saja (ditolak):** halaman auth tetap terlihat polos, tidak memenuhi keinginan untuk restrukturisasi auth.

## Ruang kerja

14 file view:
- `resources/views/pages/auth/login.blade.php`
- `resources/views/pages/auth/forgot-password.blade.php` (ajukan reset)
- `resources/views/pages/auth/reset-password.blade.php` (reset disetujui)
- `resources/views/pages/auth/activate-account.blade.php` (aktivasi)
- `resources/views/pages/auth/first-password-change.blade.php` (ganti password awal)
- `resources/views/pages/auth/confirm-password.blade.php` (konfirmasi password)
- `resources/views/pages/auth/reset-approved-password.blade.php`
- `resources/views/pages/auth/request-password-reset.blade.php`
- `resources/views/pages/notifications/index.blade.php` (employee, Hangat)
- `resources/views/pages/settings/⚡security.blade.php` (admin/employee, presisi/hangat sesuai dialek halaman)
- `resources/views/layouts/auth.blade.php`
- `resources/views/layouts/auth/simple.blade.php`
- Komponen bersama yang dipakai ulang: `x-ui.input`, `x-ui.button`, `x-ui.checkbox`, `x-ui.badge`, `x-ui.empty-state`, `x-ui.card`, `x-ui.page`, `x-auth-header`, `x-auth-session-status`, `flux:callout`, `flux:icon`.

Tidak ada komponen baru di fase ini.

## Desain (aturan konkret diterapkan per halaman)

### 1. Halaman auth — Pilihan B (kartu terpusat di atas background brand navy)

**Latar halaman (desktop ≥ 768px):**
- Background penuh navy `#0E3B6B` (brand SanMal).
- Kuning `#E7A007` hanya untuk: tombol primer (background kuning, teks putih), indikator aktif kecil, dan aksen tepi halaman (strip bawah logo).
- Tidak ada gradient wash, tidak ada animasi dekoratif.

**Latar halaman (mobile < 768px):**
- Surface ringan (`#FAFBFC` admin, `#F2F7FB` employee) agar tidak berat secara visual dan teks tetap kontras.
- Kartu tetap putih di tengah.

**Kartu auth:**
- Putih (`bg-sanmal-surface-card`), border hairline `#DFE6EC` (admin) / `#E2EBF2` (employee), radius dialek (`rounded-[var(--sanmal-dialect-radius-lg)]` employee, `rounded-[var(--sanmal-dialect-radius)]` admin).
- Logo SanMal di atas kartu, judul besar (`text-2xl font-semibold`), deskripsi ringan di bawahnya.
- Form input `x-ui.input` dengan label terlihat (tidak placeholder-only), error message di bawah field (inline validation), tombol primer navy/putih atau kuning/putih sesuai dialek halaman.
- Tautan "Lupa sandi?" ke `/ajukan-reset-password`, tidak ada tombol "Daftar" (tidak ada halaman registrasi).
- Empty/error state konsisten: `x-ui.empty-state` dengan `dashed` bila bertepi putus-putus, pesan arahkan tindakan (bukan mood).

**Tipografi auth:**
- Judul: IBM Plex Sans (admin) / Plus Jakarta Sans (employee), `text-2xl font-semibold`.
- Label: sentence case, tidak ALL CAPS, tidak em dash spasi.
- Angka: `font-mono` + `tabular-nums` bila relevan (kode, token, waktu).
- `<time datetime>` untuk nilai waktu semantik.

### 2. Notifikasi (employee, dialek "Hangat Operasional")

- Kartu notifikasi radius besar (employee 14–16px), border tipis `#E2EBF2`.
- Avatar lingkaran, badge "Baru" soft-fill pill (employee unchanged).
- Tombol "Tandai semua dibaca" outline, aksi sentuh 48px.
- `<time datetime>` untuk waktu notifikasi, zona WITA.
- Empty state ilustrasi bel, pesan arahkan tindakan.

### 3. Keamanan akun (settings/⚡security)

- Dialek mengikuti halaman (admin presisi, employee hangat), bukan sesi.
- Radius token, font-mono untuk kode/token, badge status sesuai dialek.
- Tombol aksi 44px+ (admin sekunder ≥ 44px).
- Form ganti sandi/foto profil tetap, validasi/field tidak berubah.

## Constraints

- Kontrak terlindungi spec induk §4 tidak berubah: authorization/role, validasi/field, Livewire property/action/event/lifecycle/binding/parameter, query/filter/sort/pagination/export, attendance session & timestamp, kamera/GPS/watermark/upload, Clock In/Out, overtime dua-dimensi status, audit trail.
- Khusus auth: route `login`, `password-reset.request.*`, `password-reset.*`, `account.password.first-change.*`, `aktivasi-akun.{token}`, `verification.*` tidak berubah nama/parameter; form field dan validasi tidak berubah; controller tidak disentuh.
- Khusus notifikasi: route `notifications.index`, `notifications.read`, `notifications.read-all` tidak berubah; aksi baca/baca-semua tidak berubah.
- Khusus security: route `security.edit` tidak berubah; form field/validasi tidak berubah.
- Tidak ada halaman registrasi (tidak menambah route/halaman baru).
- Light-only; tidak ada `dark:` baru (guard `ThemeIsLightOnlyTest` tetap hijau).
- Bahasa UI Indonesia konsisten; teks terkecil ≥ 12px; kontrol ≥ 44px (employee utama 48px); teks ≥ 4.5:1, kontrol ≥ 3:1; fokus-visible dipertahankan.
- Setiap halaman selesai sebagai paket (no half-skinned page).
- `layouts/auth/simple.blade.php` masih dipakai sebagai cangkang auth; hanya isi kartu dan latar yang diubah.

## Non-goals

- Tidak menambah halaman registrasi atau fitur produk baru.
- Tidak mengubah controller/model/migration/test bisnis.
- Tidak mengubah nama route, parameter, atau struktur form/validasi.
- Tidak mengubah IA/struktur halaman notifikasi dan security (hanya polish dialek).

## Yang tersisa untuk builder (call builder)

- Nilai kontras teks putih pada background navy (#0E3B6B) — verifikasi ≥ 4.5:1 (likely perlu teks putih #FFFFFF atau #F3F4F6).
- Angka pasti ukuran kartu auth di mobile (max-w-md → menyesuaikan 360px, tidak ada horizontal scroll).
- Detail pemetaan class V1 ke token dialek per halaman auth (mis. `rounded-xl` → token mana).
- Pembagian commit per halaman vs per grup halaman (disarankan: satu commit per grup halaman, plus test guard).
- Test guard baru `AuthSharedDialectTest` yang memeriksa marker `sanmal-badge-dialect` dan latar brand pada halaman auth utama.

### Keputusan builder (sudah diambil, dicatat di sini)

1. **Dialect per halaman:**
   - Halaman auth pra-login (login, ajukan reset, reset disetujui, aktivasi, ganti password awal, verifikasi email, konfirmasi password): tidak ada session/user, sehingga tidak ada role. Dialek ditetapkan ke **admin "Instrumen Presisi"** (latar brand navy, font IBM Plex Sans, badge outlined) karena ini identitas perusahaan, bukan identitas pengguna tertentu.
   - Halaman security (`/keamanan-akun`): post-auth, dialek mengikuti role pengguna (admin presisi / employee hangat), sesuai spec induk §7.
   - Halaman notifikasi: employee "Hangat Operasional" (halaman berguna employee).
2. **Semua view auth dalam scope adalah live** (terverifikasi via Fortify service provider + kontroler eksplisit): `login` (Fortify loginView), `forgot-password` (Fortify requestPasswordResetLinkView), `reset-password` (Fortify resetPasswordView), `verify-email` (Fortify verifyEmailView), `confirm-password` (Fortify confirmPasswordView), `activate-account` (EmployeeAccountActivationController), `request-password-reset` (EmployeePasswordResetController), `reset-approved-password` (EmployeePasswordResetController), `first-password-change` (FirstPasswordChangeController). Tidak ada view mati yang perlu dihindari.
3. **Prop `dashed` pada `x-ui.empty-state`** sudah ditambahkan di F3, tidak perlu komponen baru.

## QA yang diharapkan di akhir fase

- Suite penuh `php artisan test --compact` hijau.
- `npm run build` sukses.
- `npm run ui:baseline` tanpa overflow horizontal pada 360 untuk halaman auth yang diubah (butuh env `ADMIN_*`/`EMPLOYEE_*`).
- QA doc `docs/ui/redesign/QA-F5-SHARED-AUTH.md` dari template.