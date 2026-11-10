# Admin Employee Management — Design Specification

Tanggal: 2026-11-10
Status: Draft untuk review melalui PR
Base design system: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md`
Related phase: F3 Admin data master
Implementation plan: `docs/superpowers/plans/2026-11-10-admin-employee-management-redesign.md`

## 1. Intent

Menyempurnakan tiga halaman manajemen pegawai Admin — index, create, dan edit — agar lebih ringkas, mudah dipindai, konsisten dengan dialek Admin **Instrumen Presisi**, dan tetap aman untuk alur pengelolaan akun pegawai.

Pekerjaan ini berfokus pada redesign presentasi dan interaksi. Scope extension yang disetujui owner pada 2026-11-10 mengizinkan Superadmin mengubah role akun Employee dan Admin melalui halaman Edit; perubahan divalidasi dan diaudit di server. Tidak ada perubahan skema database atau lifecycle aktivasi/credential.

## 2. Scope

In-scope:
- `resources/views/pages/admin/employees/index.blade.php`
- `resources/views/pages/admin/employees/create.blade.php`
- `resources/views/pages/admin/employees/edit.blade.php`
- Test feature yang secara langsung mengunci perilaku/render halaman tersebut.
- Sorting server-side pada kolom Akun, Nomor, Role, dan Jabatan di tabel desktop index (scope extension yang disetujui owner pada 2026-11-10).
- Dokumentasi QA dan handoff fase.

Out-of-scope:
- Migration, route, policy, dan service. Controller boleh berubah terbatas untuk role update yang disetujui dan sorting index. Action UpdateEmployee boleh menyimpan role serta audit old/new role; tidak ada perubahan lifecycle aktivasi/credential.
- Perubahan search semantics, filter semantics, pagination semantics, employee number generation, activation, dan credential lifecycle. Pengecualian eksplisit: parameter sort/direction empat kolom serta perubahan role Employee/Admin oleh Superadmin pada halaman Edit.
- Redesign halaman admin lain.
- Perubahan global token, tema, atau shared primitive tanpa bukti bahwa owner canonical saat ini tidak memadai.

## 3. Keputusan produk yang sudah disetujui

1. **Nomor telepon hanya ditampilkan pada daftar pegawai.** Nomor telepon tidak ditambahkan ke search field, search query, atau parameter pencarian.
2. **Form edit memakai satu workspace dengan divider.** Jangan memecah bagian edit menjadi beberapa kartu independen. Section boleh dikelompokkan secara visual melalui heading, divider, dan spacing.
3. **Tidak ada perubahan kontrak backend.** Phone sudah tersedia di model, create/update Actions, validasi controller, dan kedua form. Perubahan index cukup presentasional.
4. **Password sementara boleh ditampilkan kepada admin yang berwenang setelah tindakan eksplisit.** Setelah akun dibuat, admin perlu dapat mengambil password sementara dari halaman edit untuk mengirimkannya secara manual bila email aktivasi gagal/tidak diterima. Password tidak otomatis dimasukkan ke HTML awal atau flash session; gunakan endpoint reveal yang sudah ada.
5. **Aksi keamanan tetap memakai endpoint dan method yang sekarang.** Rotate password dan resend activation tidak digabung ke form update dan tidak boleh membuat nested form.
6. **Tidak ada migration.** Field phone sudah ada pada struktur data saat ini.
7. **Form edit mengutamakan informasi yang dapat ditindaklanjuti.** Hilangkan helper text yang hanya menjelaskan perilaku sistem (misalnya employee number otomatis/read-only); perilaku tersebut disampaikan melalui kontrol readonly. Role aplikasi tampil sebagai field select hanya bagi Superadmin yang mengedit akun Employee/Admin lain; untuk Admin, target Superadmin, atau akun sendiri, role tetap readonly. Role Superadmin tidak dapat dibuat/ditetapkan dari UI karena akun Superadmin tunggal dikelola melalui bootstrap/recovery terminal. Submit perubahan harus meminta konfirmasi melalui `x-ui.modal` canonical sebelum request update dikirim.

## 4. Prinsip desain

### 4.1 Dialek Admin

Ikuti dialek **Instrumen Presisi** dari design system SanMal:
- Tipografi UI IBM Plex Sans; identifier dan data numerik IBM Plex Mono melalui token runtime yang tersedia.
- Surface dan border memakai semantic tokens; hairline divider, sudut kecil, density terukur.
- Navy untuk aksi primer; kuning hanya aksen terbatas, bukan warna tombol primer.
- Hindari shadow statis dan dekorasi yang tidak membantu pembacaan atau tindakan.
- Status tetap memiliki label teks; jangan mengandalkan warna saja.
- Bahasa UI Bahasa Indonesia.

**Tema:** Ikuti instruksi repository terbaru di `AGENTS.md`: Light dan Dark sama-sama didukung. Design document redesain 8 November yang menyebut Light-only sudah tidak menjadi aturan runtime untuk task ini. Jangan menambah penghapusan dark mode atau membuat varian tema baru. Gunakan semantic tokens yang sudah berjalan dan verifikasi kedua tema.

### 4.2 Responsiveness dan aksesibilitas

- Pertahankan pola responsive index yang sudah ada: mobile cards dan desktop table.
- Pastikan 360px tidak menimbulkan horizontal page overflow.
- Semua kontrol dapat dioperasikan dengan keyboard, memiliki focus-visible, dan nama aksesibel.
- Icon-only control harus memiliki accessible name dan tooltip jika maknanya tidak universal.
- Target sentuh kontrol mobile minimal 44 × 44 CSS px sesuai instruksi repository.
- Kontras, disabled, invalid, hover, pressed, dan focus state harus jelas di Light dan Dark.
- Tidak menambahkan animasi dekoratif; hormati `prefers-reduced-motion`.

## 5. Spesifikasi per halaman

### 5.1 Index pegawai

Tujuan: admin dapat memindai identitas dan kontak dasar pegawai tanpa mengubah cara pencarian atau navigasi data.

Desktop table:
- Kolom yang dituju: akun/nama, nomor pegawai, nomor telepon, role, posisi, status, aksi.
- Nomor telepon menjadi kolom informatif tersendiri.
- Jika phone null/kosong, tampilkan em dash (`—`) dengan treatment muted yang tetap terbaca.
- Hindari kolom telepon memaksa tabel melebar secara tidak wajar; atur wrapping/truncation secara konsisten dengan pola tabel yang sudah ada.
- Pertahankan aksi baris, pagination, filter, sort, dan semua state yang ada.

Mobile cards:
- Tampilkan nomor telepon sebagai metadata identitas yang mudah ditemukan.
- Phone kosong menampilkan `—` atau pola empty-value yang sudah canonical; jangan menghilangkan label jika itu membuat struktur antar-card tidak konsisten.
- Tidak boleh ada overflow horizontal.

Search:
- Search tetap menggunakan field dan semantics saat ini.
- **Jangan memasukkan phone ke pencarian**, baik UI copy maupun backend query.
- Jangan mengubah filter, sorting, pagination, atau query string.

### 5.2 Create pegawai

Tujuan: alur pembuatan akun dan data pegawai mudah dipahami, tanpa mengubah field atau validasi.

- Pertahankan semua field, name, old input, error binding, route, method, dan validation semantics.
- Pertahankan pemisahan konseptual informasi akun dan data pegawai, tetapi tata dalam satu form yang ringkas dengan section heading dan divider yang jelas.
- Pada desktop, data pegawai boleh memakai dua kolom jika ruang memadai; pada mobile satu kolom.
- Nomor pegawai tetap readonly dan mengikuti generator yang ada.
- Pertahankan interaksi Alpine untuk pilihan role Employee/Admin dan perubahan pilihan posisi yang bergantung pada role. Role Superadmin tidak tersedia pada form create.
- Phone input menggunakan semantic `type="tel"` jika tidak bertentangan dengan komponen canonical; jangan mengubah validasi atau format penyimpanan.
- Pertahankan nullable behavior untuk tanggal bergabung.
- Tampilkan helper/callout hanya jika membantu menjelaskan konsekuensi pilihan akun; hindari copy panjang dan redundan.
- Tombol submit, cancel/back, validation summary, dan error per-field mengikuti pola halaman Admin yang canonical.

### 5.3 Edit pegawai

Tujuan: mengedit data pegawai dalam satu ruang kerja yang terstruktur dan menyediakan tindakan akun secara jelas tanpa membocorkan credential.

Layout:
- Satu workspace utama; bukan tumpukan kartu terpisah.
- Susun section dengan heading, deskripsi singkat bila dibutuhkan, divider tipis, dan spacing konsisten.
- Kelompokkan informasi akun, data pegawai, status/verifikasi/aktivasi, serta keamanan akun sesuai kondisi data.
- Pertahankan footer/action area yang jelas untuk menyimpan perubahan atau kembali.
- Status dan ringkasan akun tidak boleh membuat pengguna mengira informasi read-only dapat diedit.
- Hilangkan deskripsi teknis/redundan; tampilkan status secara ringkas dengan label yang mudah dipindai.
- Role aplikasi ditampilkan sebagai field readonly, bukan metadata teks biasa.
- Submit update membuka modal konfirmasi app-owned sebelum form dikirim; modal memakai canonical `x-ui.modal`.

Form boundaries:
- Form update tetap terpisah dari form POST untuk resend activation dan rotate temporary password.
- Jangan pernah menempatkan form di dalam form lain.
- Pertahankan route, method spoofing, CSRF, field name, validation, dan error handling.

Temporary password:
- Password tetap tidak ada di HTML awal, atribut data, URL, log, atau toast.
- Tombol reveal/copy memanggil endpoint yang sudah ada melalui modul `temporaryPasswordCopy`.
- Pertahankan request POST, same-origin credentials, no-store, CSRF, dan Accept JSON.
- Setelah fetch sukses, nilai boleh ditampilkan dalam field sementara untuk fallback/copy sesuai implementasi yang ada; jangan menyimpannya di localStorage/sessionStorage.
- Jika clipboard API gagal, sediakan fallback manual yang sudah ada dan dapat diakses.
- Jangan mengubah lifecycle atau menambah endpoint baru.

Security actions:
- Rotate password tetap menggunakan endpoint yang ada, dengan konfirmasi yang menjelaskan dampak: password sementara lama tidak berlaku lagi.
- Resend activation tetap menggunakan endpoint yang ada dan mempertahankan perilaku refresh link.
- Jangan menggabungkan security action dengan tombol simpan data pegawai.
- Section security hanya ditampilkan pada kondisi yang sesuai dengan implementasi saat ini (akun aktif dan membutuhkan perubahan password serta credential tersedia).

## 6. Kontrak yang dilindungi

Tidak boleh berubah:
- Route name, HTTP method, request payload, field name, validation rules, dan authorization.
- Search query, filter, sorting, pagination, dan isi dataset.
- Employee number generation dan role-dependent position behavior.
- Account activation, temporary password issuance/reveal/rotation, serta invalidation semantics.
- CSRF, same-origin request, no-store, dan proteksi secret.
- Create/update persistence untuk phone dan field pegawai lain.
- Status/verifikasi dan audit trail.

## 7. Data dan state coverage

Verifikasi minimal:
- Phone terisi dan phone null/kosong.
- Admin/employee role pada create serta perubahan pilihan posisi.
- Old input setelah validation failure.
- Validation errors pada field utama.
- Edit account aktif, belum aktif, sudah terverifikasi, dan memerlukan password change.
- Temporary password belum direveal, reveal sukses, clipboard sukses, clipboard fallback.
- Rotate password dengan konfirmasi dan resend activation.
- Loading/disabled state jika tersedia pada primitive saat ini.
- Light dan Dark.
- Desktop 1280px dan mobile 360px.

## 8. Acceptance criteria

- [ ] Index menampilkan phone pada desktop table dan mobile card.
- [ ] Phone kosong ditampilkan sebagai `—` secara konsisten.
- [ ] Search tidak mencari phone; query dan hasil pencarian tidak berubah.\n- [ ] Empat kolom desktop yang disetujui dapat diurutkan server-side dengan allowlist, aria-sort, filter persistence, dan pagination yang konsisten.
- [ ] Create tetap menyimpan data dengan field/validasi/role behavior yang sama.
- [ ] Create responsive dan mempertahankan old input serta error states.
- [ ] Edit menggunakan satu workspace dengan divider, bukan section cards terpisah.
- [ ] Role aplikasi dapat diubah Superadmin pada akun Employee/Admin lain; Admin tidak dapat mengubah role melalui UI maupun request langsung. Role Superadmin tetap terminal-only.
- [ ] Helper text teknis yang sudah tersampaikan oleh perilaku kontrol dihilangkan.
- [ ] Submit update menampilkan modal konfirmasi sebelum mengirim form.
- [ ] Semua form tetap terpisah dengan benar; tidak ada nested forms.
- [ ] Password sementara tidak hadir pada initial HTML/session flash; hanya diambil setelah tindakan admin yang eksplisit.
- [ ] Field password mendukung show/hide melalui icon eye/eye-off dan memiliki accessible name serta focus state.
- [ ] Admin dapat menyalin password untuk onboarding manual; clipboard fallback tetap tersedia.
- [ ] Reveal/copy/fallback/rotate/resend tetap memakai endpoint dan lifecycle yang sudah ada.
- [ ] Perubahan backend terbatas pada role update Employee/Admin oleh Superadmin yang disetujui; tidak ada migration atau route baru.
- [ ] Tidak ada page overflow pada 360px.
- [ ] Light dan Dark menggunakan semantic tokens dengan kontras dan focus yang layak.
- [ ] Feature tests, targeted static analysis, Pint, dan build yang relevan lulus.
- [ ] QA evidence dan handoff diperbarui.

## 9. Risiko dan mitigasi

| Risiko | Mitigasi |
|---|---|
| Phone secara tidak sengaja masuk search | Test negatif yang memastikan phone tidak memengaruhi hasil search; jangan ubah query builder |
| Credential bocor saat redesign Edit | Plaintext tidak masuk initial HTML/session flash/log/storage; reveal hanya melalui endpoint terotorisasi setelah tindakan admin; assert initial response tidak mengandung secret |
| Form security menjadi nested | Audit DOM/form boundaries; pertahankan masing-masing POST form sebagai sibling |
| Perubahan markup mematahkan selector/Alpine | Pertahankan hooks, IDs, data attributes, dan Alpine contract |
| Dark theme tertinggal | QA visual dan assertion state untuk Light/Dark |
| Mobile table/card overflow | Uji viewport 360px dengan phone panjang dan nama/posisi panjang |

## 10. Keputusan tambahan — sorting index (2026-11-10)\n\nAtas permintaan eksplisit owner setelah implementasi awal, scope diperluas untuk membuat kolom Akun, Nomor, Role, dan Jabatan sortable. Ini adalah pengecualian terkontrol terhadap larangan perubahan sorting pada spec awal. Search, filter semantics, pagination, dan data yang ditampilkan tetap dipertahankan.\n\n## 11. Keputusan yang sengaja tidak dibuka ulang

- Tidak menambahkan phone ke search.
- Tidak mengubah edit menjadi beberapa kartu.
- Tidak mengubah backend hanya untuk memindahkan data phone ke index.
- Tidak mengirim plaintext temporary password melalui redirect/flash atau initial edit markup; password diambil setelah tindakan eksplisit admin dan dapat ditampilkan/disembunyikan pada field.
- Tidak memperluas scope ke halaman data master lain.
