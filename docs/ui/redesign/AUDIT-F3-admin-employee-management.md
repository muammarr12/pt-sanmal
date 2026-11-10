# Audit F3 — Admin Employee Management

Tanggal audit: 2026-11-11  
Repository: `leonsmith128/pt-sanmal`  
PR: [#39](https://github.com/leonsmith128/pt-sanmal/pull/39)  
Branch: `feature/admin-employee-management-redesign`  
Base: `feature/ui-redesign` @ `34fe5d56974a2865627f455de334708407d52d53`  
Snapshot: `f83d3c9727fa6153e9968902a9ac53f27561e6c1`

## 1. Tujuan dan metode

Audit membandingkan kontrak produk dan UI dengan implementasi aktual untuk halaman Index, Create, dan Edit. Pemeriksaan meliputi:

- `AGENTS.md`
- Design spec dan implementation plan Admin Employee Management
- Kontrak domain `docs/account-management/EMPLOYEE-ADMIN-MANAGEMENT.md`
- UI interaction standardization spec
- Blade views, shared UI components, Controller, Actions, Model, routes, JavaScript, dan feature/unit tests
- Diff PR #39 terhadap `feature/ui-redesign`

Review dipisahkan menjadi dua sumbu: **Standards** (kesesuaian implementasi terhadap standar repo dan kualitas kode) dan **Spec** (kesesuaian perilaku terhadap kontrak/acceptance criteria).

Audit ini bersifat source-level. Tidak ada source code atau business behavior yang diubah selama audit.

## 2. Kesimpulan kontrak

Tidak ditemukan mismatch kritis pada kontrak backend utama. Implementasi saat ini konsisten dengan keputusan owner dan kontrak domain berikut:

- Phone ditampilkan di desktop table dan mobile cards, tetapi tidak ditambahkan ke search.
- Sorting server-side hanya memakai allowlist Akun, Nomor, Role, dan Jabatan; direction dibatasi `asc/desc`.
- Filter/search tetap dipakai pada sort links dan pagination mempertahankan query string.
- Create hanya menyediakan Employee/Admin dan posisi bergantung pada role.
- Superadmin dapat mengubah Employee ↔ Admin untuk akun lain; Admin tidak dapat mengubah role; self-role change dan assignment Superadmin dari UI ditolak.
- Update role divalidasi server-side, posisi divalidasi terhadap role tujuan, dan old/new role dicatat di Audit Log dalam transaksi.
- Edit tetap satu workspace; update, resend activation, dan rotate password berada pada form terpisah.
- Password sementara tidak dirender pada initial HTML; reveal memakai POST, CSRF, same-origin credentials, no-store, dan JSON.
- Tidak ditemukan perubahan route atau migration dalam diff.

Referensi kontrak: design spec bagian 2–6; account-management contract bagian 3, 5, dan 6; implementation plan Task 1–4.

## 3. Findings — Standards

### S-01 — Duplicate IDs pada dua position select
**Severity: Medium · Defect terkonfirmasi**

Files:
- `resources/views/pages/admin/employees/create.blade.php:66,83`
- `resources/views/pages/admin/employees/edit.blade.php:132,153`
- `resources/views/components/ui/select.blade.php:1-30`

Setiap halaman merender dua select bernama `position` untuk state Employee/Admin. Shared component menetapkan `$controlId = $id ?? $name`, sehingga kedua select memperoleh `id="position"` walaupun salah satunya sedang disembunyikan oleh Alpine. Label keduanya juga mengarah ke ID yang sama.

Dampak: dokumen memiliki duplicate IDs dan asosiasi label/kontrol tidak deterministik untuk browser serta assistive technology.

Rekomendasi: berikan ID eksplisit yang berbeda, misalnya `employee-position` dan `admin-position`, pada kedua halaman. Pertahankan `name="position"` agar request contract tidak berubah. Tambahkan regression assertion bahwa setiap ID hanya muncul satu kali dan label mengarah ke kontrol yang benar.

### S-02 — Dua live region mengumumkan keberhasilan copy yang sama
**Severity: Medium · Defect terkonfirmasi**

Files:
- `resources/views/pages/admin/employees/edit.blade.php:245-250,301-307`
- `resources/js/components/temporary-password-copy.js:108-109`

Saat copy berhasil, JavaScript mengatur `copied = true` sekaligus mengisi `message`. View kemudian menampilkan dua elemen berbeda dengan `role="status"` dan `aria-live="polite"`: status "Password berhasil disalin" dan status message "Password berhasil disalin ke clipboard".

Dampak: screen reader berpotensi mengumumkan keberhasilan yang sama dua kali.

Rekomendasi: gunakan satu live region untuk seluruh feedback reveal/copy/fallback, atau pastikan state sukses hanya mengaktifkan satu live region. Jangan memasukkan nilai password ke dalam feedback.

### S-03 — Index eager-load relasi credential dan activation yang tidak digunakan
**Severity: Low · Existing code / data-minimization opportunity; bukan regresi yang diperkenalkan diff**

File: `app/Http/Controllers/AdminEmployeeController.php:44`

Query index eager-load `user.accountCredential` dan `user.accountActivation`. View index dan `x-admin.employee-status-badge` hanya membutuhkan atribut User seperti name, email, role, is_active, dan must_change_password; tidak menggunakan kedua relasi tersebut.

Dampak: setiap halaman index mengambil data relasi tambahan, termasuk encrypted temporary credential, padahal tidak dibutuhkan untuk rendering daftar. Ini menambah data sensitif ke memory/query result dan beban query.

Rekomendasi: evaluasi mengganti eager load index menjadi `with('user')`. Relasi credential/activation tetap di-load pada halaman Edit yang memang membutuhkannya. Pastikan query count dan rendering tetap benar.

### S-04 — Predicate izin pengelolaan role diduplikasi
**Severity: Low · Refactoring judgement call**

File: `app/Http/Controllers/AdminEmployeeController.php:106,127`

Kondisi `canManageRole` identik dihitung di `edit()` dan `update()`. Keduanya saat ini konsisten, tetapi perubahan aturan pada satu jalur berisiko tidak diterapkan pada jalur lain.

Rekomendasi: bila disetujui, ekstrak satu private method yang menerima Employee dan mengembalikan izin pengelolaan role. Tidak perlu membuat Policy/service baru hanya untuk abstraksi ini.

## 4. Findings — Spec

### P-01 — Konfirmasi deaktivasi belum menjelaskan konsekuensi
**Severity: Medium · Acceptance/UX gap**

File: `resources/views/pages/admin/employees/edit.blade.php:350-353`

Modal konfirmasi sudah dipakai sebelum update, tetapi saat role tidak berubah pesan selalu "Perubahan data akun akan disimpan." Ini juga berlaku ketika Superadmin/Admin mengubah status akun dari aktif menjadi nonaktif.

Kontrak domain `docs/account-management/EMPLOYEE-ADMIN-MANAGEMENT.md` bagian 5 menyatakan bahwa akun nonaktif tidak dapat login/menggunakan endpoint dan token aktivasi/reset yang masih berlaku dibatalkan. Implementasi `UpdateEmployee` memang menjalankan invalidasi tersebut di dalam transaksi, tetapi modal tidak menjelaskan konsekuensi itu.

Rekomendasi: saat transisi aktif → nonaktif, tampilkan pesan spesifik bahwa akses akun dinonaktifkan dan tautan aktivasi/reset yang masih berlaku dibatalkan. Jangan mengubah lifecycle backend.

### P-02 — QA report dan deskripsi PR belum sinkron dengan status terbaru
**Severity: Low · Documentation drift**

- `docs/ui/redesign/QA-F3-admin-employee-management.md:9` masih menyebut CI untuk commit role-management "pending".
- Workflow terbaru [#42848901771](https://github.com/leonsmith128/pt-sanmal/actions/runs/42848901771) sudah completed dengan conclusion failure.
- Job tersebut menunjukkan JavaScript tests, Pint changed PHP, dan targeted PHPStan checks sukses; focused attendance review regression dan full MariaDB suite gagal; SQLite suite sukses.
- Deskripsi PR #39 masih menyebut "Dokumentasi saja" dan tidak ada source/test aplikasi yang berubah, padahal PR #40 telah digabung ke branch PR #39.

Rekomendasi: setelah daftar temuan audit disetujui, sinkronkan QA report dan PR description dengan source snapshot dan workflow terbaru. Jangan menyebut CI lulus secara keseluruhan.

### P-03 — Build dan browser QA belum menjadi bukti selesai
**Severity: Merge gate · Belum diverifikasi**

QA report saat ini mencatat hal berikut sebagai NOT RUN:
- `npm run build`
- Browser QA 360px, 768px, 1280px
- Light dan Dark
- Keyboard, focus, dan reduced motion

Ini bukan bukti bahwa implementasi gagal, tetapi acceptance criteria visual/accessibility belum dapat dinyatakan selesai. Source review dan feature tests tidak menggantikan verifikasi browser.

## 5. Test coverage yang sudah tersedia

Feature/unit tests sudah mencakup:
- Phone display dan search exclusion.
- Search/status filter.
- Sorting keempat kolom, arah, fallback scalar invalid, dan filter persistence.
- Create Employee/Admin serta posisi yang sesuai role.
- Superadmin role promotion/demotion dan audit old/new role.
- Admin role-change rejection, self-role guard, dan Superadmin assignment rejection.
- Deactivation invalidation untuk activation/reset tokens.
- Initial HTML secrecy dan on-demand password reveal.
- Clipboard success dan manual fallback.

Belum ditemukan assertion khusus untuk:
- Uniqueness ID dua position controls dan asosiasi label.
- Satu live region saja untuk copy-success announcement.
- Copy konfirmasi yang secara khusus menjelaskan dampak deaktivasi.

## 6. Keputusan yang diminta sebelum refactor

Tidak ada source change yang dilakukan. Daftar perubahan yang menunggu persetujuan:

1. **S-01:** ID unik untuk kedua position select + regression test.
2. **S-02:** Satukan live region feedback + unit/feature assertion yang relevan.
3. **S-03:** Kurangi eager load index menjadi relasi User yang benar-benar dipakai + regression query/render test bila perlu.
4. **S-04:** Ekstrak predicate izin role menjadi satu method, atau pertahankan jika owner memilih menghindari abstraksi kecil.
5. **P-01:** Copy konfirmasi khusus untuk transisi deaktivasi + assertion modal.
6. **P-02:** Sinkronkan QA report dan deskripsi PR setelah status diverifikasi.
7. **P-03:** Jalankan build dan browser QA sebelum merge.

Urutan rekomendasi: S-01 dan S-02 terlebih dahulu karena menyentuh aksesibilitas; S-03 sebagai perbaikan data-minimization; P-01 sebagai perbaikan konfirmasi aksi sensitif; S-04 opsional. P-02 dan P-03 adalah pekerjaan dokumentasi/verifikasi sebelum merge.

## 7. Batas audit

- Tidak ada perubahan production code, schema, route, validation contract, search/filter/pagination semantics, atau account lifecycle.
- Tidak ada test/build/browser QA yang dijalankan secara lokal dalam audit source-level ini.
- Hasil CI di atas berasal dari workflow GitHub yang ditautkan; kegagalan baseline attendance tidak dinyatakan sebagai regresi employee-management tanpa pembandingan yang relevan.
