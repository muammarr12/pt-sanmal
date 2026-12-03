# Instruksi untuk Hermes: Koreksi Absensi Utuh, Bagian 1 (koreksi per event, tanpa migrasi)

Desain sumber: `desain-koreksi-absensi.md` (harus tersedia; bagian 3, 4, 6, 11 adalah rujukan). Dokumen ini hanya mengerjakan **Bagian 1 desain (bagian 6)**. Bagian 2 (jenis baru + migrasi) ada di dokumen terpisah dan **tidak boleh dikerjakan di sini**.

Repo: `muammarr12/pt-sanmal`, branch `fitur/tombol-koreksi-absensi`. Laravel (PHP 8.5), Blade, Livewire, Flux, komponen `x-ui.*`, Pest.
Teks UI Indonesia, selalu dibungkus `__()`. Istilah mengikuti `GLOSSARY.md`.

---

## 0. Aturan kerja (WAJIB dibaca dulu)

1. **Jangan buka browser, jangan ambil screenshot, jangan menebak tampilan.** Verifikasi hanya lewat perintah di tiap tahap.
2. Kerjakan **berurutan, Tahap 1 sampai 10**. Satu tahap = satu commit lokal. Jangan push, jangan buka PR.
3. Setelah tiap tahap jalankan perintah verifikasinya. Bila gagal, perbaiki **maksimal 2 kali**. Bila masih gagal: **BERHENTI dan laporkan** (pesan error lengkap, file, baris, tahap). Jangan improvisasi.
4. Ubah **hanya** file yang tercantum di Bagian 2 dokumen ini. Jangan merapikan, mengganti nama, atau refactor hal lain.
5. Jangan ubah: `routes/web.php`, migrasi, `composer.json`/`package.json`. Jangan tambah dependensi. Jangan buat folder dasar baru. Jangan buat file dokumentasi.
6. Bila instruksi bertentangan dengan kode nyata (nama method/kolom/path tidak ada, teks CARI tidak cocok persis), **berhenti dan laporkan**. Jangan menebak pengganti.
7. Untuk edit "CARI → GANTI": teks CARI harus cocok persis dan muncul **tepat sekali** di file. Cek dengan `grep -c`.
8. Aturan proyek (`AGENTS.md`):
   - Uji pakai **Pest**: `php artisan test --compact <path>`. Jalankan uji paling sempit. **Full suite hanya sekali, di Tahap 10.**
   - Setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`.
   - File baru lewat `php artisan make:... --no-interaction` (service/class: `make:class`; uji: `make:test --pest`; command: `make:command`).
   - Kurung kurawal wajib untuk semua struktur kontrol. Tipe parameter dan return wajib eksplisit. Enum key TitleCase. PHPDoc bukan komentar inline.
   - Pakai route bernama dan `route()`.
9. **Factory**: di repo ini hanya `UserFactory` yang ada. Model lain dibuat dengan `Model::create([...])`, meniru helper di `tests/Feature/AttendanceCorrectionWorkflowTest.php` (`correctionEmployeeUser`, `correctionAdminUser`, `correctionClockIn`) dan `tests/Feature/OvertimeWorkflowTest.php` (`overtimeEmployee`, `overtimeClockIn`, `overtimeRequest`).
   **Fungsi helper di file uji bersifat global dan hanya ada bila file itu ikut dimuat.** Di file uji baru, definisikan helper sendiri dengan **awalan nama unik** (misalnya `lifecycleEmployee()`); jangan memanggil helper dari file uji lain.
10. Bila ada skill `testing-best-practices` di repo (`find . -path ./vendor -prune -o -name SKILL.md -print | grep -i testing`), baca sebelum menulis uji.

### Invarian yang tidak boleh dilanggar (anti-sasaran desain)
- `attendance_records.recorded_at` event asli **tidak pernah diubah**. Jam efektif datang dari `approvedCorrection` (koreksi terakhir yang disetujui).
- Admin hanya **setuju atau tolak** persis seperti yang diajukan. Jangan beri admin kemampuan mengubah jam/lokasi saat menyetujui.
- Event hasil koreksi tidak boleh tampil seolah bukti langsung (selfie/GPS).
- Jam final lembur hanya dihitung ulang bila `finalization_source = Actual`. Sumber Scheduled/Manual **tidak berubah**.

### Keputusan terbuka (desain bagian 10), asumsi dokumen ini
Dokumen Hermes lama (`docs/superpowers/plans/instruksi-hermes-tombol-koreksi-absensi.md`) **Bagian 2-nya TIDAK dikerjakan dan TIDAK diserap** di sini (helper `ValidationFromAbort`, lampiran 2 MB, catatan penolakan wajib, notifikasi per keputusan, `abort(422)` → pesan form). Jangan mengerjakan satu pun dari itu. Tetap pakai pola `abort_if(..., 422, ...)` yang ada. Commit `T10` di branch (blokir "Sesi ini sudah memiliki Clock Out") adalah bagian dari Bagian 2 lama; Tahap 5 di bawah menghapus blokir itu **dengan sengaja**.

---

## 1. Perilaku target

| # | Perilaku |
|---|---|
| 1 | Event Clock In, Mulai lembur, dan Clock Out yang sudah tercatat bisa dikoreksi, termasuk pada sesi lengkap dan tanggal lama. |
| 2 | Urutan `Clock In < Mulai lembur < Clock Out` divalidasi saat pengajuan dan saat persetujuan. |
| 3 | Persetujuan "lupa pulang" menautkan lembur (`clock_out_record_id`, status) dan menutup temuan sesi terbuka. |
| 4 | Koreksi Clock In yang mengubah tanggal lokal memindahkan `overtime_requests.session_date`. |
| 5 | Koreksi Mulai lembur/Clock Out pada lembur yang sudah difinalisasi sumber Actual menghitung ulang `final_start_at`/`final_end_at`. |
| 6 | Form tanpa parameter tidak lagi menampilkan dropdown: tetap HTTP 200, berisi kartu petunjuk + tombol ke Riwayat Absensi. |
| 7 | Modal Riwayat Absensi menampilkan tombol koreksi juga untuk event Mulai lembur. |
| 8 | Export dan rekap menampilkan kolom/keterangan koreksi (Tahap 8). |
| 9 | Perintah artisan sekali jalan (`--dry-run`, idempotent) memperbaiki data lama. |

---

## 2. Peta file (path nyata, sudah diverifikasi di branch)

| Tahap | File | Perubahan |
|---|---|---|
| 2 | `app/Support/Attendance/AttendanceSessionTimeline.php` | Tambah `assertOvertimeStart`, perluas `assertClockIn`/`assertClockOut` |
| 3 | `app/Services/Attendance/AttendanceCorrectionSideEffects.php` | **File baru** |
| 4 | `app/Actions/Attendance/ApproveAttendanceCorrection.php` | Ganti seluruh isi |
| 4 | `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php` | Ubah `decide()` |
| 5 | `app/Http/Controllers/AttendanceCorrectionController.php` | Ubah `create()` dan `store()` |
| 5 | `resources/views/pages/employee/koreksi-absensi/create.blade.php` | Ganti seluruh isi |
| 5 | `resources/views/pages/employee/riwayat-absensi/index.blade.php` | Satu edit (baris `$canRequestCorrection`) |
| 6 | `app/Http/Controllers/AdminDailyAttendanceController.php` | Ubah `correctTimestamp()` |
| 7 | `app/Console/Commands/RepairCorrectedAttendanceSessions.php` | **File baru** |
| 8 | `app/Exports/AttendanceCorrectionExport.php`, `OvertimeRequestExport.php`, `EmployeeOvertimeExport.php` | Kolom baru |
| 8 | `app/Support/Reporting/OvertimeActualColumns.php` | **File baru** (helper kolom lembur) |
| 8 | `app/Services/Reporting/AttendanceReportSupplementarySheets.php`, `AttendanceReportRowBuilder.php`, `ProjectTimesheetReportBuilder.php` | Kolom/keterangan baru |
| 8 | `app/Http/Controllers/Admin/Pengajuan/AdminPengajuanExportController.php`, `app/Http/Controllers/EmployeeOvertimeExportController.php` | Eager load |
| 9 | `tests/Feature/*` | Uji baru + perbarui uji lama yang disebut |

---

## Tahap 1: Baseline dan pemeriksaan (hanya membaca, tanpa mengubah file)

```bash
git status --short            # harus bersih; bila tidak, BERHENTI dan laporkan
git branch --show-current     # harus fitur/tombol-koreksi-absensi
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/OvertimeWorkflowTest.php tests/Feature/EmployeeWorkflowPagesTest.php tests/Feature/Admin/PengajuanExportTest.php tests/Feature/ExportSuiteEnhancementsTest.php tests/Feature/AttendanceXlsxExportTest.php
```
Catat uji yang **sudah merah sebelum kamu mulai** (baseline). Uji yang merah di baseline bukan tanggung jawabmu, tetapi laporkan.

Jawab pertanyaan ini dari kode (desain bagian 9), simpan di catatanmu untuk laporan akhir:
1. Di mana semua `OvertimeRequest` untuk export dibangun? `grep -rn "OvertimeRequest::query()" app/Http/Controllers app/Services/Reporting app/Exports`. Titik pasti: `AdminPengajuanExportController::exportLembur`, `EmployeeOvertimeExportController`, `AttendanceReportSupplementarySheets`, `AttendanceReportBuilder`, `ProjectTimesheetReportBuilder`.
2. `grep -rn "AttendanceCorrectionExport::workbook" app` (semua pemanggil).
3. `grep -rn "ApproveAttendanceCorrection" app tests` (pemanggil; **bila ada `new ApproveAttendanceCorrection`**, ganti jadi `app(ApproveAttendanceCorrection::class)` di Tahap 4).
4. `grep -rn "koreksi-absensi.create\|Jenis event\|Kosongkan untuk Clock Out" tests e2e resources` (uji/teks yang bergantung pada form lama).
5. `grep -n "label" app/Enums/OvertimeFinalizationSource.php` (ada `label()` atau tidak).
6. Konfirmasi `AttendanceCorrectedNotification` tidak memakai label jenis event (benar: ia hanya memakai `attendance_date` dan `reason`), jadi **tidak diubah** di Bagian 1.

Tidak ada commit di tahap ini.

---

## Tahap 2: `AttendanceSessionTimeline`

File: `app/Support/Attendance/AttendanceSessionTimeline.php`.

**2a.** Tambah method publik baru `assertOvertimeStart` (letakkan tepat setelah `assertClockOut`, sebelum `sessionsFor`):

```php
    /**
     * Pastikan Mulai lembur berada di antara Clock In dan Clock Out sesi yang sama.
     */
    public function assertOvertimeStart(AttendanceRecord $anchor, CarbonInterface $correctedAt): void
    {
        abort_if(
            $correctedAt->lte($this->effectiveTimestamp($anchor)),
            422,
            'Waktu Mulai lembur harus lebih akhir daripada Clock In pada sesi yang sama.'
        );

        $clockOut = $this->firstClockOut($anchor);
        abort_if(
            $clockOut && $correctedAt->gte($clockOut),
            422,
            'Waktu Mulai lembur harus lebih awal daripada Clock Out pada sesi yang sama.'
        );
    }
```

**2b.** Tambah helper privat (letakkan tepat setelah `firstClockOut`):

```php
    private function firstOvertimeStart(AttendanceRecord $anchor): ?CarbonInterface
    {
        $event = $anchor->sessionEvents()
            ->where('type', AttendanceType::OvertimeStart)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $record): int => $this->effectiveTimestamp($record)->getTimestamp())
            ->first();

        return $event ? $this->effectiveTimestamp($event) : null;
    }
```

**2c.** Di `assertClockIn`, **tepat sebelum** blok `abort_if($nextSession && $ownClockOut === null, ...)`, sisipkan:

```php
        $overtimeStart = $this->firstOvertimeStart($anchor);
        abort_if(
            $overtimeStart && $correctedAt->gte($overtimeStart),
            422,
            'Waktu Clock In harus lebih awal daripada Mulai lembur pada sesi yang sama.'
        );
```

**2d.** Di `assertClockOut`, **tepat setelah** `abort_if($correctedAt->lte($anchorStart), ...)` yang pertama, sisipkan:

```php
        $overtimeStart = $this->firstOvertimeStart($anchor);
        abort_if(
            $overtimeStart && $correctedAt->lte($overtimeStart),
            422,
            'Waktu Clock Out harus lebih akhir daripada Mulai lembur pada sesi yang sama.'
        );
```

**Verifikasi:** `php -l app/Support/Attendance/AttendanceSessionTimeline.php` lalu `vendor/bin/pint --dirty --format agent` lalu `php artisan test --compact tests/Feature/AttendanceTimestampCorrectionTest.php` (harus tetap hijau seperti baseline).
Commit: `feat(koreksi): validasi urutan Clock In < Mulai lembur < Clock Out`.

---

## Tahap 3: Service efek samping (file baru)

Buat: `php artisan make:class Services/Attendance/AttendanceCorrectionSideEffects --no-interaction`, lalu **ganti seluruh isinya** dengan:

```php
<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;

/**
 * Efek samping pasca-persetujuan koreksi absensi. Dipakai bersama oleh
 * ApproveAttendanceCorrection dan AdminDailyAttendanceController::correctTimestamp.
 * Wajib dipanggil di dalam DB::transaction milik pemanggil.
 */
class AttendanceCorrectionSideEffects
{
    public function __construct(private readonly AttendanceFindingDetector $findingDetector) {}

    /**
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function emptySummary(): array
    {
        return [
            'overtime_linked' => false,
            'finding_closed' => false,
            'session_date_moved' => false,
            'overtime_refinalized' => false,
        ];
    }

    /**
     * Setelah Clock Out dibuat melalui koreksi "lupa pulang": tautkan lembur sesi itu
     * dan tutup temuan sesi terbuka. Meniru RecordAttendance saat Clock Out normal.
     *
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function afterClockOutCreated(AttendanceRecord $anchor, AttendanceRecord $clockOut, AttendanceCorrection $correction, ?int $actorId): array
    {
        $summary = $this->emptySummary();

        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchor->id)
            ->whereNull('clock_out_record_id')
            ->lockForUpdate()
            ->first();

        if ($overtime !== null && $overtime->state !== OvertimeState::Cancelled) {
            $old = ['state' => $overtime->state->value, 'clock_out_record_id' => null];

            if ($overtime->start_record_id !== null) {
                $state = $overtime->approval_status === OvertimeApprovalStatus::Rejected
                    ? OvertimeState::NeedsReview
                    : OvertimeState::Completed;
                $completedAt = now();
            } else {
                $state = OvertimeState::NeedsReview;
                $completedAt = $overtime->completed_at;
            }

            $overtime->update([
                'state' => $state,
                'clock_out_record_id' => $clockOut->id,
                'completed_at' => $completedAt,
            ]);

            AuditLog::record(
                auditable: $overtime,
                action: 'overtime.linked_after_correction',
                oldValues: $old,
                newValues: [
                    'state' => $overtime->state->value,
                    'clock_out_record_id' => $clockOut->id,
                    'attendance_correction_id' => $correction->id,
                ],
                userId: $actorId,
            );

            $summary['overtime_linked'] = true;
        }

        $summary['finding_closed'] = $this->findingDetector->closeForSession(
            $anchor,
            'Sesi ditutup melalui koreksi absensi #'.$correction->id,
        );

        return $summary;
    }

    /**
     * Setelah koreksi waktu pada event yang sudah ada berstatus Approved (status harus
     * sudah tersimpan sebelum method ini dipanggil, supaya jam efektif terbaca benar).
     *
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function afterTimestampCorrected(AttendanceRecord $target, AttendanceCorrection $correction, ?int $actorId): array
    {
        $summary = $this->emptySummary();

        $fresh = AttendanceRecord::query()->with('approvedCorrection')->findOrFail($target->id);
        $anchorId = $fresh->session_anchor_id ?? ($fresh->type === AttendanceType::ClockIn ? $fresh->id : null);

        if ($anchorId === null) {
            return $summary;
        }

        if ($fresh->type === AttendanceType::ClockIn) {
            $summary['session_date_moved'] = $this->moveOvertimeSessionDate($anchorId, $fresh->effectiveAttendanceDate(), $correction, $actorId);

            return $summary;
        }

        $summary['overtime_refinalized'] = $this->refinalizeActualOvertime($fresh, $correction, $actorId);

        return $summary;
    }

    private function moveOvertimeSessionDate(int $anchorId, string $newDate, AttendanceCorrection $correction, ?int $actorId): bool
    {
        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchorId)
            ->lockForUpdate()
            ->first();

        $oldDate = $overtime?->session_date?->toDateString();

        if ($overtime === null || $oldDate === $newDate) {
            return false;
        }

        $overtime->update(['session_date' => $newDate]);

        AuditLog::record(
            auditable: $overtime,
            action: 'overtime.session_date_moved',
            oldValues: ['session_date' => $oldDate],
            newValues: ['session_date' => $newDate, 'attendance_correction_id' => $correction->id],
            userId: $actorId,
        );

        return true;
    }

    private function refinalizeActualOvertime(AttendanceRecord $target, AttendanceCorrection $correction, ?int $actorId): bool
    {
        $overtime = OvertimeRequest::query()
            ->where(fn ($query) => $query
                ->where('start_record_id', $target->id)
                ->orWhere('clock_out_record_id', $target->id))
            ->whereNotNull('finalized_at')
            ->where('finalization_source', OvertimeFinalizationSource::Actual->value)
            ->with(['startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->lockForUpdate()
            ->first();

        if ($overtime === null || $overtime->startRecord === null || $overtime->clockOutRecord === null) {
            return false;
        }

        $newStart = $overtime->startRecord->effectiveRecordedAt()->copy();
        $newEnd = $overtime->clockOutRecord->effectiveRecordedAt()->copy();

        abort_unless(
            $newEnd->gt($newStart),
            422,
            'Koreksi ditolak karena jam lembur final menjadi tidak valid (waktu selesai tidak setelah waktu mulai).'
        );

        $old = [
            'final_start_at' => $overtime->final_start_at?->toISOString(),
            'final_end_at' => $overtime->final_end_at?->toISOString(),
            'finalized_by' => $overtime->finalized_by,
        ];

        $overtime->update([
            'final_start_at' => $newStart,
            'final_end_at' => $newEnd,
            'finalized_by' => $actorId,
            'finalized_at' => now(),
            'finalization_reason' => 'Dihitung ulang karena koreksi absensi #'.$correction->id,
        ]);

        AuditLog::record(
            auditable: $overtime,
            action: 'overtime.refinalized_after_correction',
            oldValues: $old,
            newValues: [
                'final_start_at' => $overtime->final_start_at->toISOString(),
                'final_end_at' => $overtime->final_end_at->toISOString(),
                'finalized_by' => $actorId,
                'attendance_correction_id' => $correction->id,
            ],
            userId: $actorId,
        );

        return true;
    }
}
```
Bila `make:class` menaruh file di path lain, pindahkan ke `app/Services/Attendance/AttendanceCorrectionSideEffects.php`.

**Verifikasi:** `php -l app/Services/Attendance/AttendanceCorrectionSideEffects.php`; `vendor/bin/pint --dirty --format agent`; `php artisan test --compact tests/Feature/OvertimeWorkflowTest.php` (hijau seperti baseline).
Commit: `feat(koreksi): service efek samping koreksi absensi`.

---

## Tahap 4: `ApproveAttendanceCorrection` dan `decide()`

**4a.** Ganti **seluruh isi** `app/Actions/Attendance/ApproveAttendanceCorrection.php` dengan:

```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use App\Support\Attendance\AttendanceSessionTimeline;
use Illuminate\Support\Facades\DB;

class ApproveAttendanceCorrection
{
    public function __construct(private readonly AttendanceCorrectionSideEffects $sideEffects) {}

    /**
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function handle(AttendanceCorrection $correction, User $reviewer, string $decision, ?string $reviewNote = null): array
    {
        return DB::transaction(function () use ($correction, $reviewer, $decision, $reviewNote): array {
            $employee = Employee::query()->whereKey($correction->employee_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::query()->whereKey($correction->id)->lockForUpdate()->firstOrFail();

            abort_if($employee->user_id === $reviewer->id, 403, 'Anda tidak dapat memproses koreksi absensi milik sendiri.');
            abort_unless($locked->status === AttendanceCorrectionStatus::Pending, 422, 'Permohonan koreksi sudah diproses.');
            abort_unless(in_array($decision, [AttendanceCorrectionStatus::Approved->value, AttendanceCorrectionStatus::Rejected->value], true), 422, 'Keputusan koreksi tidak valid.');

            $old = [
                'status' => $locked->status,
                'review_note' => $locked->review_note,
                'attendance_record_id' => $locked->attendance_record_id,
            ];

            $anchorId = $locked->session_anchor_id;
            $anchor = null;
            $generatedClockOut = null;
            $targetRecord = null;

            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                if ($anchorId === null && $locked->attendance_record_id !== null) {
                    $targetRecord = AttendanceRecord::query()
                        ->whereKey($locked->attendance_record_id)
                        ->where('employee_id', $locked->employee_id)
                        ->firstOrFail();
                    $anchorId = $targetRecord->session_anchor_id
                        ?? ($targetRecord->type === AttendanceType::ClockIn ? $targetRecord->id : null);
                    $targetRecord = null;
                }

                abort_if($anchorId === null, 422, 'Permohonan tidak memiliki anchor sesi yang dapat diverifikasi.');

                $anchor = AttendanceRecord::query()
                    ->whereKey($anchorId)
                    ->where('employee_id', $locked->employee_id)
                    ->where('type', AttendanceType::ClockIn)
                    ->whereColumn('session_anchor_id', 'id')
                    ->with('approvedCorrection')
                    ->lockForUpdate()
                    ->firstOrFail();

                $requestedAt = $locked->requested_recorded_at;
                $timeline = new AttendanceSessionTimeline;
                $requestedLocal = $requestedAt->copy()->setTimezone($anchor->timezone);
                abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

                if ($locked->requested_type === AttendanceType::ClockIn) {
                    abort_unless($locked->attendance_record_id === $anchor->id, 422, 'Koreksi Clock In harus merujuk pada anchor sesi.');
                    $conflict = AttendanceRecord::query()
                        ->where('employee_id', $locked->employee_id)
                        ->where('type', AttendanceType::ClockIn)
                        ->where('id', '!=', $anchor->id)
                        ->with('approvedCorrection')
                        ->get()
                        ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $requestedLocal->toDateString());
                    abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');

                    $timeline->assertClockIn($anchor, $requestedAt);
                    $targetRecord = $anchor;
                } elseif ($locked->requested_type === AttendanceType::ClockOut) {
                    $timeline->assertClockOut($anchor, $requestedAt);

                    if ($locked->attendance_record_id !== null) {
                        $record = AttendanceRecord::query()
                            ->whereKey($locked->attendance_record_id)
                            ->where('employee_id', $locked->employee_id)
                            ->where('type', AttendanceType::ClockOut)
                            ->where('session_anchor_id', $anchor->id)
                            ->with('approvedCorrection')
                            ->lockForUpdate()
                            ->firstOrFail();

                        $otherOut = $anchor->sessionEvents()
                            ->where('type', AttendanceType::ClockOut)
                            ->where('id', '!=', $record->id)
                            ->exists();
                        abort_if($otherOut, 422, 'Sesi sudah memiliki event Clock Out lain.');
                        $targetRecord = $record;
                    } else {
                        abort_if($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists(), 422, 'Sesi sudah memiliki Clock Out.');
                        $generatedClockOut = AttendanceRecord::create([
                            'employee_id' => $locked->employee_id,
                            'session_anchor_id' => $anchor->id,
                            'attendance_correction_id' => $locked->id,
                            'source' => AttendanceRecordSource::Correction,
                            'type' => AttendanceType::ClockOut,
                            'work_type' => $anchor->work_type,
                            'location_id' => $anchor->location_id,
                            'project_id' => $anchor->project_id,
                            ...$anchor->only([
                                'client_code_snapshot', 'client_name_snapshot',
                                'project_code_snapshot', 'project_name_snapshot',
                                'location_name_snapshot', 'snapshot_source',
                            ]),
                            'recorded_at' => $requestedAt,
                            'timezone' => $anchor->timezone,
                            'attendance_date' => $anchor->effectiveAttendanceDate(),
                            'location_status' => GeoLocationStatus::Unavailable,
                            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$locked->id,
                        ]);
                    }
                } elseif ($locked->requested_type === AttendanceType::OvertimeStart) {
                    abort_if($locked->attendance_record_id === null, 422, 'Koreksi Mulai lembur harus merujuk pada event Mulai lembur yang sudah tercatat.');
                    $timeline->assertOvertimeStart($anchor, $requestedAt);

                    $targetRecord = AttendanceRecord::query()
                        ->whereKey($locked->attendance_record_id)
                        ->where('employee_id', $locked->employee_id)
                        ->where('type', AttendanceType::OvertimeStart)
                        ->where('session_anchor_id', $anchor->id)
                        ->with('approvedCorrection')
                        ->lockForUpdate()
                        ->firstOrFail();
                } else {
                    abort(422, 'Jenis koreksi absensi tidak didukung.');
                }
            }

            $locked->update([
                'session_anchor_id' => $anchorId,
                'status' => AttendanceCorrectionStatus::from($decision),
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_seen_at' => null,
            ]);

            // Efek samping dihitung SETELAH status Approved tersimpan agar jam efektif terbaca benar.
            $summary = $this->sideEffects->emptySummary();
            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                if ($generatedClockOut !== null) {
                    $summary = $this->sideEffects->afterClockOutCreated($anchor, $generatedClockOut, $locked, $reviewer->id);
                } elseif ($targetRecord !== null) {
                    $summary = $this->sideEffects->afterTimestampCorrected($targetRecord, $locked, $reviewer->id);
                }
            }

            $employee->user?->notify(new AttendanceCorrectedNotification($locked));

            AuditLog::record(
                auditable: $locked,
                action: 'attendance_correction.'.$decision,
                oldValues: $old,
                newValues: [
                    'status' => $locked->status,
                    'review_note' => $locked->review_note,
                    'reviewed_by' => $locked->reviewed_by,
                    'session_anchor_id' => $locked->session_anchor_id,
                    'generated_clock_out' => $generatedClockOut !== null,
                    'side_effects' => $summary,
                ],
                userId: $reviewer->id,
            );

            return $summary;
        });
    }
}
```
Catatan: blok awal `if ($anchorId === null && ...)` memakai `$targetRecord` hanya sementara untuk mencari anchor lalu mengosongkannya; itu disengaja. Jangan "disederhanakan".

**4b.** `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php`, method `decide()`: ganti blok dari `$approveCorrection->handle(` sampai `->with('status', 'Keputusan koreksi absensi berhasil disimpan.');` dengan:

```php
        $summary = $approveCorrection->handle(
            correction: $attendanceCorrection,
            reviewer: $request->user(),
            decision: $data['decision'],
            reviewNote: $data['review_note'] ?? null,
        );

        $message = 'Keputusan koreksi absensi berhasil disimpan.';
        if ($summary['overtime_linked']) {
            $message .= ' Pengajuan lembur pada sesi ini ikut ditautkan ke Clock Out.';
        }
        if ($summary['finding_closed']) {
            $message .= ' Temuan sesi terbuka ditutup otomatis.';
        }
        if ($summary['session_date_moved']) {
            $message .= ' Tanggal sesi pada pengajuan lembur dipindahkan mengikuti koreksi.';
        }
        if ($summary['overtime_refinalized']) {
            $message .= ' Jam final lembur dihitung ulang mengikuti koreksi ini.';
        }

        return redirect()->route('admin.koreksi-absensi.show', $attendanceCorrection)
            ->with('status', $message);
```

**4c.** Halaman detail lembur: cari view yang menampilkan `finalization_reason` (`grep -rn "finalization_reason" resources/views`). Bila alasan finalisasi sudah tampil, **tidak ada perubahan** (teksnya sudah "Dihitung ulang karena koreksi absensi #id"). Bila tidak tampil sama sekali di halaman detail lembur admin, **laporkan** dan jangan mengubah view.

**Verifikasi:** `php -l` kedua file; pint; `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/Admin` (hijau seperti baseline).
Commit: `feat(koreksi): persetujuan mendukung Mulai lembur dan efek samping lembur/temuan`.

---
