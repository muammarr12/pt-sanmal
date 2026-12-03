
## Tahap 5: Form pegawai, `store()`, dan modal Riwayat

**5a. `app/Http/Controllers/AttendanceCorrectionController.php`**

1. Tambah `use App\Support\Attendance\AttendanceSessionTimeline;` (di antara `use` lain, urutan dirapikan Pint).
2. Ganti seluruh method `create()` dengan:

```php
    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $selectedRecord = null;
        $forgotSession = null;

        if ($request->filled('record')) {
            // Mode koreksi waktu event: event harus milik pegawai ini (Clock In, Mulai lembur, atau Clock Out).
            $selectedRecord = $employee->attendanceRecords()
                ->whereKey((int) $request->query('record'))
                ->whereIn('type', [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut])
                ->firstOrFail();
        } elseif ($request->filled('session')) {
            // Mode lupa Clock Out: hanya untuk sesi yang saat ini masih terbuka.
            $openSession = app(AttendanceSessionQuery::class)->openSession($employee);
            abort_unless($openSession !== null && $openSession->id === (int) $request->query('session'), 404);
            $forgotSession = $openSession;
        }

        return view('pages::employee.koreksi-absensi.create', compact('selectedRecord', 'forgotSession'));
    }
```
3. Di `store()`:
   - CARI: `'requested_type' => ['required', Rule::in([AttendanceType::ClockIn->value, AttendanceType::ClockOut->value])],`
     GANTI: `'requested_type' => ['required', Rule::in([AttendanceType::ClockIn->value, AttendanceType::OvertimeStart->value, AttendanceType::ClockOut->value])],`
   - **Hapus** blokir T10. CARI (tiga baris, persis):
     ```php
                     } elseif ($record->type === AttendanceType::ClockOut) {
                         abort_if($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists(), 422, 'Sesi ini sudah memiliki Clock Out.');
                     }
     ```
     GANTI dengan satu baris `                }` (tutup `if ($record === null) { ... }`; pertahankan indentasi blok sekitarnya).
   - CARI (tiga baris):
     ```php
                 if ($data['requested_type'] === AttendanceType::ClockOut->value) {
                     abort_if($requestedAt->lte($anchor->effectiveRecordedAt()), 422, 'Waktu Clock Out harus setelah Clock In.');
                 }
     ```
     GANTI:
     ```php
                 $timeline = new AttendanceSessionTimeline;
                 match ($data['requested_type']) {
                     AttendanceType::ClockIn->value => $timeline->assertClockIn($anchor, $requestedAt),
                     AttendanceType::OvertimeStart->value => $timeline->assertOvertimeStart($anchor, $requestedAt),
                     default => $timeline->assertClockOut($anchor, $requestedAt),
                 };
     ```
   - Jangan ubah hal lain di `store()` dan jangan ubah `cancel()`.

**5b. `resources/views/pages/employee/koreksi-absensi/create.blade.php`: ganti seluruh isi** dengan:

```blade
<x-layouts::app :title="__('Ajukan Koreksi Absensi')">
    @php
        $isRecordMode = $selectedRecord !== null;
        $isForgotMode = ! $isRecordMode && $forgotSession !== null;
        $isContextual = $isRecordMode || $isForgotMode;
        $backUrl = $isContextual ? route('riwayat-absensi.index') : route('permohonan.index');
        $prefillLocal = $selectedRecord?->effectiveRecordedAtLocal()->format('Y-m-d\TH:i');
    @endphp

    <x-ui.page max-width="2xl" gap="5">
        <x-ui.page-header
            :title="__('Ajukan Koreksi Absensi')"
            :description="$isContextual
                ? __('Periksa event di bawah, lalu isi waktu yang benar dan alasan koreksi.')
                : __('Koreksi absensi diajukan dari Riwayat Absensi.')"
        >
            <x-ui.button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" size="sm">{{ $isContextual ? __('Kembali ke riwayat') : __('Kembali') }}</x-ui.button>
        </x-ui.page-header>

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('Permohonan belum dapat dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
            </flux:callout>
        @endif

        @if (! $isContextual)
            <div data-testid="correction-guide">
                <x-ui.card padding="p-4 sm:p-6">
                    <div class="space-y-3 text-sm">
                        <p class="font-medium text-sanmal-text-primary">{{ __('Pilih event dari Riwayat Absensi') }}</p>
                        <flux:text class="text-sanmal-text-secondary">{{ __('Buka Riwayat Absensi, pilih event yang salah atau terlewat, lalu tekan tombol "Ajukan koreksi absensi" pada detail event.') }}</flux:text>
                        <x-ui.button href="{{ route('riwayat-absensi.index') }}" variant="primary">{{ __('Buka Riwayat Absensi') }}</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @else
            <x-ui.card padding="p-4 sm:p-6">
                <form method="POST" action="{{ route('koreksi-absensi.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    @if ($isRecordMode)
                        {{-- Koreksi waktu event dari Riwayat Absensi (Clock In, Mulai lembur, Clock Out). --}}
                        <input type="hidden" name="requested_type" value="{{ $selectedRecord->type->value }}">
                        <input type="hidden" name="attendance_record_id" value="{{ $selectedRecord->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Event yang dikoreksi') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ $selectedRecord->type->label() }} · {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('d M Y') }}
                            </p>
                            <p class="mt-1 sanmal-numeric text-sanmal-text-secondary">
                                {{ __('Waktu saat ini') }}: {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('H:i') }}
                            </p>
                            @if ($selectedRecord->approvedCorrection)
                                <p class="mt-1 text-xs text-sanmal-text-muted">
                                    {{ __('Waktu awal tercatat') }}: {{ $selectedRecord->recordedAtLocal()->translatedFormat('H:i') }}
                                </p>
                            @endif
                        </div>
                    @else
                        {{-- Lupa Clock Out untuk sesi yang masih terbuka. --}}
                        <input type="hidden" name="requested_type" value="clock_out">
                        <input type="hidden" name="session_anchor_id" value="{{ $forgotSession->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen pulang (Clock Out)') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ __('Sesi masuk') }}: {{ $forgotSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                            </p>
                            <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam pulang yang sebenarnya di bawah.') }}</p>
                        </div>
                    @endif

                    <x-ui.input
                        name="requested_recorded_at_local"
                        :label="$isForgotMode ? __('Waktu pulang yang benar (waktu lokal sesi)') : __('Waktu yang benar (waktu lokal sesi)')"
                        type="datetime-local"
                        :value="old('requested_recorded_at_local', $prefillLocal)"
                        required
                    />

                    <x-ui.textarea
                        name="reason"
                        :label="__('Alasan')"
                        rows="4"
                        required
                        maxlength="2000"
                    >{{ old('reason') }}</x-ui.textarea>

                    <x-ui.input
                        name="attachment"
                        :label="__('Lampiran (opsional)')"
                        :description="__('JPG, PNG, atau PDF maksimal 1 MB.')"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                    />

                    <div class="flex justify-end gap-2 border-t border-sanmal-border pt-4">
                        <x-ui.button href="{{ $backUrl }}" variant="ghost">{{ __('Batal') }}</x-ui.button>
                        <x-ui.button type="submit" variant="primary">{{ __('Kirim koreksi') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
```

**5c. `resources/views/pages/employee/riwayat-absensi/index.blade.php`:** satu edit.
CARI: `$canRequestCorrection = in_array($record->type, [\App\Enums\AttendanceType::ClockIn, \App\Enums\AttendanceType::ClockOut], true);`
GANTI: `$canRequestCorrection = in_array($record->type, [\App\Enums\AttendanceType::ClockIn, \App\Enums\AttendanceType::OvertimeStart, \App\Enums\AttendanceType::ClockOut], true);`
Lalu baca footer modal (`grep -n "correctionUrl" ...` sekitar baris 392-420): pastikan **tidak ada** syarat lain yang menyembunyikan tombol untuk Mulai lembur. Bila ada, laporkan; jangan mengubah di luar baris di atas.

**Verifikasi:**
```bash
php -l app/Http/Controllers/AttendanceCorrectionController.php
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/EmployeeWorkflowPagesTest.php
```
Uji lama yang **boleh** gagal dan harus kamu perbarui di Tahap 9: hanya uji di `AttendanceCorrectionPrefillTest.php` yang memeriksa teks/dropdown form lama tanpa parameter. Uji lain yang gagal = kesalahan, laporkan.
Commit: `feat(koreksi): form dan store menerima Mulai lembur, hapus blokir sesi lengkap, form tanpa parameter jadi kartu petunjuk`.

---

## Tahap 6: Koreksi langsung admin, `AdminDailyAttendanceController::correctTimestamp`

File: `app/Http/Controllers/AdminDailyAttendanceController.php`. Tambah `use App\Services\Attendance\AttendanceCorrectionSideEffects;`.

1. CARI: `abort_unless(in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true), 422);`
   GANTI: `abort_unless(in_array($record->type, [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut], true), 422);`
2. CARI: `DB::transaction(function () use ($request, $record, $validated): void {`
   GANTI: `$summary = DB::transaction(function () use ($request, $record, $validated): array {`
3. Cabang tipe: CARI (awal `else`):
   ```php
               } else {
                   $otherClockOut = $anchor->sessionEvents()
   ```
   GANTI:
   ```php
               } elseif ($locked->type === AttendanceType::OvertimeStart) {
                   $timeline->assertOvertimeStart($anchor, $correctedAt);
               } else {
                   $otherClockOut = $anchor->sessionEvents()
   ```
4. CARI: `$locked->employee->user?->notify(new AttendanceCorrectedNotification($correction));`
   GANTI:
   ```php
               $locked->employee->user?->notify(new AttendanceCorrectedNotification($correction));

               return app(AttendanceCorrectionSideEffects::class)
                   ->afterTimestampCorrected($locked, $correction, $request->user()->id);
   ```
5. CARI: `return back()->with('status', 'Timestamp efektif berhasil dikoreksi. Bukti waktu asli tetap tersimpan.');`
   GANTI:
   ```php
           $message = 'Timestamp efektif berhasil dikoreksi. Bukti waktu asli tetap tersimpan.';
           if ($summary['overtime_refinalized']) {
               $message .= ' Jam final lembur dihitung ulang mengikuti koreksi ini.';
           }
           if ($summary['session_date_moved']) {
               $message .= ' Tanggal sesi pada pengajuan lembur dipindahkan mengikuti koreksi.';
           }

           return back()->with('status', $message);
   ```
Pastikan tiap CARI cocok tepat sekali (`grep -c`). Bila cabang tipe di langkah 3 tidak cocok persis, **berhenti dan laporkan**.

**Verifikasi:** `php -l`; pint; `php artisan test --compact tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php` (hijau seperti baseline).
Commit: `feat(koreksi): koreksi langsung admin mendukung Mulai lembur dan efek samping lembur`.

---

## Tahap 7: Perintah artisan data lama

Buat: `php artisan make:command RepairCorrectedAttendanceSessions --command=attendance:repair-corrected-sessions --no-interaction`. Ganti isi file dengan:

```php
<?php

namespace App\Console\Commands;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RepairCorrectedAttendanceSessions extends Command
{
    protected $signature = 'attendance:repair-corrected-sessions {--dry-run : Jalankan lalu batalkan semua perubahan, hanya tampilkan hitungan}';

    protected $description = 'Tautkan lembur dan tutup temuan sesi untuk koreksi lupa pulang yang sudah disetujui sebelum perbaikan efek samping.';

    public function handle(AttendanceCorrectionSideEffects $sideEffects): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $linked = 0;
        $closed = 0;

        DB::beginTransaction();

        try {
            AttendanceCorrection::query()
                ->where('status', AttendanceCorrectionStatus::Approved)
                ->where('requested_type', AttendanceType::ClockOut)
                ->whereNull('attendance_record_id')
                ->whereNotNull('session_anchor_id')
                ->orderBy('id')
                ->each(function (AttendanceCorrection $correction) use ($sideEffects, &$linked, &$closed): void {
                    $clockOut = AttendanceRecord::query()
                        ->where('attendance_correction_id', $correction->id)
                        ->where('type', AttendanceType::ClockOut)
                        ->first();
                    $anchor = $correction->sessionAnchor;

                    if ($clockOut === null || $anchor === null) {
                        return;
                    }

                    $summary = $sideEffects->afterClockOutCreated($anchor, $clockOut, $correction, null);
                    $linked += (int) $summary['overtime_linked'];
                    $closed += (int) $summary['finding_closed'];
                });
        } catch (\Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        if ($dryRun) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '').'Lembur ditautkan: '.$linked.'; temuan ditutup: '.$closed.'.');

        return self::SUCCESS;
    }
}
```
Perintah ini idempotent: `afterClockOutCreated` hanya bekerja pada lembur yang `clock_out_record_id`-nya masih kosong dan temuan yang masih Open/InReview.

**Verifikasi:** `php -l`; pint; `php artisan list | grep attendance:repair`; `php artisan attendance:repair-corrected-sessions --help`.
Commit: `feat(koreksi): perintah perbaikan data lama koreksi lupa pulang`.

---

## Tahap 8: Export dan rekap

Prinsip: tambah kolom **di akhir** setiap sheet; heading dan jumlah sel per baris harus selalu sama. Baca dulu `ReportSheet`/`ReportCell` (`app/Exports`, `app/Support/Reporting`) untuk melihat apakah ada pengaturan lebar/format kolom berbasis indeks; bila ada, sesuaikan indeksnya, jangan menggeser kolom lama.

**8a. Helper lembur (file baru).** `php artisan make:class Support/Reporting/OvertimeActualColumns --no-interaction`, isi:

```php
<?php

namespace App\Support\Reporting;

use App\Enums\AttendanceRecordSource;
use App\Models\AttendanceRecord;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;

/**
 * Empat kolom bersama untuk semua export lembur: sumber finalisasi, jam aktual, dan penanda koreksi.
 * Pemanggil wajib eager load: startRecord.approvedCorrection dan clockOutRecord.approvedCorrection.
 */
class OvertimeActualColumns
{
    public const HEADINGS = [
        'Sumber Finalisasi',
        'Mulai Aktual (WITA)',
        'Selesai Aktual (WITA)',
        'Dikoreksi (Ya/Tidak)',
    ];

    /** @return list<string> */
    public static function cells(OvertimeRequest $overtime): array
    {
        $timezone = (string) config('sanmal.reporting_timezone');

        return [
            ReportCell::text($overtime->finalization_source?->label()),
            self::dateTime($overtime->startRecord?->effectiveRecordedAt(), $timezone),
            self::dateTime($overtime->clockOutRecord?->effectiveRecordedAt(), $timezone),
            self::isCorrected($overtime->startRecord) || self::isCorrected($overtime->clockOutRecord) ? 'Ya' : 'Tidak',
        ];
    }

    private static function isCorrected(?AttendanceRecord $record): bool
    {
        return $record !== null
            && ($record->approvedCorrection !== null || $record->source === AttendanceRecordSource::Correction);
    }

    private static function dateTime(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->format('Y-m-d H:i:s');
    }
}
```
Bila `OvertimeFinalizationSource` belum punya `label()` (cek Tahap 1 no. 5), tambahkan di enum: `Scheduled => 'Jadwal'`, `Actual => 'Aktual'`, `Manual => 'Manual'` (gaya sama dengan `TimezoneSource::label()`).

**8b. Lembur: tiga tempat.** Di `OvertimeRequestExport::workbook`, `EmployeeOvertimeExport::workbook`, dan sheet Lembur di `AttendanceReportSupplementarySheets`: tambah `...OvertimeActualColumns::HEADINGS` ke heading dan `...OvertimeActualColumns::cells($row)` ke tiap baris (`$row` = `OvertimeRequest`). Lalu **eager load** `startRecord.approvedCorrection` dan `clockOutRecord.approvedCorrection` di setiap query pembangun: `AdminPengajuanExportController::exportLembur`, `EmployeeOvertimeExportController`, dan query lembur di `AttendanceReportBuilder`/`AttendanceReportSupplementarySheets`. Bila di sana sudah ada `->with([...])`, tambahkan elemen baru di array yang sama.

**8c. `AttendanceCorrectionExport`.** Tambah heading di akhir `HEADINGS`: `'Jenis Pengajuan'`, `'Waktu Asli Event (WITA)'`, `'Ada Lampiran'`. Isi sel:
- Jenis Pengajuan (sementara, tanpa kolom `kind`): `$row->attendance_record_id === null ? 'Lupa absen pulang' : 'Koreksi waktu event'`. (Bagian 2 menggantinya dengan label `kind`.)
- Waktu Asli Event (WITA): `self::dateTime($row->attendanceRecord?->recorded_at, $timezone)` (kosong untuk lupa pulang).
- Ada Lampiran: `$row->attachment_path !== null ? 'Ya' : 'Tidak'`.
Di `AdminPengajuanExportController` (sekitar baris 80-89), pastikan query koreksi memuat `with('attendanceRecord')` (tambahkan ke `->with([...])` yang ada).

**8d. `AttendanceReportRowBuilder`.** Cari bagian yang menampilkan "Waktu Asli" per event. Untuk event dengan `$event->source === AttendanceRecordSource::Correction`: jangan tampilkan jam sebagai "Waktu Asli"; tampilkan teks `'Dibuat melalui koreksi #'.$event->attendance_correction_id`. Event lain tidak berubah.

**8e. `ProjectTimesheetReportBuilder`.** Cari kolom "Catatan". Tambahkan teks `Jam dikoreksi` (gabung dengan pemisah yang sudah dipakai kolom itu) bila ada event sesi yang `approvedCorrection !== null` atau `source === Correction`. Pastikan relasi `approvedCorrection` sudah ter-load di query event proyek; bila belum, tambahkan eager load.

**Verifikasi:** `php -l` semua file yang diubah; pint; `php artisan test --compact tests/Feature/Admin/PengajuanExportTest.php tests/Feature/ExportSuiteEnhancementsTest.php tests/Feature/AttendanceXlsxExportTest.php tests/Feature/AdminReportingTest.php`. Uji yang gagal **hanya karena header/jumlah kolom berubah** diperbarui di Tahap 9; kegagalan lain = laporkan.
Commit: `feat(koreksi): kolom koreksi pada export dan rekap`.

---

## Tahap 9: Uji (Pest)

Buat file lewat `php artisan make:test --pest <Nama> --no-interaction` (tanpa awalan `Feature/`). Tiap file mendefinisikan helper sendiri dengan awalan unik. Pola Arrange: salin dari helper yang disebut di aturan 9. Untuk sesi lembur: buat `AttendanceRecord` Clock In, `AttendanceRecord` OvertimeStart (`session_anchor_id` = id Clock In, `type` = `AttendanceType::OvertimeStart`), opsional Clock Out, dan `OvertimeRequest::create([...])` dengan kolom wajib `employee_id`, `scheduled_start_at` (NOT NULL), `clock_in_record_id`, `start_record_id`, `state`, `approval_status`, `timezone`, `session_date`. Untuk temuan terbuka: baca `tests/Feature/AttendanceFindingPersistenceTest.php` untuk cara membuat `AttendanceFinding`.

**File A: `AttendanceSessionTimelineOvertimeTest`** (panggil `new AttendanceSessionTimeline` langsung; harapkan `Symfony\Component\HttpKernel\Exception\HttpException`)
1. `assertOvertimeStart` menolak waktu ≤ Clock In.
2. `assertOvertimeStart` menolak waktu ≥ Clock Out.
3. `assertOvertimeStart` menerima waktu di antara keduanya.
4. `assertClockIn` menolak waktu ≥ Mulai lembur.
5. `assertClockOut` menolak waktu ≤ Mulai lembur.

**File B: `AttendanceCorrectionLifecycleTest`**
1. Pegawai bisa mengajukan koreksi Clock Out pada sesi yang sudah punya Clock Out (dulu 422; sekarang redirect ke `permohonan.index` dan baris `AttendanceCorrection` terbuat).
2. Pegawai bisa mengajukan koreksi `overtime_start` pada event miliknya; pengajuan ≥ Clock Out ditolak (422).
3. `GET koreksi-absensi.create?record=<id overtime_start>` → 200, memuat nilai `requested_type` `overtime_start` dan waktu efektif terisi; `record` milik pegawai lain → 404.
4. `GET koreksi-absensi.create` tanpa parameter → 200, `assertSee('Buka Riwayat Absensi')`, `assertDontSee('name="attendance_record_id"', false)`.
5. Persetujuan koreksi `overtime_start`: jam efektif berubah (`effectiveRecordedAt()`), `recorded_at` asli tidak berubah.
6. Persetujuan "lupa pulang" pada lembur dengan `start_record_id` terisi (state InProgress): `clock_out_record_id` terisi, state Completed, `completed_at` terisi; temuan sesi terbuka (bila dibuat di Arrange) menjadi Resolved.
7. Persetujuan "lupa pulang" pada lembur tanpa Mulai lembur (Scheduled/AwaitingPhoto): state NeedsReview, `clock_out_record_id` terisi.
8. Koreksi Clock In yang memindah tanggal lokal: `overtime_requests.session_date` pindah; ada `AuditLog` `overtime.session_date_moved`.
9. Koreksi Clock Out pada lembur final sumber **Actual**: `final_end_at` dihitung ulang, `finalized_by` = admin, ada `AuditLog` `overtime.refinalized_after_correction` dengan nilai lama dan baru.
10. Sama seperti 9 tetapi sumber **Scheduled** dan **Manual** (dua uji): `final_start_at`/`final_end_at` **tidak berubah**.
11. Koreksi yang membuat waktu selesai ≤ mulai pada lembur Actual: persetujuan gagal (422), koreksi tetap `Pending`, lembur tidak berubah.
12. `decide` mengembalikan pesan sesi berisi "dihitung ulang" saat refinalisasi terjadi.
13. Admin tidak bisa memproses koreksi milik sendiri (403) tetap berlaku.

**File C: tambahan di `AttendanceTimestampCorrectionTest.php`** (akhir file, pakai helper di file itu)
1. Admin bisa mengoreksi langsung event `overtime_start` (status 302, `recorded_at` asli utuh, koreksi Approved terbuat).
2. Koreksi langsung pada Clock Out lembur Actual menghitung ulang jam final.

**File D: `RepairCorrectedAttendanceSessionsCommandTest`**
1. `--dry-run`: output memuat `[DRY RUN]`, tidak ada perubahan di `overtime_requests` maupun temuan.
2. Tanpa `--dry-run`: lembur ditautkan dan temuan ditutup.
3. Dijalankan dua kali: hasil kedua `Lembur ditautkan: 0; temuan ditutup: 0.`

**File E: perbarui uji lama (hanya yang disebut)**
- `AttendanceCorrectionPrefillTest.php`: ubah uji yang memeriksa form lama tanpa parameter agar memeriksa kartu petunjuk (`Buka Riwayat Absensi`); hapus asersi dropdown lama. Jangan hapus berkas uji.
- Uji export yang membandingkan header (`PengajuanExportTest`, `ExportSuiteEnhancementsTest`, `AttendanceXlsxExportTest`, bila gagal): tambahkan header/kolom baru di akhir ekspektasi. Tambahkan satu uji baru: export koreksi memuat "Jenis Pengajuan", "Waktu Asli Event (WITA)", "Ada Lampiran"; export lembur memuat empat kolom `OvertimeActualColumns::HEADINGS` dan nilai "Dikoreksi (Ya/Tidak)" = "Ya" untuk lembur yang event-nya terkoreksi. Pakai `xlsxContents()` dari `tests/Pest.php`.

**Verifikasi:** jalankan tiap file uji baru satu per satu dengan `php artisan test --compact tests/Feature/<File>.php`, semuanya hijau.
Commit: `test(koreksi): uji koreksi per event, efek samping lembur, perintah perbaikan, export`.

---

## Tahap 10: Verifikasi akhir dan laporan

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact          # full suite, SEKALI
php artisan route:list --name=koreksi
git status --short                  # harus bersih (semua sudah dicommit)
git log --oneline -12
```
Bila full suite menunjukkan merah yang **tidak ada di baseline Tahap 1**, jangan perbaiki sembarangan: laporkan nama uji dan pesan error.

### Laporan akhir (wajib, dalam format ini)
1. Daftar commit dan file yang diubah per tahap.
2. Hasil uji: perintah, jumlah lulus/gagal. Daftar uji merah baseline (Tahap 1) dan uji merah baru (bila ada).
3. Uji lama yang kamu ubah (nama + alasan).
4. Jawaban lima pertanyaan Tahap 1 (lokasi pembangun export, pemanggil `ApproveAttendanceCorrection`, uji/e2e yang merujuk form lama, ada/tidaknya `label()` enum finalisasi, status notifikasi).
5. Penyimpangan dari instruksi dan alasannya (harus kosong bila tidak ada).
6. Hal yang **tidak bisa diverifikasi** tanpa browser/perangkat (tampilan form, kartu petunjuk, modal Riwayat) dan e2e Playwright yang tidak dijalankan.

## Di luar cakupan Bagian 1 (jangan dikerjakan)
Migrasi, kolom `kind`, jenis "lupa absen satu hari" dan "lupa mulai lembur", handler per jenis, enum baru, perubahan `DailyAttendanceStatusService`, notifikasi per jenis, halaman admin/Permohonan per jenis, serta seluruh isi Bagian 2 dokumen Hermes lama.
