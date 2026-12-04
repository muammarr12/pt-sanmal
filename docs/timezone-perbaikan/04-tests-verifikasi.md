# PLAN-TIMEZONE 04 — Test Regresi & Verifikasi Akhir

> Prasyarat: file 01–03 selesai. Bagian ini menambah 3 test baru, memperluas
> 1 test, menjalankan linter + static analysis + test suite, lalu commit.

## Langkah 4.1 — Perluas test enum readiness (select mengembalikan nilai terpilih)

**File:** `tests/Feature/EnumProductionReadinessTest.php`

CARI:

```php
    $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $location))
        ->assertOk()
        ->assertSee('value="site" selected', false);

    expect(OvertimeFinalizationSource::Actual->value)->toBe('actual');
```

GANTI DENGAN:

```php
    $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $location))
        ->assertOk()
        ->assertSee('value="site" selected', false)
        ->assertSee('value="Asia/Makassar" selected', false)
        ->assertSee('WITA (Asia/Makassar)', false);

    expect(OvertimeFinalizationSource::Actual->value)->toBe('actual');
```

## Langkah 4.2 — Test lokasi: tolak timezone di luar WIB/WITA/WIT

**File:** `tests/Feature/AdminClientLocationTest.php`

CARI (akhir test "validates IANA timezones" — blok ini muncul SATU kali):

```php
    $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Tidak Valid']);
});
```

GANTI DENGAN (blok lama + test baru):

```php
    $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Tidak Valid']);
});

it('rejects location timezones outside the allowed WIB, WITA, and WIT list', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->from(route('admin.lokasi.create'))
        ->post(route('admin.lokasi.store'), [
            'client_id' => '',
            'name' => 'Lokasi Timezone Tokyo',
            'type' => 'site',
            'timezone' => 'Asia/Tokyo',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.lokasi.create'))
        ->assertSessionHasErrors('timezone');

    $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Timezone Tokyo']);
});
```

## Langkah 4.3 — Test koreksi absensi (regresi B1)

**File:** `tests/Feature/AttendanceCorrectionWorkflowTest.php`

TAMBAHKAN dua test berikut di **AKHIR file** (setelah baris paling akhir
`});`, tanpa mengubah isi yang sudah ada):

```php

it('rejects a full day correction whose timezone is outside WIB, WITA, or WIT', function () {
    [$user, $employee] = correctionEmployeeUser();
    $requestedLocal = now()->subDays(2)->setTimezone('Asia/Makassar')->startOfDay()->addHours(8);

    $this->actingAs($user)->from(route('koreksi-absensi.create'))->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'is_full_day' => '1',
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'requested_clock_out_at_local' => $requestedLocal->copy()->addHours(9)->format('Y-m-d\\TH:i'),
        'timezone' => 'Asia/Tokyo',
        'reason' => 'Lupa absen satu hari penuh di site klien.',
    ])->assertRedirect(route('koreksi-absensi.create'))
        ->assertSessionHasErrors('timezone');

    expect(AttendanceCorrection::query()->count())->toBe(0)
        ->and(AttendanceRecord::query()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('rejects a full day correction with an unknown timezone string instead of crashing', function () {
    [$user] = correctionEmployeeUser();
    $requestedLocal = now()->subDays(2)->setTimezone('Asia/Makassar')->startOfDay()->addHours(8);

    $this->actingAs($user)->from(route('koreksi-absensi.create'))->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'is_full_day' => '1',
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'requested_clock_out_at_local' => $requestedLocal->copy()->addHours(9)->format('Y-m-d\\TH:i'),
        'timezone' => 'Foo/Bar',
        'reason' => 'Lupa absen satu hari penuh di site klien.',
    ])->assertRedirect(route('koreksi-absensi.create'))
        ->assertSessionHasErrors('timezone');

    expect(AttendanceCorrection::query()->count())->toBe(0);
});
```

## Langkah 4.4 — Pint (code style) + php -l ulang

Jalankan:

```
./vendor/bin/pint --dirty
php -l app/Enums/AppTimezone.php
php -l app/Services/Attendance/AttendanceTimezoneResolver.php
php -l app/Http/Controllers/AttendanceCorrectionController.php
php -l config/sanmal.php
```

`pint --dirty` boleh memodifikasi file (menata style) — itu normal.
Setelah pint, jalankan `git diff --stat` dan pastikan hanya file pada daftar
bagian 3 di `00-overview.md` yang berubah. Jika pint mengubah file lain →
`git checkout -- <file_lain>` lalu laporkan.

## Langkah 4.5 — PHPStan + test suite

Jalankan berurutan:

```
./vendor/bin/phpstan analyse
php artisan test --filter='EnumProductionReadinessTest'
php artisan test --filter='AdminClientLocationTest'
php artisan test --filter='AttendanceCorrectionWorkflowTest'
php artisan test --filter='AttendanceTimezoneResolutionTest'
php artisan test
```

Kriteria lulus:

1. `phpstan analyse`: TIDAK ada error baru. Error lama yang sudah ada di
   `phpstan-baseline.neon` boleh tetap (itu baseline). Jika muncul error di
   file yang baru diedit → cocokkan lagi dengan blok GANTI di plan, perbaiki,
   ulangi langkah ini.
2. Semua test yang difilter LULUS (green).
3. `php artisan test` penuh LULUS. Jika ada test gagal di LUAR daftar di
   atas dan bukan karena perubahan plan ini → BERHENTI dan laporkan
   (jangan ubah test lain).

Contoh output yang diharapkan pada test workflow koreksi (2 test baru):

```
PASS  Tests\Feature\AttendanceCorrectionWorkflowTest
  ✓ it rejects a full day correction whose timezone is outside WIB, WITA, or WIT
  ✓ it rejects a full day correction with an unknown timezone string instead of crashing
```

## Langkah 4.6 — Commit

1. Cek daftar perubahan:

```
git status --short
```

Harus terdiri dari 20 file `M` + 1 file `??` sesuai daftar bagian 3
`00-overview.md`. Jika ada file lain → jangan commit, laporkan dulu.

2. Commit:

```
git add app/Enums/AppTimezone.php app/ config/ resources/views/ tests/
git commit -m "perbaikan: kunci timezone sistem ke enum WIB/WITA/WIT (tutup celah B1)"
```

Isi pesan commit lengkap (opsional, gunakan `git commit` tanpa `-m` untuk
editor):

```
perbaikan: kunci timezone sistem ke enum WIB/WITA/WIT (tutup celah B1)

- enum baru App\Enums\AppTimezone (UTC khusus server; sistem WIB/WITA/WIT)
- form lokasi: text input timezone menjadi select 3 opsi
- validasi timezone lokasi & pengajuan koreksi dibatasi WIB/WITA/WIT
- resolver GPS menolak identifier legacy (BC) di luar enum
- label WIB/WITA/WIT terpusat di enum (hapus match duplikat)
- config reporting_timezone dinormalisasi via enum (fallback WITA)
- 3 test regresi baru + perluasan test enum readiness
```

## Checklist akhir (semua harus centang sebelum selesai)

- [ ] `git branch --show-current` = `fitur/tombol-koreksi-absensi`
- [ ] 21 file sesuai daftar (20 modified + 1 untracked baru)
- [ ] `pint --dirty` selesai tanpa error
- [ ] `phpstan analyse` tanpa error baru
- [ ] Semua test lulus termasuk 2 test regresi B1
- [ ] Commit dibuat dengan pesan di atas
- [ ] `git show --stat HEAD` menampilkan daftar file yang benar

## Yang TIDAK dikerjakan plan ini (jangan dilakukan agent)

- Membuat form UI pengajuan "lupa absen satu hari" (`is_full_day` belum ada
  di view manapun) — plan terpisah.
- Mengubah `config/app.php` (server timezone sudah `UTC`).
- Migrasi database, perubahan `composer.json`, update dokumen
  `GLOSSARY.md`/`PRODUCT.md` (opsional manual setelahnya).
- Perbaikan temuan audit lain (B2 dst.) — plan terpisah.

## Ringkasan perilaku baru (untuk catatan reviewer)

| Input | Sebelum | Sesudah |
|---|---|---|
| POST koreksi full-day `timezone=Foo/Bar` | 500 error (Carbon throw) | 422 + pesan error validasi |
| POST koreksi full-day `timezone=Pacific/Kiritimati` | diterima → tanggal absensi bisa digeser UTC+14 | 422 ditolak |
| POST lokasi `timezone=Europe/London` | diterima | 422 ditolak |
| GPS mengembalikan `Asia/Ujung_Pandang` (legacy) | disimpan | fallback WITA + ditandai review |
| Env `APP_REPORTING_TIMEZONE=Zona/Salah` | dipakai mentah → error runtime | fallback WITA otomatis |
