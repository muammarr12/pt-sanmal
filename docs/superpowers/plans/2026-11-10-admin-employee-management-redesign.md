# Implementation Plan — Admin Employee Management Redesign

Tanggal: 2026-11-10
Status: Implementation in progress; owner-approved index sorting and Superadmin role-management extensions added 2026-11-10
Design spec: `docs/superpowers/specs/2026-11-10-admin-employee-management-redesign-design.md`
Target implementation branch: dibuat dari branch desain yang telah disetujui; jangan implementasi pada PR dokumentasi ini.

## Ringkasan

Redesign tiga view Admin pegawai: index, create, edit. Perubahan utama adalah menampilkan phone di daftar tanpa mengubah search, merapikan create form, dan menyatukan edit ke satu workspace dengan divider sambil mempertahankan semua perilaku keamanan akun.

## Git dan delivery

- PR dokumen ini hanya memuat spec dan plan.
- Implementasi dilakukan pada branch terpisah setelah spec disetujui.
- Base implementasi mengikuti branch integrasi UI yang ditentukan owner saat review; jangan mengubah base PR ini secara otomatis.
- Jangan merge PR tanpa persetujuan eksplisit.
- Pisahkan commit per halaman/kelompok risiko; jangan mencampur perubahan backend yang tidak diminta.

## Preflight — sebelum kode

1. Baca `AGENTS.md`, spec ini, plan ini, F3 Admin data master spec, design system, dan handoff terbaru.
2. Periksa branch, HEAD, status working tree, dan perubahan yang belum dipush.
3. Audit ulang view, controller, Actions, model, route, JS, dan tests pada base implementasi aktual; jangan mengandalkan audit historis bila source sudah bergerak.
4. Cari canonical owners: `x-ui.*` fields/buttons/badges, typography/theme tokens, modal/confirmation, toast/feedback, and responsive table/card patterns.
5. Periksa apakah project memiliki browser/E2E runner dan credentials; catat jika tidak tersedia.
6. Buat behavior map internal untuk update, reveal password, rotate, dan resend sebelum mengubah markup.
7. Jika source terbaru bertentangan dengan spec atau keputusan keamanan, hentikan bagian terkait dan laporkan conflict; jangan menebak.

## Task 1 — Index: phone as display-only metadata

Files:
- `resources/views/pages/admin/employees/index.blade.php`
- `tests/Feature/AdminEmployeePageTest.php` (atau test owner aktual setelah audit)

Steps:
1. Periksa pola desktop table dan mobile cards saat ini.
2. Tambahkan tampilan phone pada kedua layout dengan semantic typography/token yang sesuai.
3. Null/empty phone menghasilkan `—`; jangan render string kosong atau placeholder yang ambigu.
4. Atur wrapping/truncation agar phone panjang tidak menyebabkan page overflow.
5. Jangan mengubah search input/semantics, filter semantics, atau pagination semantics. Sorting merupakan scope extension eksplisit: tambahkan server-side sort hanya untuk Akun (`users.name`), Nomor (`employees.employee_number`), Role (`users.role`), dan Jabatan (`employees.position`).\n6. Validasi `sort` dan `direction` dengan allowlist; jangan pernah meneruskan input pengguna sebagai identifier kolom SQL. Default tetap Nomor ascending.\n7. Sort link mempertahankan query filter/search, menghapus parameter `page`, dan pagination mempertahankan sort melalui `withQueryString()`.\n8. Beri header sortable elemen anchor native, focus-visible, indikator arah, dan `aria-sort`; Telepon, Status, Aksi tetap non-sortable. Mobile cards mengikuti urutan server tanpa kontrol sorting tambahan.
6. Tambahkan feature tests untuk phone filled dan empty di render index.
7. Tambahkan negative regression test bahwa search by phone tidak mengubah hasil, jika query test dapat dibuat tanpa mengubah production behavior.

Acceptance:
- Phone tampil pada desktop dan mobile.
- Empty phone jelas.
- Phone bukan search key.
- Semua filter/pagination/actions tetap sama.

## Task 2 — Create: compact and coherent form

Files:
- `resources/views/pages/admin/employees/create.blade.php`
- Tests terkait create pada `tests/Feature/EmployeeAccountManagementTest.php` dan/atau `tests/Feature/AdminEmployeePageTest.php`

Steps:
1. Catat seluruh form hooks: action, method, CSRF, names, IDs, Alpine state, error bindings, old input.
2. Reorganisasi visual menjadi section akun dan data pegawai dengan divider, tanpa mengubah field contract.
3. Desktop boleh dua kolom untuk employee data; mobile satu kolom.
4. Pastikan phone memakai `type="tel"` bila sesuai dengan canonical input component.
5. Pertahankan employee number readonly/generator dan role-dependent position behavior.
6. Pertahankan joined_at nullable dan old input.
7. Tambahkan/ubah tests hanya untuk regression yang relevan; tidak mengubah validasi bisnis.
8. Copy tetap ringkas: hapus deskripsi halaman, helper text employee number, dan callout panjang yang mengulang perilaku yang sudah jelas dari alur create → edit.

Acceptance:
- Create valid dan invalid flows tetap sama.
- Role switching tidak rusak.
- Old input dan validation errors tetap terlihat.
- Tidak ada overflow pada 360px.

## Task 3 — Edit: single workspace with dividers

Files:
- `resources/views/pages/admin/employees/edit.blade.php`
- `resources/js/components/temporary-password-copy.js` hanya jika audit membuktikan ada kebutuhan; default tidak diubah.
- Tests terkait edit/reveal/rotate/resend.

Steps:
1. Petakan semua form boundaries dan endpoint yang ada sebelum refactor markup.
2. Susun satu workspace dengan section akun, data pegawai, status/verifikasi/aktivasi, keamanan.
3. Gunakan divider dan spacing; jangan membuat section cards terpisah.
4. Form update, resend activation, dan rotate password harus menjadi form sibling, tidak nested.
5. Pertahankan kondisi render untuk status dan security section.
6. Setelah create berhasil, superadmin diarahkan ke edit page; sediakan field password sementara yang dapat diisi melalui reveal endpoint hanya setelah tindakan eksplisit. Jangan kirim plaintext melalui redirect/flash atau initial HTML.
7. Tambahkan kontrol show/hide pada field dengan icon eye/eye-off, accessible name dinamis, focus-visible, dan target sentuh yang layak. Field dapat ditampilkan agar admin bisa menyalin password dan mengirimkannya secara manual bila email aktivasi gagal/tidak diterima.
8. Sediakan aksi copy terpisah. Pertahankan fetch security contract: POST, same-origin credentials, no-store, CSRF, Accept JSON.
9. Pastikan copy success dan fallback manual dapat digunakan keyboard/screen reader; feedback tidak boleh memuat nilai password.
10. Jangan menyimpan plaintext di localStorage/sessionStorage dan jangan menulisnya ke log.
11. Gunakan confirmation UI canonical untuk rotate; jangan menambah native `confirm()`.
12. Pertahankan pesan status/error yang sudah ada dan jangan menjadikan toast satu-satunya tempat untuk informasi penting.
13. Hilangkan helper text yang hanya menjelaskan perilaku sistem dan sudah dapat dipahami melalui affordance kontrol (contoh: employee number readonly tidak memerlukan paragraf penjelas).
14. Role aplikasi: render `x-ui.select` untuk Superadmin saat mengedit akun Employee/Admin lain; opsi hanya Employee dan Admin. Admin, akun sendiri, dan target role Superadmin tetap readonly. Tidak ada jalur UI untuk membuat/mengangkat akun menjadi Superadmin.
15. Saat Superadmin mengubah role, validasi server memakai enum posisi yang sesuai role baru. UI mengganti posisi ke default valid untuk role baru agar tidak mengirim jabatan lintas-role.
16. `UpdateEmployee` menyimpan role dalam transaksi dan mencatat role lama/baru di audit trail. Request Admin yang menyertakan `role` harus ditolak, bukan diabaikan diam-diam.
17. Intercept submit update untuk membuka canonical `x-ui.modal` konfirmasi; konfirmasi final mengirim form yang sama tanpa nested form atau perubahan route/method/payload.

Acceptance:
- Satu workspace dengan divider.
- Informasi status ringkas dan tanpa helper text teknis redundan.
- Role tampil sebagai select yang bisa diubah Superadmin untuk akun Employee/Admin; tidak dapat diubah Admin atau untuk akun Superadmin/sendiri.
- Submit menampilkan konfirmasi modal sebelum request update.
- Tidak ada nested forms.
- Update data, resend, rotate, reveal/copy/fallback tetap bekerja.
- Password bisa ditampilkan/disembunyikan lewat icon control dan disalin untuk onboarding manual.
- Tidak ada plaintext secret di initial HTML, redirect/flash, log, atau client storage.

## Task 4 — Regression tests and security checks

Target tests (verify actual paths before editing):
- `tests/Feature/AdminEmployeePageTest.php`
- `tests/Feature/EmployeeAccountManagementTest.php`

Required assertions:
- Phone display for populated and empty phone.
- Phone excluded from search.
- Create/update phone persistence remains unchanged; nullable behavior remains unchanged.
- Create validation and old input.
- Role-dependent position behavior.
- Admin authorization on all relevant routes.
- Temporary password is absent from initial HTML and redirect/flash; it is fetched only after explicit admin action.
- Show/hide password control uses accessible eye/eye-off icon state.
- Admin can copy the temporary password for manual onboarding when activation email is not delivered.
- Reveal endpoint requires the correct authorization/CSRF/method and returns no-store response.
- Rotation invalidates old temporary credential according to current lifecycle.
- Resend activation preserves current token/link lifecycle.
- No changes to query, pagination, or filter behavior.

Do not add brittle tests for CSS class strings unless the repository already uses markup-level assertions as a deliberate convention. Prefer observable behavior and semantic structure.

## Task 5 — Visual QA and accessibility

Viewports:
- 360px mobile
- 768px tablet
- 1280px desktop

Themes:
- Light
- Dark

Scenarios:
- Index with populated phone, null phone, long phone, long name/position.
- Create initial, validation error, old input, role switching.
- Edit inactive account, active account, verification states, must-change-password state.
- Reveal password, clipboard success, clipboard unavailable fallback.
- Rotate confirmation, resend activation.
- Keyboard-only navigation, visible focus, reduced motion, 200% zoom spot-check if browser tooling supports it.

Record evidence in:
- `docs/ui/redesign/QA-F3-admin-employee-management.md` (or the active phase QA convention if renamed by the time implementation begins).

If browser runtime/credentials are unavailable, mark visual/browser checks as NOT RUN; do not infer success from source review.

## Task 6 — Static checks, documentation, and PR

Run commands based on repository scripts and actual changed files:
```bash
php artisan test tests/Feature/AdminEmployeePageTest.php
php artisan test tests/Feature/EmployeeAccountManagementTest.php
vendor/bin/phpstan analyse --no-progress app/Http/Controllers/AdminEmployeeController.php app/Actions/Admin/Employees/CreateEmployee.php app/Actions/Admin/Employees/UpdateEmployee.php
vendor/bin/pint --test
npm run build
```

Also run repository-required lint/type checks from `AGENTS.md` / `composer.json` as appropriate. Do not claim a command passed if it was not run.

Before opening implementation PR:
- Inspect full diff and ensure no backend/schema/query/search change slipped in.
- Update QA log and handoff.
- Report tests, static checks, build, browser QA, and any unverified risk.
- Open PR targeting the approved integration branch; leave it open for owner review.

## Owner-approved scope extension — Superadmin role management (2026-11-10)

Superadmin dapat mengubah role akun Employee dan Admin melalui form Edit. Server hanya menerima `employee` atau `admin` dari Superadmin; role tidak dapat diubah oleh Admin. Akun sendiri dan target ber-role Superadmin tidak menampilkan kontrol role editable. Superadmin tidak dapat dibuat atau ditetapkan melalui UI; bootstrap/recovery terminal dan invariant satu Superadmin tetap berlaku. Pergantian role disimpan bersama perubahan profil dan dicatat pada audit old/new values. Position harus valid untuk role tujuan.

## Owner-approved scope extension — index sorting\n\nPermintaan owner 2026-11-10 menyetujui sorting server-side pada Akun, Nomor, Role, dan Jabatan. Pengecualian ini menggantikan larangan sort pada Task 1 di plan awal; tidak membuka perubahan search semantics, filter, pagination, atau business behavior lainnya.\n\n## Definition of Done

- [ ] Index shows phone in desktop and mobile, empty state is explicit.
- [ ] Search semantics are unchanged and phone is excluded.\n- [ ] Akun, Nomor, Role, dan Jabatan sortable dengan allowlist, arah naik/turun, `aria-sort`, filter persistence, dan pagination yang konsisten.
- [ ] Create layout is compact, responsive, dan tidak memuat helper/callout teknis redundan.
- [ ] Superadmin dapat mengubah role Employee ↔ Admin; posisi divalidasi terhadap role baru dan perubahan tercatat di audit log.
- [ ] Admin tidak dapat mengubah role melalui UI maupun request langsung; role Superadmin tetap terminal-only.
- [ ] Edit uses one workspace with dividers.
- [ ] No nested forms and no credential leakage.
- [ ] Security actions preserve existing endpoint and lifecycle contracts.
- [ ] Light/Dark visual behavior is verified.
- [ ] Tests, lint/format, static analysis, and build results are reported accurately.
- [ ] QA log and handoff are updated.
- [ ] Implementation PR is open and ready for owner review.
