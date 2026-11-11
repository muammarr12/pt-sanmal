# Instruksi untuk AI Coding Agent — SanMal

Dokumen ini adalah instruksi kerja repository yang berlaku saat ini. Jika instruksi historis pada dokumen lain bertentangan dengan file source, workflow CI, atau keputusan terbaru owner, verifikasi faktanya dan ikuti keputusan terbaru yang eksplisit. Jangan membawa asumsi dari fase redesain sebelumnya ke pekerjaan baru.

## 1. Memulai pekerjaan

1. Periksa branch, commit terbaru, dan status perubahan sebelum mengedit.
2. Untuk program UI Redesign, gunakan **satu master plan saja**:
   - `docs/superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md`
   - Design authority: `docs/superpowers/specs/2026-11-11-application-wide-ui-standardization-design.md`
   - Supporting contracts: `DESIGN.md`, `docs/ui/UX-CONTRACT.md`, `docs/ui/COMPONENT-OWNERSHIP.md`, `docs/ui/PAGE-ADOPTION-MATRIX.md`, dan `docs/ui/UI-FOUNDATION-QA.md`.
   Dokumen program lama dan archive yang tidak lagi relevan telah dihapus. Jangan membuat ulang salinan roadmap/spec lama. Jika ada konflik, ikuti AGENTS.md, master plan, design authority, dan kontrak aktif.
3. Baca komponen, stylesheet, layout, route, test, dan dokumentasi teknis yang berkaitan dengan task. Jangan menganggap dokumentasi lama otomatis masih sesuai.
4. Bedakan fakta dari source, keputusan owner, rekomendasi, dan asumsi. Catat setiap penyimpangan dari plan beserta alasannya.
5. Jangan mengedit file di luar scope task kecuali dibutuhkan untuk menjaga kontrak atau memperbaiki ketidaksesuaian dokumentasi yang terbukti.

## 2. Arsitektur dan stack saat ini

Versi yang berlaku ditentukan oleh `composer.json`, `package.json`, dan workflow CI. Saat instruksi ini diperbarui, stack utamanya:

- PHP ^8.3 (CI menggunakan PHP 8.5).
- Laravel ^13.17.
- Livewire ^4.1, termasuk Native Livewire 4 Single-File Components.
- Blade dan Alpine.js.
- Flux UI ^2.13.1.
- Tailwind CSS 4 dan Vite/Vite Plus.
- Pest 5, Laravel Pint, Larastan/PHPStan.
- MariaDB/MySQL; CI juga menjalankan suite SQLite in-memory.

Gunakan Blade + Controller untuk halaman request/response sederhana, Livewire untuk state server yang reaktif, dan Alpine untuk interaksi lokal browser. Native Livewire 4 SFC adalah pola valid; jangan menyebutnya Volt kecuali source memang menggunakan Volt.

Pertahankan Flux untuk perilaku dan rendering komponen yang sudah disediakan. Gunakan `x-ui.*` sebagai API komponen reusable SanMal. Jangan membuat library komponen paralel atau mengganti Flux tanpa keputusan desain dan alasan teknis yang jelas.

## 3. Aturan desain UI yang berlaku

### Tema

- **Light dan Dark sama-sama didukung.** Jangan menghapus dark mode, mengubah aplikasi menjadi Light-only, atau mengembalikan instruksi Light-only dari dokumen redesain lama.
- Gunakan semantic tokens yang sudah ada di `resources/css/app.css` untuk warna surface, text, border, focus, dan status.
- Jangan menambahkan warna hardcoded untuk state interaksi bersama jika semantic token yang sesuai sudah tersedia.
- Pastikan hover, focus-visible, pressed, selected, invalid, dan disabled tetap terbaca di kedua tema.

### Dialek dan layout

- Admin: dialek **Instrumen Presisi**.
- Employee: dialek **Hangat Operasional**.
- Kedua dialek berbagi bahasa interaksi yang sama, tetapi tidak harus memiliki density, radius, atau komposisi layout yang identik.
- Dalam scope PR #41, perbaikan layout halaman memang termasuk pekerjaan: container, sizing, spacing, grid/flex, hierarchy, alignment, dan responsive behavior harus diselesaikan. Di luar scope UI Redesign, pertahankan struktur halaman kecuali perubahan disetujui secara eksplisit.
- Bahasa UI aplikasi konsisten dalam Bahasa Indonesia.

### Komponen dan interaksi

- Gunakan `x-ui.button`, `x-ui.field`, `x-ui.input`, `x-ui.select`, `x-ui.textarea`, `x-ui.checkbox`, `x-ui.modal`, dan primitive `x-ui.*` lain jika sesuai dengan semantik dan kontraknya.
- Komponen reusable harus meneruskan atribut HTML, `wire:*`, `x-*`, `aria-*`, `data-*`, name, id, value, disabled, dan class tanpa kehilangan atau duplikasi.
- Icon-only action wajib memiliki accessible name dan focus-visible yang jelas. Target sentuh kontrol interaktif mobile ditargetkan minimal 44 × 44 CSS px.
- Focus indicator harus menggunakan token focus semantik, bukan dihilangkan.
- Hover tidak boleh menyamar sebagai focus atau selected. State active/selected harus tetap persisten dan lebih jelas daripada hover.
- Disabled control tidak boleh menampilkan affordance hover/pressed yang seolah-olah dapat digunakan.
- Error harus tetap terlihat dan terhubung secara semantik ke field jika komponen mendukungnya.
- Hormati `prefers-reduced-motion: reduce`; hilangkan transform non-esensial dan minimalkan durasi transisi.
- Hindari `transition: all`; transisikan properti yang memang berubah saja.
- Jangan menambahkan selector terhadap detail internal Flux yang tidak terdokumentasi sebelum memeriksa API dan DOM hasil render versi Flux yang terpasang.
- Native date/time picker popup tetap dikendalikan browser; jangan mengklaim bisa menstandardisasi popup lintas platform.

## 4. Kontrak yang dilindungi

Jangan mengubah perilaku bisnis atau kontrak berikut dalam task UI tanpa persetujuan eksplisit:

- Authentication, activation, authorization, role, policy, dan middleware.
- Route, request method, validasi, nama field, payload, dan error handling.
- Livewire public properties, action, event, lifecycle, binding, parameter, dan state transition.
- Query, filter, sorting, pagination, export, serta isi data.
- Attendance session, timestamp asli/efektif, clock-in, clock-out, dan data historis.
- Kamera, GPS, watermark, upload, dan bukti absensi.
- Overtime dua dimensi (approval state dan operational state), leave/request workflow, serta audit trail.

Jangan memindahkan business logic ke komponen presentasi. Menyembunyikan tombol di UI bukan pengganti authorization di server.

## 5. Git dan branch workflow

- `feature/ui-foundation-standardization` adalah workspace branch untuk mengerjakan dan mengonsolidasikan perubahan UI Redesign ke `feature/ui-redesign`; keduanya bukan dua roadmap atau dua target implementasi.
- Lanjutkan seluruh task program pada branch workspace yang sama dan umbrella PR #41 yang menargetkan `feature/ui-redesign`.
- Jangan membuat branch/worktree tambahan, merge, rebase, atau mengubah base PR tanpa persetujuan eksplisit owner. Periksa status divergence sebelum keputusan integrasi.
- Commit harus kecil, fokus, dan mengikuti task plan.
- Jangan merge PR atau mengubah target/base branch tanpa persetujuan eksplisit owner.
- Setelah implementasi dan verifikasi selesai, siapkan PR untuk review owner; PR tetap terbuka dan tidak di-merge.
- `AGENTS.md` tercantum dalam `.gitignore`, tetapi file ini masih tracked pada branch tempat instruksi ini diperbarui. Jika mengubahnya, gunakan update pada file tracked tersebut; jangan menghapus pola ignore tanpa alasan tersendiri.

## 6. Testing dan verification

Ikuti Test-Driven Development untuk perubahan perilaku:

1. Tambahkan satu test terfokus yang menangkap regresi/perilaku yang belum terpenuhi.
2. Jalankan test dan amati kegagalan yang memang diharapkan (RED), bukan error setup atau typo.
3. Implementasikan perubahan minimum.
4. Jalankan test yang sama dan pastikan lulus (GREEN).
5. Refactor hanya setelah GREEN dan ulangi test.
6. Jalankan suite relevan dan periksa output penuh sebelum menyatakan task selesai.

Perintah yang tersedia harus diperiksa pada `composer.json` / `package.json`. Script penting saat ini:

~~~bash
php artisan test
composer lint:check
composer types:check
npm run build
npm run ui:baseline
~~~

Workflow CI `.github/workflows/tests.yml` saat ini dipicu oleh pull request dan push ke `main`. CI memakai PHP 8.5, Node 22, MariaDB 11, menjalankan Pint untuk PHP yang berubah, static analysis, targeted attendance lifecycle tests, full MariaDB suite, dan SQLite suite. Repository-wide PHPStan diberi `continue-on-error: true` karena baseline debt; jangan menyamakan langkah tersebut dengan pemeriksaan targeted PHPStan yang wajib lulus.

Jika tidak tersedia local checkout/runtime, jangan mengklaim telah menjalankan test, Pint, build, atau browser QA. Gunakan hasil CI yang benar-benar tersedia atau nyatakan keterbatasan secara eksplisit. Jangan mengarang hasil test.

Browser visual QA harus mencakup Light/Dark dan viewport relevan bila browser runtime serta kredensial tersedia. Pemeriksaan keyboard dan reduced-motion juga harus dilakukan atau dicatat sebagai belum diverifikasi.

## 7. Keamanan dan kehati-hatian

- Jangan menampilkan, menyalin, atau memasukkan secret, token, password, credential, atau data pribadi ke commit, log, screenshot, maupun laporan.
- Jangan menjalankan migration atau perintah setup yang berpotensi mengubah database berisi data tanpa memastikan target dan efeknya. `composer setup` menjalankan migration dengan `--force`.
- Jangan menghapus file, branch, workflow, atau data yang sudah ada kecuali memang diminta dan dampaknya dipahami.
- Jangan menganggap test baseline yang gagal sebagai regresi baru tanpa membandingkan hasil sebelum/sesudah.

## 8. Pelaporan

Untuk setiap task, catat:
- File yang berubah dan alasan perubahan.
- Test yang ditambahkan serta bukti RED → GREEN.
- Test suite, formatter, static analysis, build, dan browser QA yang benar-benar dijalankan.
- Kontrak yang diperiksa/dipertahankan.
- Temuan baseline, keterbatasan environment, dan pekerjaan yang belum diverifikasi.

Selesai mengubah source bukan berarti task selesai. Task hanya selesai jika completion criteria pada implementation plan terpenuhi dan hasilnya dapat direview owner.

## 9. Source editing and escaping safeguards

These checks are mandatory whenever source files are edited through GitHub API, generated patches, scripts, or other non-local tooling. A successful file update/commit only proves that GitHub accepted text; it does **not** prove that the source parses or behaves correctly.

### PHP namespace and string escaping

- PHP source must contain the intended namespace separators, not transport-layer escaping. A fully qualified class name is written with **one literal leading backslash** and one separator between namespace segments, for example `\\Illuminate\\Support\\Facades\\Route` as displayed in Markdown (the PHP source itself is `\Illuminate\Support\Facades\Route`).
- Prefer a normal `use Illuminate\Support\Facades\Route;` import followed by `Route::has(...)` in tests when practical. This reduces fragile fully qualified names inside generated content.
- Never infer the final PHP source from a JavaScript/JSON string literal or Markdown representation. Inspect the actual saved file content after the write and count namespace separators in the resulting source.
- When generating source through JavaScript strings, distinguish escaping in the generator from characters required in the destination file. Avoid hand-counting nested escapes; use a nowdoc/raw-template strategy or a simple import where possible.

### Mandatory post-edit verification

After every edit to PHP, Blade, Pest tests, or configuration:

1. Re-fetch/read the exact saved file at the target branch and commit, not only the in-memory string sent to the API.
2. Inspect the changed lines for malformed namespace separators, quotes, interpolation, Blade directives, Alpine expressions, and accidental literal escape characters.
3. Run PHP syntax validation (`php -l path/to/file.php`) for every changed PHP/Pest file when a PHP runtime is available; run the focused Pest test after syntax passes.
4. Run Laravel Pint check on changed PHP files.
5. For Blade changes, run the relevant Blade compilation/render test and inspect the rendered browser console when applicable.
6. If no runtime is available, say explicitly that syntax/test verification was not run. Do not mark the task verified or complete; ask the owner to run the exact command and report output.
7. Never claim TDD RED was observed merely because a test was authored. Record RED only after the test was executed and failed for the expected assertion (not a parse error, setup error, or unrelated failure). Then implement and verify GREEN.
8. Before committing, inspect the final diff (or re-fetched file plus base version) and perform a final source-format sanity check. After committing, fetch the committed file again and verify the exact saved content.

### Regression prevention for generated edits

- Add a small automated/static check or focused test when a recurring escaping failure can be detected mechanically.
- Prefer minimal, isolated changes; do not bundle unrelated edits into the same commit.
- Report separate statuses for content committed, syntax verified, focused test verified, and broader suite verified. These are not interchangeable.

## 10. Canonical UI ownership and review guardrails

### Component-first, cross-route completion (mandatory for PR #41)

1. When a reusable component or repeated pattern is selected, inventory every active consumer across Admin, shared authenticated, Employee, and Auth routes in PAGE-ADOPTION-MATRIX.md.
2. Complete the canonical owner and all route consumers in the same component slice. Do not leave the same component visually unfinished on another route because that route belongs to a later workflow task.
3. Component completion includes sizing, spacing, typography, alignment, width/content constraints, grid/flex integration, and responsive behavior at every usage—not only functional behavior or the first page where it was found.
4. After shared component dependencies are globally complete, finish page-specific composition for every route in the current T6/T7/T8 workflow: container, vertical rhythm, hierarchy, grid/flex, action placement, and responsive behavior.
5. A route is not visually refined until both its page composition and all shared component consumers are complete. Source adoption (`adopted`) is not visual completion.
6. A component defect discovered later reopens the component slice and requires checking every consumer. Do not ship route-local patches that reintroduce cross-page drift.
7. An exception requires a concrete domain reason, explicit owner approval, and a verification plan. It cannot be used to defer sizing or responsive work.
8. T9 is the final regression/visual acceptance gate. Known layout defects must be fixed in T6–T8, not deferred to T9.


Before adding, replacing, or materially changing repeated UI:

1. Read docs/ui/COMPONENT-OWNERSHIP.md and docs/ui/UX-CONTRACT.md; inspect the current source and at least one sibling workflow.
2. Prefer an existing x-ui.* owner for generic SanMal behavior. Flux is the underlying primitive library, not a reason to create a parallel wrapper. Use x-admin.*, x-employee.*, x-attendance.*, x-dashboard.*, and Auth components as domain composition/adapters.
3. Do not create screen-local copies of buttons, fields, badges, dialogs, filters, empty states, feedback, tables, loading indicators, or navigation behavior when a canonical owner already covers the capability.
4. Preserve intentional distinctions: Alpine-local x-ui.modal versus Livewire-owned flux:modal; modal x-ui.filter-panel versus inline x-admin.filter-panel; generic x-ui.photo-preview versus its attendance adapter; native/Flux tables versus domain record cards.
5. If no owner fits, first document why existing owners are insufficient, the repeated use cases, the proposed public API, accessibility/state behavior, and focused verification. Add the owner to both the ownership map and UX contract in the same changeset.
6. In review, verify semantic element choice, attribute/binding forwarding, accessible naming, keyboard/touch parity, focus and dismissal, default/hover/focus/active/disabled/busy/error states, Light/Dark, responsive behavior, and reduced motion as applicable.
7. Keep domain enums, authorization, data mutation, validation, route/URL state, timezone, and Livewire business state outside generic presentation primitives. Domain adapters may map meaning; they must not redefine policy.
8. Treat source-level ownership documentation as distinct from runtime verification. A component entry or markup assertion does not prove browser focus behavior, visual contrast, popup placement, or responsive usability.

