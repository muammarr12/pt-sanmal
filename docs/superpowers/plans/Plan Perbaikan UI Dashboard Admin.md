# Plan Perbaikan UI Dashboard Admin

Dec 2, 2026 · @Leon

Dua perbaikan di dua berkas Blade: rapatkan isi metric card di `operational-hero` dan pindahkan heading "Antrean tindakan" ke dalam card-nya di `action-queue`. Dibaca dari branch `feature/dashboard-design-production-readiness`.

## Penyebab

Kedua masalah ada di dua komponen yang dipanggil dari `resources/views/pages/dashboard.blade.php` (cabang `@if ($isManager)`), bukan di halaman itu sendiri.

**1. Jarak metric card terlalu jauh** (`resources/views/components/admin/operational-hero.blade.php`).

- Grid induk memakai `xl:items-stretch`, dan hero memakai `xl:h-full` serta `flex h-full flex-col`, sehingga hero ditarik setinggi kolom Antrean tindakan yang lebih tinggi.
- Elemen `<dl class="grid flex-1 ...">` menyerap tinggi tambahan itu (sekitar 100px di layar 1920px), jadi setiap sel menjadi ±200px.
- Setiap sel memakai `flex flex-col justify-between`, sehingga label menempel di atas sel dan angka menempel di bawah. Itulah jarak lebar yang terlihat di tangkapan layar.

**2. Heading "Antrean tindakan" di luar card** (`resources/views/components/admin/action-queue.blade.php`).

- `<section>` berisi dua anak yang sejajar: baris heading (`px-0.5`, tanpa border) lalu `<div>` card ber-border. Heading sengaja berada di atas card.
- Dua card di bawahnya ("Aktivitas absensi terbaru" dan "Perlu perhatian hari ini") menaruh heading di dalam card dengan `border-b px-5 py-4`. Antrean tindakan satu-satunya yang berbeda.

**Batasan yang ditemukan di tes.** `tests/Feature/DashboardTest.php` menegaskan keberadaan `xl:items-stretch`, `xl:h-full` dan `flex h-full flex-col`. Karena itu perbaikan memilih mempertahankan tinggi card yang sama dan hanya mengubah cara isi sel ditata, bukan menghapus stretch. `DESIGN.md` juga mensyaratkan token card (`rounded-xl`, border tipis, tanpa bayangan permanen) dan angka tabular (`sanmal-numeric`); keduanya sudah dipakai dan tidak diubah.

## Tugas 1: rapatkan isi metric card

Berkas: `resources/views/components/admin/operational-hero.blade.php`, blok `<dl>` "Operational Status Breakdown" (empat sel: Belum lengkap, Perlu ditinjau, Belum ada catatan, Izin / Cuti / Sakit).

Satu penggantian teks, empat kemunculan (pakai replace-all, lalu pastikan jumlahnya tepat 4):

```
CARI   : flex flex-col justify-between gap-2 bg-sanmal-surface-card
GANTI  : flex flex-col justify-center gap-1.5 bg-sanmal-surface-card
```

Hasil yang diharapkan: label, angka, dan keterangan di tiap sel menjadi satu kelompok rapat (jarak label ke angka sekitar 6px) dan kelompok itu berada di tengah vertikal sel. Di layar di bawah `xl` sel tidak lagi ditarik, sehingga tampilannya praktis tidak berubah.

Jangan diubah:

- `flex-1` pada `<dl>`, `xl:h-full` pada `<section>`, dan `flex h-full flex-col` pada pembungkus card. Tes `DashboardTest` mengecek ketiganya.
- Ukuran angka (`text-2xl`), warna semantik, dan atribut `x-text`.
- Footer "Pantauan status harian" di bawah `<dl>`.

Catatan: nilai `gap-1.5` adalah usulan yang belum dilihat di browser. Jika setelah dicek terasa terlalu rapat, naikkan ke `gap-2`; jangan kembali ke `justify-between`.

## Tugas 2: masukkan heading "Antrean tindakan" ke dalam card

Berkas: `resources/views/components/admin/action-queue.blade.php`. Lima langkah, berurutan:

1. Ubah kelas `<section>` dari `flex flex-col gap-3 xl:h-full` menjadi `xl:h-full`. Section tidak lagi menumpuk heading dan card, jadi `flex-col` dan `gap-3` tidak diperlukan.
2. Potong seluruh blok header lama, yaitu `<div class="flex items-center justify-between gap-3 px-0.5">` sampai penutupnya. Isinya (h2, subjudul, badge `x-bind`/`x-text`) dipindahkan, bukan ditulis ulang.
3. Ubah kelas pembungkus card dari `flex flex-1 flex-col overflow-hidden rounded-xl border ...` menjadi `flex h-full flex-col overflow-hidden rounded-xl border ...` (sisa kelas tetap). Pola ini sama dengan pembungkus di `operational-hero`.
4. Tempel blok header sebagai anak pertama pembungkus card, sebelum `<nav>`, dengan bentuk akhir berikut. Kelas pembungkus meniru header card lain di `dashboard.blade.php`:

```blade
<div class="flex items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark">
    <div class="min-w-0">
        <h2 id="admin-queue-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
        <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
    </div>
    {{-- <span> badge lama dipindahkan utuh; hanya tambahkan `shrink-0` pada kelasnya --}}
</div>
```

5. Samakan padding horizontal isi card dengan header baru: pada lima tautan baris ganti `group flex items-center gap-3 px-4 py-3.5` menjadi `group flex items-center gap-3 px-5 py-3.5`, dan pada footer ganti `px-4 py-2.5` menjadi `px-5 py-3` (sama dengan footer di `operational-hero`).

Jangan diubah: `id="admin-queue-heading"` dan `aria-labelledby` pada section, `aria-label` pada `<nav>`, semua ekspresi Alpine (`totalPending()`, `pendingLeave`, dan seterusnya), teks terjemahan `__()`, serta rute `route(...)`.

## Verifikasi

Tes yang sudah ada dan harus tetap lolos tanpa diedit: `tests/Feature/DashboardTest.php` (mengecek `xl:items-stretch`, `xl:h-full`, `flex h-full flex-col`, teks "Antrean tindakan") dan `tests/Feature/AdminDashboardUiTest.php`.

Tambahkan dua tes baru di akhir `tests/Feature/AdminDashboardUiTest.php` (berkas ini sudah mengimpor `UserRole` dan `User`). Tulis dan jalankan sebelum mengubah Blade, supaya terlihat gagal dulu:

```php
test('admin action queue heading is rendered inside its card container', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $card = $xpath->query('//section[@aria-labelledby="admin-queue-heading"]/div')->item(0);

    expect($card)->toBeInstanceOf(DOMElement::class)
        ->and($xpath->query('.//*[@id="admin-queue-heading"]', $card)->length)->toBe(1)
        ->and($card->getAttribute('class'))->toContain('rounded-xl')->toContain('border');
});

test('admin attendance metric cells keep label and value together', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $cells = $xpath->query('//*[@data-test="admin-operational-hero"]//dl/div');

    expect($cells->length)->toBe(4);

    foreach ($cells as $cell) {
        expect($cell->getAttribute('class'))
            ->toContain('justify-center')
            ->not->toContain('justify-between');
    }
});
```

Perintah, berurutan:

1. `php artisan test --compact tests/Feature/AdminDashboardUiTest.php` sebelum perubahan Blade: dua tes baru gagal, tes lama lolos.
2. Terapkan Tugas 1 dan Tugas 2.
3. `php artisan test --compact tests/Feature/AdminDashboardUiTest.php tests/Feature/DashboardTest.php`: semua lolos.
4. `vendor/bin/pint --dirty --format agent` karena berkas PHP tes berubah.
5. Jika tampilan di browser tidak berubah, jalankan `npm run build`.

Cek visual manual di `localhost:8000/dashboard` sebagai admin. Saya belum menjalankan aplikasi, jadi bagian ini yang perlu dilihat langsung:

- Layar 1920px: label dan angka di tiap metric card berdekatan; kelompoknya di tengah sel.
- Heading "Antrean tindakan" dan badge "7 item aktif" berada di dalam card, dengan garis pemisah di bawahnya.
- Card Kehadiran dan card Antrean masih sama tinggi.
- Lebar 1024px dan 640px: tidak ada teks terpotong atau scroll horizontal; di bawah 640px sel tetap dua kolom.
- Tema gelap: border dan pemisah header terlihat.

## Prompt untuk model yang lebih murah

Salin seluruh blok di bawah ke model pelaksana. Blok ini berdiri sendiri: model tidak perlu membaca dokumen ini.

```text
PERAN
Kamu engineer Laravel/Blade. Kerjakan dua perubahan UI kecil persis seperti instruksi di bawah. Jangan refaktor, merapikan, atau mengubah apa pun di luar daftar.

REPO
https://github.com/muammarr12/pt-sanmal, branch feature/dashboard-design-production-readiness. Kerjakan di branch ini; jangan membuat branch baru.

ATURAN PROYEK (dari AGENTS.md)
- Ikuti konvensi berkas yang sudah ada. Jangan menambah dependensi, folder dasar, atau berkas dokumentasi.
- Jangan menghapus atau mengubah tes yang sudah ada. Jangan membuat skrip verifikasi atau memakai tinker.
- Setelah mengubah berkas PHP, jalankan: vendor/bin/pint --dirty --format agent
- Jalankan tes seperlunya: php artisan test --compact <berkas>

MASALAH
1. Di kartu "Kehadiran hari ini" pada dashboard admin, empat metric card (Belum lengkap, Perlu ditinjau, Belum ada catatan, Izin / Cuti / Sakit) punya jarak terlalu jauh antara label dan angka. Penyebab: sel memakai justify-between, sementara kartu ditarik setinggi kolom sebelahnya (xl:items-stretch).
2. Heading "Antrean tindakan" berada di luar card. Seharusnya berada di dalam card seperti card "Aktivitas absensi terbaru".

LANGKAH (berurutan, jangan melompat)

A. TES DULU. Tambahkan dua tes ini di akhir tests/Feature/AdminDashboardUiTest.php (UserRole dan User sudah diimpor di berkas itu):

  test('admin action queue heading is rendered inside its card container', function () {
      $admin = User::factory()->create();
      $admin->forceFill(['role' => UserRole::Admin])->save();

      $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

      $document = new DOMDocument;
      @$document->loadHTML($response->getContent());
      $xpath = new DOMXPath($document);

      $card = $xpath->query('//section[@aria-labelledby="admin-queue-heading"]/div')->item(0);

      expect($card)->toBeInstanceOf(DOMElement::class)
          ->and($xpath->query('.//*[@id="admin-queue-heading"]', $card)->length)->toBe(1)
          ->and($card->getAttribute('class'))->toContain('rounded-xl')->toContain('border');
  });

  test('admin attendance metric cells keep label and value together', function () {
      $admin = User::factory()->create();
      $admin->forceFill(['role' => UserRole::Admin])->save();

      $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

      $document = new DOMDocument;
      @$document->loadHTML($response->getContent());
      $xpath = new DOMXPath($document);

      $cells = $xpath->query('//*[@data-test="admin-operational-hero"]//dl/div');

      expect($cells->length)->toBe(4);

      foreach ($cells as $cell) {
          expect($cell->getAttribute('class'))
              ->toContain('justify-center')
              ->not->toContain('justify-between');
      }
  });

Jalankan: php artisan test --compact tests/Feature/AdminDashboardUiTest.php
Harapan: dua tes baru GAGAL, tes lama lolos. Jika hasilnya berbeda, berhenti dan laporkan.

B. TUGAS 1 - berkas resources/views/components/admin/operational-hero.blade.php
Cari teks persis (harus ada TEPAT 4 kemunculan, semuanya di dalam elemen <dl>):
  flex flex-col justify-between gap-2 bg-sanmal-surface-card
Ganti semuanya dengan:
  flex flex-col justify-center gap-1.5 bg-sanmal-surface-card
Jangan mengubah hal lain di berkas ini (jangan sentuh flex-1 pada <dl>, xl:h-full, flex h-full flex-col, ukuran angka, atau atribut x-text).

C. TUGAS 2 - berkas resources/views/components/admin/action-queue.blade.php
1. Pada elemen <section aria-labelledby="admin-queue-heading" ...> ubah class "flex flex-col gap-3 xl:h-full" menjadi "xl:h-full".
2. Potong seluruh blok header lama: <div class="flex items-center justify-between gap-3 px-0.5"> ... </div> (berisi h2, <p> subjudul, dan <span> badge dengan x-bind dan x-text). Jangan tulis ulang isinya; pindahkan.
3. Pada div pembungkus card (class diawali "flex flex-1 flex-col overflow-hidden rounded-xl border") ganti "flex flex-1 flex-col" menjadi "flex h-full flex-col". Sisa class tetap.
4. Tempel blok header sebagai anak PERTAMA div pembungkus card, sebelum <nav>, dengan bentuk akhir:

  <div class="flex items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark">
      <div class="min-w-0">
          <h2 id="admin-queue-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
          <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
      </div>
      (span badge lama, dipindahkan utuh; hanya tambahkan class shrink-0)
  </div>

5. Ganti padding horizontal isi card:
   - Pada 5 tautan <a> baris: "group flex items-center gap-3 px-4 py-3.5" menjadi "group flex items-center gap-3 px-5 py-3.5" (5 kemunculan).
   - Pada footer di bawah <nav>: "px-4 py-2.5" menjadi "px-5 py-3" (1 kemunculan).
Jangan mengubah: id="admin-queue-heading", aria-labelledby, aria-label pada <nav>, ekspresi Alpine (totalPending(), pendingLeave, dst.), teks __(), dan route().

D. VERIFIKASI
1. php artisan test --compact tests/Feature/AdminDashboardUiTest.php tests/Feature/DashboardTest.php -> semua lolos, termasuk dua tes baru.
2. vendor/bin/pint --dirty --format agent
3. Jika ada tes lama yang gagal, JANGAN mengedit tes itu. Periksa apakah perubahanmu melenceng dari langkah B/C, perbaiki perubahanmu, ulangi.

E. COMMIT
Satu commit setelah semua tes lolos. Pesan: "fix(dashboard): rapatkan metric card dan masukkan heading antrean ke dalam card". Jangan push.

BERHENTI DAN LAPORKAN (jangan menebak) jika:
- teks "Cari" tidak ditemukan persis atau jumlah kemunculannya tidak sesuai;
- struktur berkas berbeda dari yang dijelaskan;
- kamu merasa perlu mengubah berkas lain selain tiga berkas: operational-hero.blade.php, action-queue.blade.php, AdminDashboardUiTest.php.

LAPORAN AKHIR (singkat)
- Keluaran git diff --stat.
- Ringkasan hasil php artisan test (jumlah lolos/gagal).
- Yang TIDAK bisa kamu verifikasi: tampilan visual di browser. Tulis itu apa adanya; jangan mengklaim tampilan sudah benar.
```

Setelah model pelaksana selesai, lakukan cek visual pada daftar di bagian Verifikasi, lalu minta saya meninjau `git diff` jika ada yang terasa meleset.

## Revisi 2: hapus baris duplikat di Antrean tindakan

Tugas 1 dan Tugas 2 sudah ada di branch. Ruang kosong di metric card masih ada karena card Kehadiran ditarik setinggi card Antrean tindakan. Baris kelima antrean, "Catatan perlu ditinjau", menampilkan angka yang sama dengan sel "Perlu ditinjau" di card Kehadiran. Menghapusnya memperpendek antrean sekitar 65px, sehingga ruang kosong di sel berkurang dari sekitar 130px menjadi sekitar 65px (sekitar 32px di atas dan di bawah isi). Ruang itu belum hilang sepenuhnya.

Dampak yang perlu diketahui sebelum diterapkan:

- Badge "item aktif" tidak lagi menghitung catatan perlu ditinjau, jadi angkanya bisa lebih kecil dari sebelumnya saat ada catatan seperti itu.
- Tautan cepat dari antrean ke rekap harian untuk catatan itu hilang. Tautan "Rekap harian" di footer card Kehadiran dan card "Perlu perhatian hari ini" tetap ada.
- `needsReviewToday` tetap dipakai oleh card Kehadiran dan listener Echo, jadi tidak boleh dihapus dari `x-data`.

Perubahan per berkas:

| Berkas | Perubahan |
| --- | --- |
| `components/admin/action-queue.blade.php` | Hapus prop `todayDate` dan `needsReviewToday`, hapus baris kelima di `<nav>`, dan keluarkan `needsReviewToday` dari jumlah badge (2 tempat) |
| `pages/dashboard.blade.php` | Keluarkan `needsReviewToday` dari `totalPending()` dan hapus atribut `:today-date` serta `:needs-review-today` pada pemanggilan `<x-admin.action-queue>` |
| `tests/Feature/AdminDashboardUiTest.php` | Tambah satu tes: antrean berisi tepat 4 tautan dan tidak memuat "Catatan perlu ditinjau" |

Prompt untuk model pelaksana (berdiri sendiri):

```text
PERAN
Kamu engineer Laravel/Blade. Kerjakan satu perubahan UI kecil persis seperti instruksi di bawah. Jangan refaktor, merapikan, atau mengubah apa pun di luar daftar.

REPO
https://github.com/muammarr12/pt-sanmal, branch feature/dashboard-design-production-readiness. Kerjakan di branch ini; jangan membuat branch baru.

KONDISI AWAL (periksa dulu)
Perubahan sebelumnya sudah ada di branch:
- resources/views/components/admin/action-queue.blade.php: heading "Antrean tindakan" sudah berada di dalam card (ada div dengan class border-b px-5 py-4 sebagai anak pertama pembungkus card).
- resources/views/components/admin/operational-hero.blade.php: sel metric memakai "justify-center gap-1.5".
Jika salah satunya tidak seperti itu, BERHENTI dan laporkan.

ATURAN PROYEK (dari AGENTS.md)
- Ikuti konvensi berkas yang sudah ada. Jangan menambah dependensi, folder dasar, atau berkas dokumentasi.
- Jangan menghapus atau mengubah tes yang sudah ada. Jangan membuat skrip verifikasi atau memakai tinker.
- Setelah mengubah berkas PHP, jalankan: vendor/bin/pint --dirty --format agent
- Jalankan tes seperlunya: php artisan test --compact <berkas>

MASALAH
Card "Kehadiran hari ini" ditarik setinggi card "Antrean tindakan" (xl:items-stretch), sehingga ada ruang kosong di sel metric. Baris kelima antrean, "Catatan perlu ditinjau", menampilkan angka needsReviewToday yang sama dengan sel "Perlu ditinjau" di card Kehadiran. Hapus baris itu supaya antrean lebih pendek.
JANGAN mengubah xl:items-stretch, xl:h-full, atau flex h-full flex-col (dicek oleh tests/Feature/DashboardTest.php).

LANGKAH (berurutan, jangan melompat)

A. TES DULU. Tambahkan tes ini di akhir tests/Feature/AdminDashboardUiTest.php (UserRole dan User sudah diimpor di berkas itu):

  test('admin action queue lists four request types without the duplicate needs-review row', function () {
      $admin = User::factory()->create();
      $admin->forceFill(['role' => UserRole::Admin])->save();

      $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

      $response->assertDontSee(__('Catatan perlu ditinjau'));

      $document = new DOMDocument;
      @$document->loadHTML($response->getContent());
      $xpath = new DOMXPath($document);

      expect($xpath->query('//nav[@aria-label="Antrean tindakan"]/a')->length)->toBe(4);
  });

Jalankan: php artisan test --compact tests/Feature/AdminDashboardUiTest.php
Harapan: tes baru ini GAGAL, tes lain lolos. Jika hasilnya berbeda, berhenti dan laporkan.

B. berkas resources/views/components/admin/action-queue.blade.php
1. Di blok @props([...]) hapus dua baris: 'todayDate', dan 'needsReviewToday' => 0,
2. Di dalam <nav>, hapus seluruh elemen <a ...>...</a> TERAKHIR, yaitu yang memuat x-bind:class="needsReviewToday === 0 ? 'opacity-75 hover:opacity-100' : ''" dan teks {{ __('Catatan perlu ditinjau') }}, beserta baris kosong di atasnya. Setelah itu <nav> berisi tepat 4 elemen <a>.
3. Di badge (bagian teks cadangan sisi server di dalam <span x-text=...>) ganti teks
     + $pendingPasswordResets + $needsReviewToday
   menjadi
     + $pendingPasswordResets
   Harus ada TEPAT 2 kemunculan; ganti keduanya.
Jangan mengubah hal lain di berkas ini.

C. berkas resources/views/pages/dashboard.blade.php
1. Di dalam atribut x-data, pada fungsi totalPending(), ganti
     this.pendingPasswordResets + this.needsReviewToday;
   menjadi
     this.pendingPasswordResets;
   (1 kemunculan).
2. Pada pemanggilan <x-admin.action-queue ... /> (BUKAN <x-admin.operational-hero>), hapus dua baris atribut: :today-date="$todayDate" dan :needs-review-today="$needsReviewToday". Atribut dengan nama sama pada <x-admin.operational-hero> tetap ada.
3. JANGAN menghapus needsReviewToday dari x-data, dari listener Echo (.AttendanceCorrected), atau dari <x-admin.operational-hero>: masih dipakai.

D. SISA PEMAKAIAN
Jalankan: grep -rn "Catatan perlu ditinjau" resources tests e2e
Hasil yang diharapkan: tidak ada kecocokan di resources/views maupun tes. Jika ada di tes atau e2e, JANGAN mengedit; laporkan. Entri terjemahan di folder lang biarkan.

E. VERIFIKASI
1. php artisan test --compact tests/Feature/AdminDashboardUiTest.php tests/Feature/DashboardTest.php -> semua lolos.
2. vendor/bin/pint --dirty --format agent
3. Jika ada tes lama yang gagal, JANGAN mengedit tes itu. Periksa apakah perubahanmu melenceng dari langkah B/C, perbaiki perubahanmu, ulangi.

F. COMMIT
Satu commit setelah semua tes lolos. Pesan: "refactor(dashboard): hapus baris duplikat catatan perlu ditinjau dari antrean tindakan". Jangan push.

BERHENTI DAN LAPORKAN (jangan menebak) jika:
- teks "cari" tidak ditemukan persis atau jumlah kemunculannya tidak sesuai;
- struktur berkas berbeda dari yang dijelaskan;
- kamu merasa perlu mengubah berkas lain selain tiga berkas: action-queue.blade.php, dashboard.blade.php, AdminDashboardUiTest.php.

LAPORAN AKHIR (singkat)
- Keluaran git diff --stat.
- Ringkasan hasil php artisan test (jumlah lolos/gagal).
- Hasil grep di langkah D.
- Yang TIDAK bisa kamu verifikasi: tampilan visual di browser. Tulis apa adanya; jangan mengklaim tampilan sudah benar.
```

Cek visual setelah selesai, di `localhost:8000/dashboard` pada layar 1920px: antrean hanya punya empat baris, badge "item aktif" sesuai jumlah keempat baris itu, dan ruang kosong di sel metric card Kehadiran tinggal sekitar 30px di atas dan di bawah isi.
