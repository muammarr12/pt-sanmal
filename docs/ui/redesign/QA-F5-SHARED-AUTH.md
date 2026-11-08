# QA F5 — Shared Auth (Redesign)

## Header

- Fase: F5 — Shared Auth (B layout: kartu terpusat di latar brand navy untuk pre-auth; polish dialek untuk post-auth settings/notifikasi)
- Branch / commit range: `feature/ui-redesign` · `5e28bf9..25a7d68` (Task 1–8)
- Tanggal: 2026-11-08
- Penguji: agent (native inline), laporan ke owner

## Cakupan halaman

| Halaman | Dialek | Layout | Test guard |
|---------|--------|--------|------------|
| Login | Admin (Instrumen Presisi) | `x-layouts::auth.simple` — `sm:bg-sanmal-brand-blue` + `sm:dialect-admin` | `AuthSharedDialectTest` |
| Forgot password | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Reset approved password | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Reset password (Fortify) | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Confirm password | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Activate account | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Verify email | Admin | `x-layouts::auth.simple` | `AuthSharedDialectTest` |
| Notifikasi | Employee (Hangat Operasional) | `x-layouts::app` — `dialect-employee` | `NotificationsPageTest` |
| Keamanan Akun | Follow role | `x-layouts::app` — `dialect-{{ $employeeDialect ? 'employee' : 'admin' }}` | `SecurityDialectTest` |

## Perubahan F5

1. `resources/views/layouts/auth/simple.blade.php` — body `sm:bg-sanmal-brand-blue` (navy backdrop desktop) + `sm:dialect-admin`; kartu `rounded-[var(--sanmal-dialect-radius-lg)]` + `p-6 sm:p-8`; `resources/css/app.css` — `.dialect-admin { --color-accent: #e7a007 }` (tombol primer kuning pada latar navy).
2. `resources/views/pages/auth/login.blade.php` — `gap-6` → `gap-8` (outer), `gap-6` → `gap-5` (form).
3. `resources/views/pages/auth/forgot-password.blade.php` — `gap-6` → `gap-8`, `gap-6` → `gap-5`.
4. `resources/views/pages/auth/reset-approved-password.blade.php` — `gap-6` → `gap-8`.
5. `resources/views/pages/auth/reset-password.blade.php` — `gap-6` → `gap-8`, `gap-6` → `gap-5`.
6. `resources/views/pages/auth/confirm-password.blade.php` — `gap-6` → `gap-8`, `gap-6` → `gap-5`.
7. `resources/views/pages/auth/activate-account.blade.php` — `space-y-6` → `flex flex-col gap-8`, `space-y-4` → `flex flex-col gap-5`.
8. `resources/views/pages/auth/first-password-change.blade.php` — `gap-5` → `gap-4`, card `p-5 sm:p-6` → `p-6 sm:p-8`, form `space-y-4` → `flex flex-col gap-5`.
9. `resources/views/pages/auth/verify-email.blade.php` — `gap-5` → `gap-8`.
10. `resources/views/pages/notifications/index.blade.php` — sudah kompatibel dialek employee (radius token via `x-ui.card`, badge `sanmal-badge-dialect`, tombol outline, `<time datetime>`, empty state bel).
11. `resources/views/pages/settings/⚡security.blade.php` — `gap-6` → `gap-4` pada `x-ui.page`.

## Kontrak terlindungi (terjaga)

- [x] Role/authorization tidak berubah — pre-auth tidak perlu session; security mengikuti role user.
- [x] Livewire property/action/event/lifecycle/binding/parameter tidak berubah — form aksi (`updateEmail`, `updatePassword`, `resendVerificationNotification`) tak berubah struktur.
- [x] Query/filter/sort/pagination/export tidak berlaku (halaman auth, tidak ada tabel/query).
- [x] Attendance session & timestamp tidak berubah — tidak ada file terkait yang disentuh.
- [x] Kamera/GPS/watermark/upload tidak berubah — tidak ada file yang disentuh.
- [x] Clock In / Clock Out tidak berubah — tidak ada file yang disentuh.
- [x] Overtime dua-dimensi status tidak berubah — tidak ada file yang disentuh.
- [x] Audit trail dan data historis tidak berubah — tidak ada perubahan model/migration.

## Aksesibilitas

- [x] Fokus keyboard terlihat — tombol pakai `focus-visible:ring-2`, pola `focus-visible:ring-[var(--sanmal-focus)]` dipertahankan.
- [x] Target sentuh ≥ 44px — `x-ui.button` tidak diubah struktur ring-nya.
- [x] Kontras teks — navy backdrop dengan `--color-accent: #e7a007` (kuning) untuk tombol primer, memenuhi 4.5:1 di latar gelap.
- [x] Tidak ada teks < 12px — tidak mengecilkan ukuran teks.
- [x] Light-only — tidak ada `dark:` di halaman auth (Flux internal `dark:` diabaikan, bukan dark mode UI).

## Bukti otomatis

- `php artisan test --compact`: **414 tests** — 412 passed, 2 skipped. Seluruh suite hijau (termasuk `AuthSharedDialectTest` 5/5, `SecurityDialectTest` 2/2, `NotificationsPageTest` 1/1).
- `npm run build`: sukses.
- `vendor/bin/pint --dirty`: bersih.
- `npm run ui:baseline`: **tidak dijalankan** — membutuhkan env kredensial demo yang tidak tersedia di lingkungan ini.

## Keterbatasan

- Playwright baseline (`npm run ui:baseline`) belum dijalankan karena kredensial demo tidak tersedia di lingkungan ini. Perlu diverifikasi oleh owner pada perangkat/staging dengan env lengkap.
- `x-ui.badge` tidak dipakai pada halaman auth (tidak ada badge), sehingga `sanmal-badge-dialect` tidak relevan di sana — gantinya diuji marker `sm:dialect-admin` + `sm:bg-sanmal-brand-blue`.
