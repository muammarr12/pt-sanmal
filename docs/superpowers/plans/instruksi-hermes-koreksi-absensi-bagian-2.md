# Instruksi untuk Hermes: Koreksi Absensi Utuh, Bagian 2 (jenis baru, dengan migrasi)

Desain sumber: `desain-koreksi-absensi.md` (rujukan: bagian 4, 7, 11). Dokumen ini hanya mengerjakan **Bagian 2 desain (bagian 7)**.
**Prasyarat keras: Bagian 1 (`instruksi-hermes-koreksi-absensi-bagian-1.md`) sudah selesai, sudah dicommit, dan hijau.** Bila tidak, BERHENTI dan laporkan.

Repo: `muammarr12/pt-sanmal`, branch `fitur/tombol-koreksi-absensi`. Laravel (PHP 8.5), Blade, Livewire, Flux, komponen `x-ui.*`, Pest.
Teks UI Indonesia, selalu dibungkus `__()`. Istilah mengikuti `GLOSSARY.md`.

---

## 0. Aturan kerja (WAJIB dibaca dulu)

1. **Jangan buka browser, jangan ambil screenshot, jangan menebak tampilan.** Verifikasi hanya lewat perintah di tiap tahap.
2. Kerjakan **berurutan, Tahap 1 sampai 13**. Satu tahap = satu commit lokal. Jangan push, jangan buka PR.
3. Setelah tiap tahap jalankan verifikasinya. Bila gagal, perbaiki **maksimal 2 kali**. Bila masih gagal: **BERHENTI dan laporkan** (pesan error lengkap, file, baris, tahap). Jangan improvisasi.
4. Ubah **hanya** file yang disebut di tahap itu. Jangan merapikan atau refactor hal lain. Jangan ubah `routes/web.php` (rute `koreksi-absensi.*` sudah cukup), `composer.json`, `package.json`. Jangan tambah dependensi, folder dasar baru, atau file dokumentasi. **Jangan ubah** `RecordAttendance`, `ConfirmOvertimeStart`, `CreateOvertimeRequest` (alur absen normal).
5. Bila instruksi bertentangan dengan kode nyata (nama/kolom/path tidak ada, teks CARI tidak cocok persis), **berhenti dan laporkan**. Jangan menebak.
6. Edit "CARI → GANTI": teks CARI harus cocok persis dan muncul **tepat sekali** (`grep -c`).
7. Aturan proyek (`AGENTS.md`): uji **Pest** dengan `php artisan test --compact <path>`; setelah mengubah PHP jalankan `vendor/bin/pint --dirty --format agent`; file baru lewat `php artisan make:... --no-interaction`; kurung kurawal wajib; tipe parameter/return wajib; enum key TitleCase; PHPDoc bukan komentar inline; route bernama. **Full suite hanya sekali, di Tahap 13.**
8. **Factory**: hanya `UserFactory` yang ada. Model lain dibuat dengan `Model::create([...])`. **Helper fungsi di file uji bersifat global dan hanya ada bila file-nya dimuat**: di file uji baru, definisikan helper sendiri berawalan nama unik; jangan memanggil helper dari file uji lain.
9. Karakter format tanggal di source PHP ditulis persis `'!Y-m-d\\TH:i'` dan `'date_format:Y-m-d\\TH:i'` (dua backslash), sama dengan kode yang sudah ada.

### Invarian yang tidak boleh dilanggar (anti-sasaran desain)
- `attendance_records.recorded_at` event asli tidak pernah diubah.
- Admin hanya **setuju atau tolak** persis seperti yang diajukan. Tidak ada input jam/lokasi di layar persetujuan.
- Event hasil koreksi: selfie/GPS kosong, `location_status = Unavailable`, `source = Correction`, `attendance_correction_id` terisi. Tidak tampil seolah bukti langsung.
- Hari yang terkoreksi **tidak boleh** menjadi "Perlu ditinjau" hanya karena event hasil koreksi tidak punya GPS (Tahap 5).

### Keputusan terbuka (desain bagian 10), asumsi dokumen ini
Bagian 2 dokumen Hermes lama (`instruksi-hermes-tombol-koreksi-absensi.md`: `ValidationFromAbort`, lampiran 2 MB + kompresi, catatan penolakan wajib, `abort(422)` → pesan form) **TIDAK dikerjakan dan TIDAK diserap**. Lampiran tetap opsional dan batasnya tetap 1 MB. Pola `abort_if(..., 422, ...)` yang ada dipertahankan. Satu-satunya irisan: teks notifikasi per keputusan (Tahap 10), memakai judul yang sama dengan rencana lama agar tidak bentrok.

---

## 1. Perilaku target

| Jenis (`kind`) | Arti | Efek persetujuan |
|---|---|---|
| `time_correction` | Koreksi jam event yang sudah ada (Bagian 1) | Jam efektif berubah + efek samping |
| `forgot_clock_out` | Lupa absen pulang | Dibuat Clock Out (sumber Koreksi) + efek samping (Bagian 1) |
| `forgot_full_day` | Lupa absen satu hari | Dibuat Clock In + Clock Out (sumber Koreksi) |
| `forgot_overtime_start` | Lupa mulai lembur | Dibuat event Mulai lembur; pengajuan lembur dibuat/dilengkapi lalu difinalisasi sumber Actual |

Aturan lupa absen satu hari (desain bagian 4): jam pulang setelah jam masuk dan maksimal 24 jam sesudahnya; tidak di masa depan; tanggal tidak sebelum `employees.joined_at`; hari itu belum punya Clock In; tidak bertumpuk dengan sesi lain; satu pengajuan menunggu per pegawai per tanggal; **tanggal dengan cuti/izin Disetujui ditolak** (cuti Menunggu tidak memblokir); koreksi status harian admin **tidak** memblokir (admin hanya diberi peringatan). Semua aturan dicek ulang saat persetujuan.

Aturan lupa mulai lembur: sesi sudah punya Clock Out, belum punya event Mulai lembur, jam mulai di antara jam masuk dan jam pulang. Pengajuan lembur sesi itu boleh belum ada, atau ada dengan `start_record_id` kosong, belum difinalisasi, persetujuan Pending/Approved, status Scheduled/AwaitingPhoto/NeedsReview.

---

## 2. Peta file

| Tahap | File | Perubahan |
|---|---|---|
| 2 | `database/migrations/<baru>_add_kind_and_request_details_to_attendance_corrections_table.php` | **Baru** |
| 2 | `app/Enums/AttendanceCorrectionKind.php` | **Baru** |
| 2 | `app/Enums/TimezoneSource.php`, `app/Enums/SnapshotSource.php` | Tambah case `Correction` |
| 2 | `app/Models/AttendanceCorrection.php` | Fillable, casts, relasi |
| 2 | `app/Http/Controllers/AttendanceCorrectionController.php` | Set `kind` (minimal) |
| 3 | `app/Actions/Attendance/ApproveAttendanceCorrection.php` + `AttendanceCorrectionHandler`, `AttendanceCorrectionOutcome`, `ResolvesCorrectionAnchor`, `ApproveTimeCorrection`, `ApproveForgotClockOut` | Refaktor murni |
| 4 | `app/Support/Attendance/ForgottenAttendanceRules.php` (baru), `AttendanceSessionTimeline.php` | Aturan + `overlapsExistingSession` |
| 5 | `app/Actions/Attendance/ApproveForgotFullDay.php` (baru), `app/Services/Attendance/DailyAttendanceStatusService.php` | Handler + perbaikan GPS |
| 6 | `app/Actions/Attendance/ApproveForgotOvertimeStart.php` (baru), `AttendanceCorrectionSideEffects.php`, `AdminAttendanceCorrectionController.php` | Handler + kunci ringkasan baru |
| 7 | `AttendanceCorrectionController.php`, `resources/views/pages/employee/koreksi-absensi/create.blade.php` | `store()`/`create()`/form per jenis |
| 8 | `app/Http/Controllers/AttendanceHistoryController.php`, `resources/views/pages/employee/riwayat-absensi/index.blade.php` | Pintu masuk |
| 9 | `AdminAttendanceCorrectionController.php` (`show`), `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php`, `resources/views/livewire/admin/pengajuan/index.blade.php`, halaman Permohonan pegawai | Tampilan per jenis |
| 10 | `app/Notifications/AttendanceCorrectedNotification.php`, `AdminDailyAttendanceController.php` | Teks per jenis |
| 11 | `app/Exports/AttendanceCorrectionExport.php`, `AdminPengajuanExportController.php` | Kolom baru |
| 12 | `tests/Feature/*`, `tests/Unit/DailyAttendanceStatusServiceTest.php` | Uji |

---

## Tahap 1: Baseline dan pemeriksaan (hanya membaca)

```bash
git status --short            # harus bersih
git branch --show-current     # fitur/tombol-koreksi-absensi
grep -c "assertOvertimeStart" app/Support/Attendance/AttendanceSessionTimeline.php   # harus >= 1 (Bagian 1 terpasang)
ls app/Services/Attendance/AttendanceCorrectionSideEffects.php app/Console/Commands/RepairCorrectedAttendanceSessions.php
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/OvertimeWorkflowTest.php tests/Feature/EmployeeWorkflowPagesTest.php tests/Feature/Admin tests/Unit/DailyAttendanceStatusServiceTest.php
```
Catat uji yang merah sebelum mulai (baseline).

Pemeriksaan tambahan (jawaban masuk laporan akhir):
1. Baca `GLOSSARY.md`. Bila istilah UI di dokumen ini ("Lupa absen satu hari", "Lupa mulai lembur", "Mulai lembur") bertentangan dengan glosarium, **laporkan**, jangan ganti sendiri.
2. `grep -rn "TimezoneSource::\|SnapshotSource::" app resources tests` dan cari `match` yang tidak punya `default` (akan melempar `UnhandledMatchError` saat case baru ditambah). Kolom `timezone_source`/`snapshot_source` bertipe string(30), jadi **tidak perlu migrasi** untuk case baru.
3. `grep -rn "generatedAttendanceRecord" app resources tests` (pemakai relasi lama).
4. `grep -rn "AttendanceCorrection::create(" tests` (ada 16 pemanggilan; Tahap 2 perlu tahu mana yang membuat koreksi tanpa `attendance_record_id`).
5. Halaman Permohonan pegawai (daftar koreksi milik pegawai): `grep -rln "AttendanceCorrection\|attendanceCorrections" app resources | grep -vi admin`. Catat file view-nya untuk Tahap 9.
6. Baca `RecordAttendance::resolveTarget` (private?) untuk memahami bagaimana `location_id`/`project_id` ditentukan untuk Kantor vs Onsite. **Jangan mengubah `RecordAttendance`.**

Tidak ada commit di tahap ini.

---

## Tahap 2: Migrasi, enum, model, dan `kind` pada `store()`

**2a. Migrasi.** Pastikan tabel `locations` dan `projects` ada (ada). Lalu:
`php artisan make:migration add_kind_and_request_details_to_attendance_corrections_table --table=attendance_corrections --no-interaction`
Ganti isi method `up()` dan `down()` (tambahkan `use Illuminate\Support\Facades\DB;`):

```php
    public function up(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table): void {
            $table->string('kind', 30)->default('time_correction')->index();
            $table->timestamp('requested_clock_out_at')->nullable();
            $table->string('work_type', 20)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->string('timezone', 50)->nullable();
        });

        DB::table('attendance_corrections')
            ->whereNull('attendance_record_id')
            ->update(['kind' => 'forgot_clock_out']);
    }

    public function down(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['project_id']);
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'requested_clock_out_at', 'work_type', 'location_id', 'project_id', 'timezone']);
        });
    }
```
**Jangan mengubah migrasi lama.**

**2b. Enum baru.** `php artisan make:enum AttendanceCorrectionKind --string --no-interaction` (bila `make:enum` tidak ada: `make:class` lalu ubah jadi enum). Isi:

```php
<?php

namespace App\Enums;

enum AttendanceCorrectionKind: string
{
    case TimeCorrection = 'time_correction';
    case ForgotClockOut = 'forgot_clock_out';
    case ForgotFullDay = 'forgot_full_day';
    case ForgotOvertimeStart = 'forgot_overtime_start';

    public function label(): string
    {
        return match ($this) {
            self::TimeCorrection => 'Koreksi waktu event',
            self::ForgotClockOut => 'Lupa absen pulang',
            self::ForgotFullDay => 'Lupa absen satu hari',
            self::ForgotOvertimeStart => 'Lupa mulai lembur',
        };
    }
}
```

**2c. Case baru.** `TimezoneSource.php`: tambah `case Correction = 'correction';` dan arm `self::Correction => 'Koreksi absensi',` di `label()`. `SnapshotSource.php`: tambah `case Correction = 'correction';` dan arm `self::Correction => 'Koreksi absensi',`. Tangani setiap `match` lain yang ditemukan di Tahap 1 no. 2 (tambahkan arm `Correction`), tanpa mengubah arm lain.

**2d. Model `app/Models/AttendanceCorrection.php`.**
- Tambah `use App\Enums\AttendanceCorrectionKind;`, `use App\Enums\WorkType;`, `use Illuminate\Database\Eloquent\Relations\HasMany;`.
- `$fillable`: tambah `'kind'`, `'requested_clock_out_at'`, `'work_type'`, `'location_id'`, `'project_id'`, `'timezone'`.
- `casts()`: tambah `'kind' => AttendanceCorrectionKind::class,`, `'requested_clock_out_at' => 'datetime',`, `'work_type' => WorkType::class,`.
- PHPDoc kelas: tambah `@property AttendanceCorrectionKind $kind`, `@property WorkType|null $work_type`, `@property \Illuminate\Support\Carbon|null $requested_clock_out_at`, `@property string|null $timezone`.
- Relasi baru (setelah `sessionAnchor()`):
```php
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function generatedAttendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'attendance_correction_id');
    }
```
- Relasi lama `generatedAttendanceRecord()` (hasOne): **ubah semua pemakainya dulu** (hasil `grep` Tahap 1 no. 3): di `AdminAttendanceCorrectionController::show` ganti `'generatedAttendanceRecord'` menjadi `'generatedAttendanceRecords'`; di `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php` baris yang memakai `$correction->generatedAttendanceRecord` ganti memakai `$correction->generatedAttendanceRecords->first()` (simpan dalam variabel `@php $generated = $correction->generatedAttendanceRecords->first(); @endphp` lalu `@if ($generated)` dan `$generated->id`, `$generated->effectiveRecordedAtLocal()`). Setelah tidak ada pemakai tersisa (`grep` kosong), **hapus** method `generatedAttendanceRecord()` dan `use ...HasOne;` bila tidak dipakai lagi.

**2e. `store()` minimal.** Di `AttendanceCorrectionController`: tambah `use App\Enums\AttendanceCorrectionKind;`.
CARI (tepat sekali): `'requested_type' => AttendanceType::from($data['requested_type']),`
GANTI:
```php
                    'kind' => $record !== null ? AttendanceCorrectionKind::TimeCorrection : AttendanceCorrectionKind::ForgotClockOut,
                    'requested_type' => AttendanceType::from($data['requested_type']),
```

**2f. Uji lama yang membuat koreksi langsung via model.** Untuk setiap pemanggilan `AttendanceCorrection::create(` di `tests/` yang **tidak punya** `attendance_record_id` (koreksi lupa pulang), tambahkan baris `'kind' => AttendanceCorrectionKind::ForgotClockOut,` (dan `use App\Enums\AttendanceCorrectionKind;` di file itu). **Jangan ubah hal lain** di uji tersebut.

**Verifikasi:**
```bash
php artisan migrate:fresh --env=testing --no-interaction 2>&1 | tail -3   # bila gagal karena env, lewati dan lanjut ke uji
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/Admin
```
Semua harus sama dengan baseline. Commit: `feat(koreksi): kolom kind dan detail pengajuan, enum jenis, case Correction`.

---

## Tahap 3: Refaktor murni `ApproveAttendanceCorrection` menjadi handler per jenis

**Tujuan: tidak ada perubahan perilaku.** Semua uji harus tetap persis seperti di akhir Tahap 2.

Buat lima file di `app/Actions/Attendance/` (pakai `make:class` lalu ganti isi; path persis seperti di bawah).

**`AttendanceCorrectionHandler.php`** (interface; ubah `class` menjadi `interface`):
```php
<?php

namespace App\Actions\Attendance;

use App\Models\AttendanceCorrection;
use App\Models\User;

interface AttendanceCorrectionHandler
{
    /**
     * Validasi ulang dan terapkan efek persetujuan. Dipanggil di dalam transaksi,
     * saat koreksi sudah dikunci dan statusnya belum diubah.
     */
    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome;
}
```

**`AttendanceCorrectionOutcome.php`:**
```php
<?php

namespace App\Actions\Attendance;

use App\Models\AttendanceRecord;

final class AttendanceCorrectionOutcome
{
    /**
     * @param  array<string, bool>|null  $summary  Ringkasan efek samping yang sudah dihitung handler sendiri.
     */
    public function __construct(
        public readonly ?AttendanceRecord $anchor = null,
        public readonly ?AttendanceRecord $generatedClockOut = null,
        public readonly ?AttendanceRecord $targetRecord = null,
        public readonly ?array $summary = null,
    ) {}
}
```

**`ResolvesCorrectionAnchor.php`** (ubah `class` menjadi `trait`):
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;

trait ResolvesCorrectionAnchor
{
    protected function resolveAnchor(AttendanceCorrection $correction): AttendanceRecord
    {
        $anchorId = $correction->session_anchor_id;

        if ($anchorId === null && $correction->attendance_record_id !== null) {
            $target = AttendanceRecord::query()
                ->whereKey($correction->attendance_record_id)
                ->where('employee_id', $correction->employee_id)
                ->firstOrFail();
            $anchorId = $target->session_anchor_id
                ?? ($target->type === AttendanceType::ClockIn ? $target->id : null);
        }

        abort_if($anchorId === null, 422, 'Permohonan tidak memiliki anchor sesi yang dapat diverifikasi.');

        return AttendanceRecord::query()
            ->whereKey($anchorId)
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();
    }
}
```

**`ApproveTimeCorrection.php`:**
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Attendance\AttendanceSessionTimeline;
use Carbon\CarbonInterface;

class ApproveTimeCorrection implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $anchor = $this->resolveAnchor($correction);
        $requestedAt = $correction->requested_recorded_at;
        $timeline = new AttendanceSessionTimeline;
        abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

        $target = match ($correction->requested_type) {
            AttendanceType::ClockIn => $this->approveClockIn($correction, $anchor, $requestedAt, $timeline),
            AttendanceType::OvertimeStart => $this->approveOvertimeStart($correction, $anchor, $requestedAt, $timeline),
            AttendanceType::ClockOut => $this->approveClockOut($correction, $anchor, $requestedAt, $timeline),
        };

        return new AttendanceCorrectionOutcome(anchor: $anchor, targetRecord: $target);
    }

    private function approveClockIn(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_unless($correction->attendance_record_id === $anchor->id, 422, 'Koreksi Clock In harus merujuk pada anchor sesi.');

        $requestedLocal = $requestedAt->copy()->setTimezone($anchor->timezone);
        $conflict = AttendanceRecord::query()
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::ClockIn)
            ->where('id', '!=', $anchor->id)
            ->with('approvedCorrection')
            ->get()
            ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $requestedLocal->toDateString());
        abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');

        $timeline->assertClockIn($anchor, $requestedAt);

        return $anchor;
    }

    private function approveOvertimeStart(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_if($correction->attendance_record_id === null, 422, 'Koreksi Mulai lembur harus merujuk pada event Mulai lembur yang sudah tercatat.');
        $timeline->assertOvertimeStart($anchor, $requestedAt);

        return AttendanceRecord::query()
            ->whereKey($correction->attendance_record_id)
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::OvertimeStart)
            ->where('session_anchor_id', $anchor->id)
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function approveClockOut(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_if($correction->attendance_record_id === null, 422, 'Koreksi waktu event harus merujuk pada event Clock Out yang sudah tercatat.');
        $timeline->assertClockOut($anchor, $requestedAt);

        $record = AttendanceRecord::query()
            ->whereKey($correction->attendance_record_id)
            ->where('employee_id', $correction->employee_id)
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

        return $record;
    }
}
```

**`ApproveForgotClockOut.php`:**
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Attendance\AttendanceSessionTimeline;

class ApproveForgotClockOut implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $anchor = $this->resolveAnchor($correction);
        $requestedAt = $correction->requested_recorded_at;
        abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

        (new AttendanceSessionTimeline)->assertClockOut($anchor, $requestedAt);
        abort_if($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists(), 422, 'Sesi sudah memiliki Clock Out.');

        $clockOut = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => $anchor->id,
            'attendance_correction_id' => $correction->id,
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
            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        return new AttendanceCorrectionOutcome(anchor: $anchor, generatedClockOut: $clockOut);
    }
}
```

**Ganti seluruh isi `ApproveAttendanceCorrection.php`** dengan kerangka bersama:
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use Illuminate\Support\Facades\DB;

class ApproveAttendanceCorrection
{
    public function __construct(private readonly AttendanceCorrectionSideEffects $sideEffects) {}

    /**
     * @return array<string, bool>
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

            $outcome = null;
            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                $outcome = $this->handlerFor($locked->kind)->approve($locked, $reviewer);
            }

            $locked->update([
                'session_anchor_id' => $outcome?->anchor?->id ?? $locked->session_anchor_id,
                'status' => AttendanceCorrectionStatus::from($decision),
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_seen_at' => null,
            ]);

            // Efek samping dihitung SETELAH status Approved tersimpan agar jam efektif terbaca benar.
            $summary = $this->sideEffects->emptySummary();
            if ($outcome !== null) {
                if ($outcome->generatedClockOut !== null && $outcome->anchor !== null) {
                    $summary = $this->sideEffects->afterClockOutCreated($outcome->anchor, $outcome->generatedClockOut, $locked, $reviewer->id);
                } elseif ($outcome->targetRecord !== null) {
                    $summary = $this->sideEffects->afterTimestampCorrected($outcome->targetRecord, $locked, $reviewer->id);
                }
                $summary = array_merge($summary, $outcome->summary ?? []);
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
                    'generated_clock_out' => $outcome?->generatedClockOut !== null,
                    'side_effects' => $summary,
                ],
                userId: $reviewer->id,
            );

            return $summary;
        });
    }

    private function handlerFor(?AttendanceCorrectionKind $kind): AttendanceCorrectionHandler
    {
        return match ($kind) {
            AttendanceCorrectionKind::TimeCorrection => app(ApproveTimeCorrection::class),
            AttendanceCorrectionKind::ForgotClockOut => app(ApproveForgotClockOut::class),
            default => abort(422, 'Jenis koreksi absensi tidak didukung.'),
        };
    }
}
```
Tipe return `array<string, bool>` menggantikan array-shape lama; **perbarui** `@return` di `AdminAttendanceCorrectionController::decide` bila ada (tidak wajib).

**Verifikasi (harus identik dengan akhir Tahap 2):**
```bash
php -l app/Actions/Attendance/ApproveAttendanceCorrection.php
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/Admin
```
Bila ada uji yang berubah dari hijau ke merah, **jangan ubah uji**; perbaiki refaktor (atau berhenti dan laporkan). Commit: `refactor(koreksi): kerangka persetujuan bersama dengan handler per jenis`.

---

## Tahap 4: Aturan lupa absen (bersama form dan persetujuan) dan helper timeline

**4a. `AttendanceSessionTimeline`** (`app/Support/Attendance/AttendanceSessionTimeline.php`): dua edit.

1. CARI (tepat sekali):
```php
    private function sessionsFor(AttendanceRecord $anchor): array
    {
        return AttendanceRecord::query()
            ->where('employee_id', $anchor->employee_id)
```
GANTI:
```php
    private function sessionsFor(AttendanceRecord $anchor): array
    {
        return $this->sessionsForEmployee($anchor->employee_id);
    }

    /**
     * @return array<int, array{id: int, start: CarbonInterface, clock_out: ?CarbonInterface}>
     */
    private function sessionsForEmployee(int $employeeId): array
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employeeId)
```
2. Tambah method publik (tepat setelah `assertOvertimeStart`):
```php
    /**
     * Apakah rentang [start, end] bertumpuk dengan sesi lain milik pegawai.
     * Sesi yang masih terbuka dianggap berlangsung sampai sekarang.
     */
    public function overlapsExistingSession(int $employeeId, CarbonInterface $start, CarbonInterface $end): bool
    {
        return collect($this->sessionsForEmployee($employeeId))
            ->contains(function (array $session) use ($start, $end): bool {
                $sessionEnd = $session['clock_out'] ?? now();

                return $session['start']->lt($end) && $sessionEnd->gt($start);
            });
    }
```

**4b. `app/Support/Attendance/ForgottenAttendanceRules.php`** (file baru; `make:class Support/Attendance/ForgottenAttendanceRules`). Isi:

```php
<?php

namespace App\Support\Attendance;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Queries\Attendance\AttendanceSessionQuery;
use Carbon\CarbonInterface;

/**
 * Aturan "lupa absen" yang dipakai bersama oleh form pegawai (saat mengajukan)
 * dan handler persetujuan (saat memvalidasi ulang). Method *BlockReason mengembalikan
 * alasan penolakan atau null bila lolos; method assert* melempar HTTP 422.
 */
class ForgottenAttendanceRules
{
    public function __construct(
        private readonly AttendanceSessionQuery $sessions,
        private readonly AttendanceSessionTimeline $timeline,
    ) {}

    public function fullDayBlockReason(Employee $employee, CarbonInterface $clockIn, CarbonInterface $clockOut, string $timezone, ?int $ignoreCorrectionId = null): ?string
    {
        if ($clockOut->lte($clockIn)) {
            return 'Jam pulang harus setelah jam masuk.';
        }

        if ($clockOut->gt($clockIn->copy()->addDay())) {
            return 'Jam pulang paling lama 24 jam setelah jam masuk.';
        }

        if ($clockIn->isFuture() || $clockOut->isFuture()) {
            return 'Jam masuk dan jam pulang tidak boleh berada di masa depan.';
        }

        $date = $clockIn->copy()->setTimezone($timezone)->toDateString();

        if ($employee->joined_at !== null && $date < $employee->joined_at->toDateString()) {
            return 'Tanggal tidak boleh sebelum tanggal bergabung pegawai.';
        }

        if ($this->sessions->hasClockInOnDate($employee, $date)) {
            return 'Tanggal tersebut sudah memiliki catatan Clock In.';
        }

        $hasApprovedLeave = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
        if ($hasApprovedLeave) {
            return 'Tanggal tersebut sudah memiliki cuti atau izin yang disetujui.';
        }

        if ($this->timeline->overlapsExistingSession($employee->id, $clockIn, $clockOut)) {
            return 'Rentang waktu bertumpuk dengan sesi absensi lain.';
        }

        $hasPending = AttendanceCorrection::query()
            ->where('employee_id', $employee->id)
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->where('kind', AttendanceCorrectionKind::ForgotFullDay)
            ->whereDate('attendance_date', $date)
            ->when($ignoreCorrectionId, fn ($query) => $query->where('id', '!=', $ignoreCorrectionId))
            ->exists();
        if ($hasPending) {
            return 'Masih ada pengajuan lupa absen satu hari yang menunggu untuk tanggal ini.';
        }

        return null;
    }

    public function assertFullDay(Employee $employee, CarbonInterface $clockIn, CarbonInterface $clockOut, string $timezone, ?int $ignoreCorrectionId = null): void
    {
        $reason = $this->fullDayBlockReason($employee, $clockIn, $clockOut, $timezone, $ignoreCorrectionId);
        abort_if($reason !== null, 422, (string) $reason);
    }

    /** Clock Out efektif pertama pada sesi, atau null bila sesi belum punya Clock Out. */
    public function clockOutOf(AttendanceRecord $anchor): ?AttendanceRecord
    {
        return $anchor->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();
    }

    /** Syarat tingkat sesi untuk "lupa mulai lembur" (tanpa memeriksa jam). */
    public function forgotOvertimeSessionBlockReason(AttendanceRecord $anchor, ?int $ignoreCorrectionId = null): ?string
    {
        if ($anchor->type !== AttendanceType::ClockIn || $anchor->session_anchor_id !== $anchor->id) {
            return 'Sesi absensi tidak valid.';
        }

        if ($this->clockOutOf($anchor) === null) {
            return 'Lembur susulan hanya dapat diajukan setelah sesi memiliki Clock Out.';
        }

        if ($anchor->sessionEvents()->where('type', AttendanceType::OvertimeStart)->exists()) {
            return 'Sesi ini sudah memiliki event Mulai lembur.';
        }

        $overtime = OvertimeRequest::query()->where('clock_in_record_id', $anchor->id)->first();
        if ($overtime !== null && ! $this->overtimeCanBeCompleted($overtime)) {
            return 'Pengajuan lembur pada sesi ini tidak dapat dilengkapi melalui koreksi.';
        }

        $hasPending = AttendanceCorrection::query()
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->where('kind', AttendanceCorrectionKind::ForgotOvertimeStart)
            ->where('session_anchor_id', $anchor->id)
            ->when($ignoreCorrectionId, fn ($query) => $query->where('id', '!=', $ignoreCorrectionId))
            ->exists();
        if ($hasPending) {
            return 'Masih ada pengajuan lupa mulai lembur yang menunggu untuk sesi ini.';
        }

        return null;
    }

    public function forgotOvertimeBlockReason(AttendanceRecord $anchor, CarbonInterface $startAt, ?int $ignoreCorrectionId = null): ?string
    {
        $sessionReason = $this->forgotOvertimeSessionBlockReason($anchor, $ignoreCorrectionId);
        if ($sessionReason !== null) {
            return $sessionReason;
        }

        if ($startAt->isFuture()) {
            return 'Jam mulai lembur tidak boleh berada di masa depan.';
        }

        $clockIn = $anchor->effectiveRecordedAt();
        $clockOut = $this->clockOutOf($anchor)?->effectiveRecordedAt();

        if ($clockOut === null || $startAt->lte($clockIn) || $startAt->gte($clockOut)) {
            return 'Jam mulai lembur harus berada di antara jam masuk dan jam pulang sesi.';
        }

        return null;
    }

    public function assertForgotOvertimeStart(AttendanceRecord $anchor, CarbonInterface $startAt, ?int $ignoreCorrectionId = null): void
    {
        $reason = $this->forgotOvertimeBlockReason($anchor, $startAt, $ignoreCorrectionId);
        abort_if($reason !== null, 422, (string) $reason);
    }

    private function overtimeCanBeCompleted(OvertimeRequest $overtime): bool
    {
        return $overtime->start_record_id === null
            && $overtime->finalized_at === null
            && in_array($overtime->approval_status, [OvertimeApprovalStatus::Pending, OvertimeApprovalStatus::Approved], true)
            && in_array($overtime->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto, OvertimeState::NeedsReview], true);
    }
}
```
Bila `LeaveRequest` tidak punya kolom `employee_id` atau `AttendanceRecord::sessionEvents()` bukan relasi (cek model), berhenti dan laporkan.

**Verifikasi:** `php -l` kedua file; pint; `php artisan test --compact tests/Feature/AttendanceTimestampCorrectionTest.php` (hijau).
Commit: `feat(koreksi): aturan lupa absen bersama dan deteksi tumpang tindih sesi`.

---

## Tahap 5: Lupa absen satu hari (handler) dan perbaikan status harian

**5a. `app/Actions/Attendance/ApproveForgotFullDay.php`** (baru):
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\SnapshotSource;
use App\Enums\TimezoneSource;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Support\Attendance\ForgottenAttendanceRules;

class ApproveForgotFullDay implements AttendanceCorrectionHandler
{
    public function __construct(private readonly ForgottenAttendanceRules $rules) {}

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $employee = Employee::query()->whereKey($correction->employee_id)->firstOrFail();
        $clockInAt = $correction->requested_recorded_at;
        $clockOutAt = $correction->requested_clock_out_at;
        $timezone = $correction->timezone;

        abort_if(
            $clockOutAt === null || $timezone === null || $correction->work_type === null,
            422,
            'Data pengajuan lupa absen satu hari tidak lengkap.'
        );

        // Validasi diulang karena keadaan bisa berubah sejak pengajuan dibuat.
        $this->rules->assertFullDay($employee, $clockInAt, $clockOutAt, $timezone, $correction->id);

        $project = $correction->project_id !== null
            ? Project::query()->with(['client', 'location'])->find($correction->project_id)
            : null;
        $location = $project?->location
            ?? ($correction->location_id !== null ? Location::query()->find($correction->location_id) : null);

        $date = $clockInAt->copy()->setTimezone($timezone)->toDateString();

        $common = [
            'employee_id' => $correction->employee_id,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'work_type' => $correction->work_type,
            'location_id' => $location?->id,
            'project_id' => $project?->id,
            'client_code_snapshot' => $project?->client?->code,
            'client_name_snapshot' => $project?->client?->name,
            'project_code_snapshot' => $project?->code,
            'project_name_snapshot' => $project?->name,
            'location_name_snapshot' => $location?->name,
            'snapshot_source' => SnapshotSource::Correction,
            'timezone' => $timezone,
            'timezone_source' => TimezoneSource::Correction,
            'attendance_date' => $date,
            'location_status' => GeoLocationStatus::Unavailable,
        ];

        $clockIn = AttendanceRecord::create([
            ...$common,
            'type' => AttendanceType::ClockIn,
            'recorded_at' => $clockInAt,
            'notes' => 'Clock In dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        AttendanceRecord::create([
            ...$common,
            'session_anchor_id' => $clockIn->id,
            'type' => AttendanceType::ClockOut,
            'recorded_at' => $clockOutAt,
            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        return new AttendanceCorrectionOutcome(anchor: $clockIn);
    }
}
```
Cek bahwa `AttendanceRecord` menerima `session_anchor_id` kosong untuk Clock In (hook `booted()` mengisinya dengan id sendiri) dan bahwa semua kunci di atas ada di `#[Fillable]` model. Bila ada yang tidak ada, berhenti dan laporkan.

**5b. Daftarkan handler.** Di `ApproveAttendanceCorrection::handlerFor`:
CARI: `            default => abort(422, 'Jenis koreksi absensi tidak didukung.'),`
GANTI:
```php
            AttendanceCorrectionKind::ForgotFullDay => app(ApproveForgotFullDay::class),
            default => abort(422, 'Jenis koreksi absensi tidak didukung.'),
```

**5c. Perbaikan status harian.** `app/Services/Attendance/DailyAttendanceStatusService.php`: tambah `use App\Enums\AttendanceRecordSource;`. CARI (tepat sekali):
```php
            fn (AttendanceRecord $event): bool => $event->timezone_source !== null
                && $event->timezone_source !== TimezoneSource::Legacy
```
GANTI:
```php
            fn (AttendanceRecord $event): bool => $event->source !== AttendanceRecordSource::Correction
                && $event->timezone_source !== null
                && $event->timezone_source !== TimezoneSource::Legacy
```
Jangan ubah `$usesTimezoneFallback` dan aturan lain.

**Verifikasi:** `php -l`; pint; `php artisan test --compact tests/Unit/DailyAttendanceStatusServiceTest.php tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/Admin` (hijau seperti baseline).
Commit: `feat(koreksi): persetujuan lupa absen satu hari dan abaikan GPS untuk event koreksi`.

---

## Tahap 6: Lupa mulai lembur (handler)

**6a. Kunci ringkasan baru `overtime_completed`.** Di `app/Services/Attendance/AttendanceCorrectionSideEffects.php`: CARI `'overtime_refinalized' => false,\n        ];` (di `emptySummary`) dan tambahkan baris `'overtime_completed' => false,` sebelum `];`. Lalu `grep -rn "overtime_refinalized: bool" app` dan di **setiap** array-shape PHPDoc tambahkan `, overtime_completed: bool`.

**6b. `app/Actions/Attendance/ApproveForgotOvertimeStart.php`** (baru):
```php
<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Support\Attendance\ForgottenAttendanceRules;

class ApproveForgotOvertimeStart implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function __construct(private readonly ForgottenAttendanceRules $rules) {}

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $anchor = $this->resolveAnchor($correction);
        $startAt = $correction->requested_recorded_at;

        // Validasi diulang karena keadaan sesi/lembur bisa berubah sejak pengajuan dibuat.
        $this->rules->assertForgotOvertimeStart($anchor, $startAt, $correction->id);

        $clockOut = $this->rules->clockOutOf($anchor);
        abort_if($clockOut === null, 422, 'Sesi belum memiliki Clock Out.');
        $endAt = $clockOut->effectiveRecordedAt()->copy();

        $startRecord = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => $anchor->id,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'type' => AttendanceType::OvertimeStart,
            'work_type' => $anchor->work_type,
            'location_id' => $anchor->location_id,
            'project_id' => $anchor->project_id,
            ...$anchor->only([
                'client_code_snapshot', 'client_name_snapshot',
                'project_code_snapshot', 'project_name_snapshot',
                'location_name_snapshot', 'snapshot_source',
            ]),
            'recorded_at' => $startAt,
            'timezone' => $anchor->timezone,
            'timezone_source' => TimezoneSource::Correction,
            'attendance_date' => $anchor->effectiveAttendanceDate(),
            'location_status' => GeoLocationStatus::Unavailable,
            'notes' => 'Mulai lembur dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        $finalization = [
            'finalization_source' => OvertimeFinalizationSource::Actual,
            'final_start_at' => $startAt,
            'final_end_at' => $endAt,
            'finalization_reason' => 'Dibuat melalui koreksi absensi #'.$correction->id,
            'finalized_by' => $reviewer->id,
            'finalized_at' => now(),
        ];

        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchor->id)
            ->lockForUpdate()
            ->first();

        if ($overtime === null) {
            $overtime = OvertimeRequest::create([
                'employee_id' => $correction->employee_id,
                'session_date' => $anchor->effectiveAttendanceDate(),
                'clock_in_record_id' => $anchor->id,
                'start_record_id' => $startRecord->id,
                'clock_out_record_id' => $clockOut->id,
                'reason' => $correction->reason,
                'scheduled_start_at' => $startAt,
                'scheduled_end_at' => $endAt,
                'timezone' => $anchor->timezone,
                'state' => OvertimeState::Completed,
                'approval_status' => OvertimeApprovalStatus::Approved,
                'completed_at' => now(),
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
                'decision_note' => 'Disetujui melalui koreksi absensi #'.$correction->id,
                ...$finalization,
            ]);

            AuditLog::record(
                auditable: $overtime,
                action: 'overtime.created_from_correction',
                oldValues: [],
                newValues: ['attendance_correction_id' => $correction->id, 'start_record_id' => $startRecord->id],
                userId: $reviewer->id,
            );
        } else {
            $old = [
                'state' => $overtime->state->value,
                'approval_status' => $overtime->approval_status->value,
                'start_record_id' => $overtime->start_record_id,
                'clock_out_record_id' => $overtime->clock_out_record_id,
            ];
            $wasPending = $overtime->approval_status === OvertimeApprovalStatus::Pending;

            $overtime->update([
                'start_record_id' => $startRecord->id,
                'clock_out_record_id' => $overtime->clock_out_record_id ?? $clockOut->id,
                'state' => OvertimeState::Completed,
                'approval_status' => OvertimeApprovalStatus::Approved,
                'completed_at' => now(),
                ...($wasPending ? [
                    'decided_by' => $reviewer->id,
                    'decided_at' => now(),
                    'decision_note' => 'Disetujui melalui koreksi absensi #'.$correction->id,
                ] : []),
                ...$finalization,
            ]);

            AuditLog::record(
                auditable: $overtime,
                action: 'overtime.completed_from_correction',
                oldValues: $old,
                newValues: [
                    'state' => $overtime->state->value,
                    'approval_status' => $overtime->approval_status->value,
                    'start_record_id' => $startRecord->id,
                    'attendance_correction_id' => $correction->id,
                ],
                userId: $reviewer->id,
            );
        }

        return new AttendanceCorrectionOutcome(anchor: $anchor, summary: ['overtime_completed' => true]);
    }
}
```
Jam selesai **selalu** jam pulang efektif sesi (`$endAt`). Pegawai tidak mengisi isian lembur lain.

**6c. Daftarkan handler.** Di `handlerFor`: CARI `            AttendanceCorrectionKind::ForgotFullDay => app(ApproveForgotFullDay::class),` GANTI dengan dirinya + baris `            AttendanceCorrectionKind::ForgotOvertimeStart => app(ApproveForgotOvertimeStart::class),`.

**6d. Pesan hasil.** Di `AdminAttendanceCorrectionController::decide`, tambahkan setelah blok `overtime_refinalized`:
```php
        if ($summary['overtime_completed'] ?? false) {
            $message .= ' Pengajuan lembur pada sesi ini dilengkapi dan difinalisasi dari jam aktual.';
        }
```

**Verifikasi:** `php -l`; pint; `php artisan test --compact tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/OvertimeWorkflowTest.php tests/Feature/Admin` (hijau seperti baseline).
Commit: `feat(koreksi): persetujuan lupa mulai lembur`.

---

## Tahap 7: Form pegawai dan `store()` per jenis

**7a. `AttendanceCorrectionController.php`.** Tambah `use` untuk: `App\Enums\AttendanceCorrectionKind`, `App\Enums\WorkType`, `App\Models\Location` (hanya bila dipakai), `App\Services\Attendance\AttendanceTimezoneResolver`, `App\Support\Attendance\ForgottenAttendanceRules`.

**Ganti `create()`** dengan:
```php
    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $selectedRecord = null;
        $forgotSession = null;
        $overtimeSession = null;
        $fullDay = false;

        if ($request->filled('record')) {
            // Koreksi waktu event: Clock In, Mulai lembur, atau Clock Out milik pegawai ini.
            $selectedRecord = $employee->attendanceRecords()
                ->whereKey((int) $request->query('record'))
                ->whereIn('type', [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut])
                ->firstOrFail();
        } elseif ($request->filled('session')) {
            // Lupa Clock Out: hanya untuk sesi yang saat ini masih terbuka.
            $openSession = app(AttendanceSessionQuery::class)->openSession($employee);
            abort_unless($openSession !== null && $openSession->id === (int) $request->query('session'), 404);
            $forgotSession = $openSession;
        } elseif ($request->filled('lembur')) {
            // Lupa mulai lembur: sesi harus memenuhi syarat.
            $anchor = $employee->attendanceRecords()
                ->whereKey((int) $request->query('lembur'))
                ->where('type', AttendanceType::ClockIn)
                ->whereColumn('session_anchor_id', 'id')
                ->with('approvedCorrection')
                ->firstOrFail();
            abort_if(app(ForgottenAttendanceRules::class)->forgotOvertimeSessionBlockReason($anchor) !== null, 404);
            $overtimeSession = $anchor;
        } elseif ($request->boolean('hari')) {
            $fullDay = true;
        }

        $sessionQuery = app(AttendanceSessionQuery::class);

        return view('pages::employee.koreksi-absensi.create', [
            'selectedRecord' => $selectedRecord,
            'forgotSession' => $forgotSession,
            'overtimeSession' => $overtimeSession,
            'overtimeClockOut' => $overtimeSession ? app(ForgottenAttendanceRules::class)->clockOutOf($overtimeSession) : null,
            'fullDay' => $fullDay,
            'officeLocations' => $fullDay ? $sessionQuery->officeLocations()->get() : collect(),
            'projects' => $fullDay ? $sessionQuery->availableProjects()->get() : collect(),
        ]);
    }
```

**Ganti `store()`** dan tambahkan method privat berikut (hapus isi `store()` lama; **`cancel()` tidak diubah**). Logika validasi event dipindah **apa adanya** dari `store()` Bagian 1 ke `eventAttributes()`:

```php
    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $kind = $this->resolveKind($request);

        if (in_array($kind, [AttendanceCorrectionKind::TimeCorrection, AttendanceCorrectionKind::ForgotClockOut], true)
            && ! $request->filled('attendance_record_id')
            && ! $request->filled('session_anchor_id')) {
            throw ValidationException::withMessages([
                'attendance_record_id' => 'Pilih event absensi yang ingin dikoreksi atau sesi Clock In yang lupa Clock Out.',
            ]);
        }

        $data = $request->validate($this->rulesFor($kind));
        $attachmentPath = $request->file('attachment')?->store('attendance-corrections', 'local');

        try {
            DB::transaction(function () use ($request, $employee, $kind, $data, $attachmentPath): void {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $attributes = match ($kind) {
                    AttendanceCorrectionKind::ForgotFullDay => $this->fullDayAttributes($employee, $data),
                    AttendanceCorrectionKind::ForgotOvertimeStart => $this->forgotOvertimeAttributes($employee, $data),
                    default => $this->eventAttributes($employee, $data),
                };

                $correction = AttendanceCorrection::create([
                    ...$attributes,
                    'employee_id' => $employee->id,
                    'kind' => $kind,
                    'reason' => $data['reason'],
                    'attachment_path' => $attachmentPath,
                    'status' => AttendanceCorrectionStatus::Pending,
                ]);

                AuditLog::record(
                    auditable: $correction,
                    action: 'attendance_correction.submitted',
                    oldValues: [],
                    newValues: [
                        'kind' => $kind->value,
                        'requested_type' => $correction->requested_type,
                        'attendance_record_id' => $correction->attendance_record_id,
                        'session_anchor_id' => $correction->session_anchor_id,
                        'requested_recorded_at' => $correction->requested_recorded_at->toISOString(),
                        'status' => $correction->status,
                    ],
                    userId: $request->user()->id,
                );
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $exception;
        }

        return redirect()->route('permohonan.index')
            ->with('status', 'Permohonan koreksi absensi berhasil dikirim dan menunggu admin.');
    }

    private function resolveKind(Request $request): AttendanceCorrectionKind
    {
        if ($request->filled('kind')) {
            return AttendanceCorrectionKind::tryFrom((string) $request->input('kind'))
                ?? throw ValidationException::withMessages(['kind' => 'Jenis pengajuan tidak valid.']);
        }

        // Kompatibilitas: permintaan lama tanpa field kind.
        return $request->filled('attendance_record_id')
            ? AttendanceCorrectionKind::TimeCorrection
            : AttendanceCorrectionKind::ForgotClockOut;
    }

    /** @return array<string, mixed> */
    private function rulesFor(AttendanceCorrectionKind $kind): array
    {
        $common = [
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024'],
        ];

        $specific = match ($kind) {
            AttendanceCorrectionKind::TimeCorrection => [
                'requested_type' => ['required', Rule::in([AttendanceType::ClockIn->value, AttendanceType::OvertimeStart->value, AttendanceType::ClockOut->value])],
                'attendance_record_id' => ['required', 'integer', 'exists:attendance_records,id'],
                'requested_recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            ],
            AttendanceCorrectionKind::ForgotClockOut => [
                'requested_type' => ['required', Rule::in([AttendanceType::ClockOut->value])],
                'session_anchor_id' => ['required', 'integer', 'exists:attendance_records,id'],
                'requested_recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            ],
            AttendanceCorrectionKind::ForgotFullDay => [
                'clock_in_local' => ['required', 'date_format:Y-m-d\\TH:i'],
                'clock_out_local' => ['required', 'date_format:Y-m-d\\TH:i'],
                'work_type' => ['required', Rule::enum(WorkType::class)],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            ],
            AttendanceCorrectionKind::ForgotOvertimeStart => [
                'session_anchor_id' => ['required', 'integer', 'exists:attendance_records,id'],
                'requested_recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            ],
        };

        return $common + $specific;
    }
```

Method privat `eventAttributes` (mode `time_correction` dan `forgot_clock_out`): **salin logika dari `store()` Bagian 1** (blok dalam `DB::transaction`: ambil `$record`, `$anchorId`, `$anchor`, cek sesi terbuka bila `$record === null`, hitung `$requestedAt`, cek masa depan, `match` `AttendanceSessionTimeline`, cek pengajuan menunggu) dengan perubahan hanya ini: tanpa `Employee::lockForUpdate` (sudah dilakukan pemanggil), parameter `(Employee $employee, array $data)`, dan di akhir **mengembalikan** array atribut, bukan membuat koreksi:
```php
        return [
            'attendance_record_id' => $record?->id,
            'session_anchor_id' => $anchor->id,
            'requested_type' => AttendanceType::from($data['requested_type']),
            'requested_recorded_at' => $requestedAt->copy()->utc(),
            'attendance_date' => $requestedAt->toDateString(),
        ];
```
Tanda tangan: `/** @param array<string, mixed> $data @return array<string, mixed> */ private function eventAttributes(Employee $employee, array $data): array`.

```php
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function fullDayAttributes(Employee $employee, array $data): array
    {
        $workType = WorkType::from($data['work_type']);
        $sessionQuery = app(AttendanceSessionQuery::class);

        if ($workType === WorkType::Office) {
            $location = empty($data['location_id']) ? null : $sessionQuery->officeLocations()->whereKey((int) $data['location_id'])->first();
            if ($location === null) {
                throw ValidationException::withMessages(['location_id' => 'Pilih lokasi kantor yang tersedia.']);
            }
            $project = null;
            $timezone = AttendanceTimezoneResolver::COMPANY_TIMEZONE;
        } else {
            $project = empty($data['project_id']) ? null : $sessionQuery->availableProjects()->whereKey((int) $data['project_id'])->first();
            if ($project === null) {
                throw ValidationException::withMessages(['project_id' => 'Pilih proyek aktif yang tersedia.']);
            }
            $location = $project->location;
            $timezone = $location?->timezone ?: AttendanceTimezoneResolver::COMPANY_TIMEZONE;
        }

        $clockIn = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['clock_in_local'], $timezone);
        $clockOut = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['clock_out_local'], $timezone);

        app(ForgottenAttendanceRules::class)->assertFullDay($employee, $clockIn, $clockOut, $timezone);

        return [
            'attendance_record_id' => null,
            'session_anchor_id' => null,
            'requested_type' => AttendanceType::ClockIn,
            'requested_recorded_at' => $clockIn->copy()->utc(),
            'requested_clock_out_at' => $clockOut->copy()->utc(),
            'attendance_date' => $clockIn->toDateString(),
            'work_type' => $workType,
            'location_id' => $location?->id,
            'project_id' => $project?->id,
            'timezone' => $timezone,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function forgotOvertimeAttributes(Employee $employee, array $data): array
    {
        $anchor = AttendanceRecord::query()
            ->whereKey((int) $data['session_anchor_id'])
            ->where('employee_id', $employee->id)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();

        $startAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['requested_recorded_at_local'], $anchor->timezone);
        app(ForgottenAttendanceRules::class)->assertForgotOvertimeStart($anchor, $startAt);

        return [
            'attendance_record_id' => null,
            'session_anchor_id' => $anchor->id,
            'requested_type' => AttendanceType::OvertimeStart,
            'requested_recorded_at' => $startAt->copy()->utc(),
            'attendance_date' => $anchor->effectiveAttendanceDate(),
            'timezone' => $anchor->timezone,
        ];
    }
```
Bila `Location` tidak punya kolom `timezone` atau `Project` tidak punya relasi `location`/`client`, berhenti dan laporkan. Hapus `use` yang tidak terpakai (Pint tidak menghapusnya otomatis; periksa manual).

**7b. View.** Ganti seluruh isi `resources/views/pages/employee/koreksi-absensi/create.blade.php` dengan versi Bagian 1 yang diperluas:

```blade
<x-layouts::app :title="__('Ajukan Koreksi Absensi')">
    @php
        $isRecordMode = $selectedRecord !== null;
        $isForgotMode = ! $isRecordMode && $forgotSession !== null;
        $isOvertimeMode = $overtimeSession !== null;
        $isFullDayMode = $fullDay;
        $isContextual = $isRecordMode || $isForgotMode || $isOvertimeMode || $isFullDayMode;
        $backUrl = $isContextual ? route('riwayat-absensi.index') : route('permohonan.index');
        $prefillLocal = $selectedRecord?->effectiveRecordedAtLocal()->format('Y-m-d\TH:i');
    @endphp

    <x-ui.page max-width="2xl" gap="5">
        <x-ui.page-header
            :title="__('Ajukan Koreksi Absensi')"
            :description="$isContextual
                ? __('Periksa data di bawah, lalu isi waktu yang benar dan alasan pengajuan.')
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
                        <input type="hidden" name="kind" value="time_correction">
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
                    @elseif ($isForgotMode)
                        <input type="hidden" name="kind" value="forgot_clock_out">
                        <input type="hidden" name="requested_type" value="clock_out">
                        <input type="hidden" name="session_anchor_id" value="{{ $forgotSession->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen pulang (Clock Out)') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ __('Sesi masuk') }}: {{ $forgotSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                            </p>
                            <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam pulang yang sebenarnya di bawah.') }}</p>
                        </div>
                    @elseif ($isOvertimeMode)
                        <input type="hidden" name="kind" value="forgot_overtime_start">
                        <input type="hidden" name="session_anchor_id" value="{{ $overtimeSession->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Lupa mulai lembur') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ __('Sesi masuk') }}: {{ $overtimeSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                            </p>
                            @if ($overtimeClockOut)
                                <p class="mt-1 text-sanmal-text-secondary">
                                    {{ __('Sesi pulang') }}: {{ $overtimeClockOut->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                                </p>
                            @endif
                            <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam mulai lembur yang sebenarnya. Harus berada di antara jam masuk dan jam pulang.') }}</p>
                        </div>
                    @else
                        <input type="hidden" name="kind" value="forgot_full_day">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen satu hari') }}</p>
                            <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam masuk, jam pulang, jenis kerja, dan lokasi atau proyek. Zona waktu mengikuti lokasi yang dipilih.') }}</p>
                        </div>

                        <x-ui.input name="clock_in_local" :label="__('Jam masuk (waktu lokal)')" type="datetime-local" :value="old('clock_in_local')" required />
                        <x-ui.input name="clock_out_local" :label="__('Jam pulang (waktu lokal)')" type="datetime-local" :value="old('clock_out_local')" required />

                        <x-ui.select name="work_type" :label="__('Jenis kerja')" required>
                            @foreach (\App\Enums\WorkType::cases() as $workType)
                                <flux:select.option value="{{ $workType->value }}" :selected="old('work_type', 'office') === $workType->value">{{ $workType->label() }}</flux:select.option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select name="location_id" :label="__('Lokasi kantor (isi bila jenis kerja Kantor)')">
                            <flux:select.option value="">{{ __('Pilih lokasi kantor') }}</flux:select.option>
                            @foreach ($officeLocations as $location)
                                <flux:select.option value="{{ $location->id }}" :selected="(string) old('location_id') === (string) $location->id">{{ $location->name }}</flux:select.option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.select name="project_id" :label="__('Proyek (isi bila jenis kerja Onsite)')">
                            <flux:select.option value="">{{ __('Pilih proyek') }}</flux:select.option>
                            @foreach ($projects as $project)
                                <flux:select.option value="{{ $project->id }}" :selected="(string) old('project_id') === (string) $project->id">
                                    {{ $project->code }} · {{ $project->name }} ({{ $project->client?->name }})
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                    @endif

                    @unless ($isFullDayMode)
                        <x-ui.input
                            name="requested_recorded_at_local"
                            :label="$isForgotMode ? __('Waktu pulang yang benar (waktu lokal sesi)') : ($isOvertimeMode ? __('Jam mulai lembur yang benar (waktu lokal sesi)') : __('Waktu yang benar (waktu lokal sesi)'))"
                            type="datetime-local"
                            :value="old('requested_recorded_at_local', $prefillLocal)"
                            required
                        />
                    @endunless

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
                        <x-ui.button type="submit" variant="primary">{{ __('Kirim pengajuan') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
```
Catatan: tombol submit berubah dari "Kirim koreksi" menjadi "Kirim pengajuan". Bila ada uji yang melihat teks `Kirim koreksi`, ubah teks di **uji itu** (hanya itu).

**Verifikasi:**
```bash
php -l app/Http/Controllers/AttendanceCorrectionController.php
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/AttendanceCorrectionLifecycleTest.php tests/Feature/EmployeeWorkflowPagesTest.php
```
Commit: `feat(koreksi): form dan store per jenis (lupa absen satu hari, lupa mulai lembur)`.

---

## Tahap 8: Pintu masuk di Riwayat Absensi

**8a. `app/Http/Controllers/AttendanceHistoryController.php`:** tambah `use App\Enums\AttendanceType;` (bila belum ada), `use App\Models\AttendanceRecord;` (bila belum ada), `use App\Support\Attendance\ForgottenAttendanceRules;`. Di `index()`, **sebelum** `return view(...)`, tambahkan:
```php
        $forgottenRules = app(ForgottenAttendanceRules::class);
        $forgotOvertimeSessionIds = $groupsPaginator->getCollection()
            ->flatMap(fn (array $group) => $group['events'])
            ->filter(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockIn
                && $event->session_anchor_id === $event->id
                && $forgottenRules->forgotOvertimeSessionBlockReason($event) === null)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
```
Dan di array view tambahkan `'forgotOvertimeSessionIds' => $forgotOvertimeSessionIds,` setelah `'openSessionId' => $openSessionId,`.

**8b. `resources/views/pages/employee/riwayat-absensi/index.blade.php`** (tiga edit):
1. Di payload event, CARI (tepat sekali) `'forgotClockOutUrl' => (` dan tambahkan **sebelum** baris itu:
```php
                                            'forgotOvertimeUrl' => ($record->type === \App\Enums\AttendanceType::ClockIn
                                                && in_array($record->id, $forgotOvertimeSessionIds, true))
                                                ? route('koreksi-absensi.create', ['lembur' => $record->id])
                                                : null,
```
2. Di footer modal, CARI blok tombol `x-show="selectedEvent?.forgotClockOutUrl"` (komponen `<x-ui.button ... forgotClockOutUrl ...>` sampai `</x-ui.button>` pertama) dan tambahkan **tepat setelahnya** tombol serupa:
```blade
                        <x-ui.button
                            href="#"
                            x-show="selectedEvent?.forgotOvertimeUrl"
                            x-bind:href="selectedEvent?.forgotOvertimeUrl"
                            variant="outline"
                            class="w-full justify-center sm:w-auto"
                        >
                            {{ __('Lupa mulai lembur') }}
                        </x-ui.button>
```
3. Tombol "Lupa absen satu hari" di header: CARI (tepat sekali)
```blade
            :description="__('Lihat catatan kehadiran dan detail absensi Anda.')"
        >
        </x-ui.page-header>
```
GANTI:
```blade
            :description="__('Lihat catatan kehadiran dan detail absensi Anda.')"
        >
            <x-ui.button href="{{ route('koreksi-absensi.create', ['hari' => 1]) }}" variant="outline" size="sm">{{ __('Lupa absen satu hari') }}</x-ui.button>
        </x-ui.page-header>
```
Catatan: footer modal hanya tampil untuk event yang punya `correctionUrl` (Clock In/Mulai lembur/Clock Out); tombol "Lupa mulai lembur" ada di Clock In sesi yang memenuhi syarat. Bila Clock In itu punya pengajuan koreksi menunggu, seluruh tombol footer disembunyikan oleh logika yang sudah ada: **jangan ubah logika itu**, cukup catat di laporan.

**Verifikasi:** `php -l` controller; pint; `php artisan test --compact tests/Feature/AttendancePagesTest.php tests/Feature/AttendanceCorrectionPrefillTest.php tests/Feature/AttendanceDateFilterTest.php` (hijau seperti baseline).
Commit: `feat(koreksi): pintu masuk lupa absen satu hari dan lupa mulai lembur di Riwayat Absensi`.

---

## Tahap 9: Tampilan admin, daftar, dan Permohonan pegawai

Semua tampilan **hanya baca**; tidak ada input yang mengubah data pengajuan.

**9a. `AdminAttendanceCorrectionController::show`.** Baca method itu. Pastikan `load([...])` memuat `'location'`, `'project.client'`, `'generatedAttendanceRecords'` (sudah menggantikan relasi lama di Tahap 2). Hitung dua variabel dan kirim ke view (tambahkan ke array/`compact` yang sudah ada; tambahkan `use` yang perlu):
```php
        $dailyStatusCorrection = $attendanceCorrection->kind === AttendanceCorrectionKind::ForgotFullDay
            ? DailyStatusCorrection::query()
                ->where('employee_id', $attendanceCorrection->employee_id)
                ->whereDate('attendance_date', $attendanceCorrection->attendance_date)
                ->first()
            : null;

        $existingOvertime = $attendanceCorrection->kind === AttendanceCorrectionKind::ForgotOvertimeStart
            ? OvertimeRequest::query()->where('clock_in_record_id', $attendanceCorrection->session_anchor_id)->first()
            : null;
```
Cek nama kolom `DailyStatusCorrection` (`employee_id`, `attendance_date`) dari modelnya sebelum memakai.

**9b. `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php`.** Baca file. Tambahkan (tanpa menghapus yang ada; letakkan di bagian data pengajuan) blok per jenis. Semua teks dalam `__()`:
- Tampilkan label jenis: `{{ $correction->kind->label() }}`.
- `forgot_full_day`: baris "Jam masuk" = `$correction->requested_recorded_at` dan "Jam pulang" = `$correction->requested_clock_out_at`, keduanya `->copy()->setTimezone($correction->timezone)->format('d M Y H:i')`; "Jenis kerja" = `$correction->work_type?->label()`; "Lokasi / proyek" = `$correction->project ? ($correction->project->code.' · '.$correction->project->name) : $correction->location?->name`; "Zona waktu" = `$correction->timezone`.
- `forgot_overtime_start`: "Sesi masuk" (dari `$correction->sessionAnchor->effectiveRecordedAtLocal()`), "Jam mulai lembur" = `$correction->requested_recorded_at->copy()->setTimezone($correction->timezone)->format('d M Y H:i')`.
- Peringatan (hanya bila `$correction->status` masih Pending), memakai `flux:callout variant="warning" icon="information-circle"` seperti yang sudah ada di file:
  - `forgot_full_day` dan `$dailyStatusCorrection !== null`: `Tanggal ini sudah memiliki koreksi status harian dari admin. Menyetujui pengajuan akan menambahkan jam masuk dan jam pulang, tetapi status harian tetap mengikuti koreksi admin.`
  - `forgot_overtime_start` dan `$existingOvertime !== null`: `Sesi ini sudah memiliki pengajuan lembur #:id. Menyetujui pengajuan akan melengkapi pengajuan itu dan memfinalisasi jamnya dari jam aktual.` (pakai `__('...', ['id' => $existingOvertime->id])`).
  - `forgot_overtime_start` dan `$existingOvertime === null`: `Menyetujui pengajuan akan membuat pengajuan lembur baru berstatus Disetujui dan Selesai, lalu memfinalisasi jamnya dari jam aktual.`
  - Semua jenis (satu baris teks kecil): `Admin hanya dapat menyetujui atau menolak sesuai data pengajuan. Jam dan lokasi tidak dapat diubah saat menyetujui.`
- Event hasil persetujuan: ubah tampilan "Event Clock Out baru" agar menampilkan **semua** `$correction->generatedAttendanceRecords` (loop; teks `Event :type #:id dibuat dan ditautkan ke sesi.` dengan `$record->type->label()`).

**9c. Daftar admin.** `resources/views/livewire/admin/pengajuan/index.blade.php`: pada dua tempat (sekitar baris 225 dan 506) ganti `{{ $item->requested_type?->label() ?? __('Koreksi absensi') }}` menjadi `{{ $item->kind?->label() ?? $item->requested_type?->label() ?? __('Koreksi absensi') }}`. Jangan ubah hal lain di file itu.

**9d. Halaman Permohonan pegawai** (file dari Tahap 1 no. 5): di tempat jenis koreksi ditampilkan, tampilkan `$correction->kind?->label()` (dengan fallback ke label lama). Bila halaman itu tidak menampilkan jenis sama sekali, tambahkan satu teks kecil berisi label jenis di baris koreksi, mengikuti pola teks lain di file itu.

**Verifikasi:** pint; `php artisan test --compact tests/Feature/Admin tests/Feature/EmployeeWorkflowPagesTest.php tests/Feature/UiFoundationBladeSyntaxTest.php`.
Commit: `feat(koreksi): tampilan jenis pengajuan di admin dan Permohonan`.

---

## Tahap 10: Notifikasi per jenis dan keputusan

Judul dan sebagian isi mengikuti tabel notifikasi pada rencana Hermes lama agar tidak bentrok bila rencana itu dikerjakan nanti.

**Ganti seluruh isi `app/Notifications/AttendanceCorrectedNotification.php`:**
```php
<?php

namespace App\Notifications;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Models\DailyStatusCorrection;
use Illuminate\Notifications\Notification;

class AttendanceCorrectedNotification extends Notification
{
    public function __construct(
        public readonly DailyStatusCorrection|AttendanceCorrection|null $correction = null,
        public readonly ?string $reason = null,
        public readonly bool $direct = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isDaily = $this->correction instanceof DailyStatusCorrection;
        $correction = $this->correction ?? new DailyStatusCorrection(['reason' => $this->reason]);

        $isDecision = ! $isDaily
            && ! $this->direct
            && in_array($correction->status, [AttendanceCorrectionStatus::Approved, AttendanceCorrectionStatus::Rejected], true);

        return [
            'title' => $isDecision ? $this->decisionTitle($correction) : 'Absensi Anda dikoreksi administrator',
            'message' => $isDecision ? $this->decisionMessage($correction) : $this->message($isDaily, $correction),
            'type' => 'attendance_corrected',
            'correction_type' => $isDaily ? 'status_harian' : 'stempel_absensi',
            'kind' => $isDecision ? $correction->kind?->value : null,
            'decision' => $isDecision ? $correction->status->value : null,
            'corrected_at' => ($correction->reviewed_at ?? $correction->created_at)?->toISOString(),
            'reason' => $correction->reason ?? $this->reason,
            'url' => route('absensi'),
        ];
    }

    private function decisionTitle(AttendanceCorrection $correction): string
    {
        return $correction->status === AttendanceCorrectionStatus::Approved
            ? 'Pengajuan koreksi absensi Anda disetujui'
            : 'Pengajuan koreksi absensi Anda ditolak';
    }

    private function decisionMessage(AttendanceCorrection $correction): string
    {
        $phrase = match ($correction->kind) {
            AttendanceCorrectionKind::ForgotClockOut => 'lupa absen pulang',
            AttendanceCorrectionKind::ForgotFullDay => 'lupa absen satu hari',
            AttendanceCorrectionKind::ForgotOvertimeStart => 'lupa mulai lembur',
            default => 'koreksi absensi',
        };
        $verb = $correction->status === AttendanceCorrectionStatus::Approved ? 'disetujui' : 'ditolak';

        $message = 'Pengajuan '.$phrase.' Anda untuk '.$correction->attendance_date->toDateString().' '.$verb.'.';

        if ($correction->review_note) {
            $message .= ' Catatan admin: '.$correction->review_note;
        }

        return $message;
    }

    private function message(bool $isDaily, DailyStatusCorrection|AttendanceCorrection $correction): string
    {
        if ($isDaily) {
            return 'Status kehadiran Anda pada '.$correction->attendance_date->toDateString().' telah diperbarui oleh administrator. '.$correction->reason;
        }

        return 'Waktu absensi Anda pada '.$correction->attendance_date->toDateString().' telah dikoreksi oleh administrator. '.$correction->reason;
    }
}
```
**Koreksi langsung admin tetap memakai teks lama:** di `app/Http/Controllers/AdminDailyAttendanceController.php`:
CARI (tepat sekali): `new AttendanceCorrectedNotification($correction)` di dalam `correctTimestamp`
GANTI: `new AttendanceCorrectedNotification($correction, null, direct: true)`
Bila ada pemanggil lain `AttendanceCorrectedNotification` (cek `grep -rn "AttendanceCorrectedNotification" app`) untuk koreksi status harian (`DailyStatusCorrection`), jangan diubah.

Uji lama yang memeriksa teks notifikasi **persetujuan** ("telah dikoreksi oleh administrator" pada jalur persetujuan, bukan koreksi langsung) boleh diperbarui mengikuti teks baru. Uji lain yang gagal = laporkan.

**Verifikasi:** `php -l`; pint; `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/Admin`.
Commit: `feat(koreksi): notifikasi per jenis dan keputusan`.

---

## Tahap 11: Export

**`app/Exports/AttendanceCorrectionExport.php`** (kolom di akhir, heading dan sel selalu sejajar):
- Ganti sel "Jenis Pengajuan" (yang tadinya diturunkan dari `attendance_record_id`) menjadi `ReportCell::text($row->kind?->label())`.
- Tambah heading: `'Jam Pulang Diminta (WITA)'`, `'Jenis Kerja'`, `'Lokasi/Proyek'` setelah `'Ada Lampiran'`. Isi sel:
  - Jam Pulang Diminta (WITA): `self::dateTime($row->requested_clock_out_at, $timezone)`.
  - Jenis Kerja: `ReportCell::text($row->work_type?->label())`.
  - Lokasi/Proyek: `ReportCell::text($row->project ? $row->project->code.' · '.$row->project->name : $row->location?->name)`.
- Di `AdminPengajuanExportController` (query koreksi, sekitar baris 80-89): tambahkan `'location'` dan `'project'` ke `->with([...])` yang sudah memuat `attendanceRecord`. Cek pemanggil lain `AttendanceCorrectionExport::workbook` (Tahap 1 Bagian 1) dan tambahkan eager load yang sama.

Event bersumber Koreksi sudah tampil sebagai "Dibuat melalui koreksi #id" di rekap (Bagian 1, `AttendanceReportRowBuilder`). Verifikasi bahwa event hasil "lupa absen satu hari" ikut tertangani (sumbernya `Correction`); tidak ada perubahan lain.

**Verifikasi:** `php -l`; pint; `php artisan test --compact tests/Feature/Admin/PengajuanExportTest.php tests/Feature/ExportSuiteEnhancementsTest.php tests/Feature/AttendanceXlsxExportTest.php`. Uji yang gagal **hanya** karena header/jumlah kolom diperbarui di Tahap 12.
Commit: `feat(koreksi): kolom jenis pengajuan, jam pulang, jenis kerja, dan lokasi/proyek pada export`.

---

## Tahap 12: Uji (Pest)

Buat lewat `php artisan make:test --pest <Nama> --no-interaction`. Tiap file mendefinisikan helper sendiri berawalan unik. Untuk Arrange: Clock In/Out dengan `AttendanceRecord::create` (lihat `correctionClockIn`), `Location::create`/`Project::create` mengikuti kolom wajib model (baca model/migrasi; bila ada helper pembuat lokasi/proyek di `tests/Feature/AttendanceXlsxExportTest.php` atau `AttendanceIdentitySnapshotTest.php`, **salin polanya**, jangan memanggilnya), `LeaveRequest::create` (lihat `AttendancePagesTest`/`DailyAttendanceStatusServiceTest` untuk kolom wajib), `OvertimeRequest::create` (lihat Bagian 1).

**File A: `ForgotFullDayCorrectionTest`**
1. Pegawai bisa mengajukan lupa absen satu hari (kantor): koreksi `kind = forgot_full_day`, `requested_clock_out_at`, `timezone = Asia/Makassar`, `attendance_date` = tanggal jam masuk; `session_anchor_id` null.
2. Pengajuan proyek: `timezone` mengikuti `locations.timezone` proyek.
3. Penolakan saat mengajukan (satu uji per aturan; redirect kembali atau 422): jam pulang ≤ jam masuk; selisih > 24 jam; jam masuk di masa depan; tanggal sebelum `joined_at`; tanggal sudah punya Clock In; bertumpuk sesi lain; ada pengajuan menunggu untuk tanggal yang sama; cuti **Approved** pada tanggal itu.
4. Cuti **Pending** pada tanggal itu **tidak** memblokir.
5. Tanggal dengan `DailyStatusCorrection` tetap boleh diajukan.
6. Persetujuan membuat tepat dua event (Clock In lalu Clock Out): `source = Correction`, `attendance_correction_id`, `selfie_path`/GPS kosong, `location_status = Unavailable`, `timezone_source = Correction`, `snapshot_source = Correction`, `session_anchor_id` Clock Out = id Clock In; `session_anchor_id` pengajuan terisi anchor baru; koreksi `Approved`.
7. Penolakan tidak membuat `AttendanceRecord` apa pun.
8. Validasi diulang saat persetujuan: bila setelah pengajuan pegawai mendapat cuti Approved (atau Clock In pada tanggal itu), persetujuan gagal (422), koreksi tetap `Pending`, tidak ada event baru.
9. Hari hasil koreksi **tidak** berstatus "Perlu ditinjau" karena GPS: setelah persetujuan, `DailyAttendanceStatusService::resolveStatus`/`forEmployeesDateRange` untuk tanggal itu tidak `needs_review`.
10. Admin tidak bisa memproses koreksi milik sendiri (403).

**File B: `ForgotOvertimeStartCorrectionTest`**
1. `GET koreksi-absensi.create?lembur=<anchor>` → 200 untuk sesi yang memenuhi syarat; 404 untuk sesi tanpa Clock Out, sesi yang sudah punya event Mulai lembur, sesi milik pegawai lain.
2. Pengajuan sukses (tanpa pengajuan lembur): koreksi `kind = forgot_overtime_start`, `requested_type = overtime_start`, `attendance_record_id` null.
3. Penolakan saat mengajukan: jam di luar rentang jam masuk–jam pulang; masa depan; pengajuan lembur sudah punya `start_record_id`; sudah `finalized_at`; persetujuan `Rejected`; state `Cancelled`/`Completed`/`InProgress`; ada pengajuan menunggu untuk sesi yang sama.
4. Persetujuan tanpa pengajuan lembur: dibuat event `overtime_start` (sumber Koreksi, tanpa selfie/GPS); dibuat `OvertimeRequest` dengan `approval_status = Approved`, `state = Completed`, `start_record_id`, `clock_out_record_id`, `scheduled_start_at` = jam mulai, `scheduled_end_at` = jam pulang efektif, `decided_by` = admin, `decision_note` = "Disetujui melalui koreksi absensi #id", `session_date` = tanggal efektif sesi, `finalization_source = Actual`, `final_start_at`/`final_end_at` terisi.
5. Persetujuan dengan pengajuan lembur Pending (state Scheduled, `start_record_id` null): dilengkapi (bukan dibuat baru; hitungan `OvertimeRequest` tetap 1), approval jadi Approved dengan `decided_by` admin, state Completed, finalisasi Actual.
6. Persetujuan dengan pengajuan lembur sudah Approved: `decided_by`/`decided_at` **tidak** diubah.
7. Pengajuan lembur NeedsReview dengan `clock_out_record_id` sudah terisi (hasil lupa pulang Bagian 1): `clock_out_record_id` tidak diganti.
8. Penolakan tidak membuat event maupun mengubah pengajuan lembur.
9. Validasi diulang saat persetujuan: bila sesudah pengajuan lembur itu difinalisasi manual, persetujuan gagal 422 dan tetap `Pending`.
10. Pesan hasil `decide` memuat "dilengkapi dan difinalisasi dari jam aktual".

**File C: `AttendanceCorrectionKindFlowTest`** (lintas jenis)
1. Backfill migrasi: koreksi tanpa `attendance_record_id` yang dibuat lewat jalur lama berkind `forgot_clock_out`; koreksi dengan record berkind `time_correction` (uji lewat `store()` tanpa field `kind`).
2. `store()` dengan `kind` tidak valid → error validasi `kind`.
3. Daftar admin dan halaman detail menampilkan label jenis; peringatan status harian tampil untuk `forgot_full_day` bila ada `DailyStatusCorrection`; peringatan lembur tampil untuk `forgot_overtime_start`.
4. Halaman Riwayat Absensi: tombol/URL `lembur` hanya ada untuk Clock In sesi yang memenuhi syarat (`assertSee` URL `koreksi-absensi.create` dengan `lembur=<id>`), dan tombol "Lupa absen satu hari" ada di header.
5. Notifikasi: judul/isi persetujuan dan penolakan per jenis; koreksi langsung admin tetap berjudul "Absensi Anda dikoreksi administrator".
6. Export koreksi memuat kolom "Jenis Pengajuan" (label jenis), "Jam Pulang Diminta (WITA)", "Jenis Kerja", "Lokasi/Proyek" untuk koreksi lupa absen satu hari (pakai `xlsxContents()` dari `tests/Pest.php`).

**File D: tambahan di `tests/Unit/DailyAttendanceStatusServiceTest.php`** (ikuti cara file itu menyusun event)
1. Event dengan `source = Correction`, `timezone_source = Correction`, `location_status = Unavailable` **tidak** membuat hasil "Perlu ditinjau".
2. Event bukan-Koreksi dengan `timezone_source = GpsResolved` dan `location_status = Unavailable` **tetap** "Perlu ditinjau" (perilaku lama terjaga).

**File E: perbarui uji lama (hanya yang gagal karena perubahan ini)**
- Teks tombol submit "Kirim koreksi" → "Kirim pengajuan" bila ada uji yang melihatnya.
- Teks notifikasi jalur persetujuan (Tahap 10).
- Header export koreksi (Tahap 11).
Jangan menghapus uji atau berkas uji.

**Verifikasi:** jalankan setiap file uji baru satu per satu (`php artisan test --compact tests/Feature/<File>.php`), semuanya hijau.
Commit: `test(koreksi): uji lupa absen satu hari, lupa mulai lembur, jenis pengajuan, status harian`.

---

## Tahap 13: Verifikasi akhir dan laporan

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact          # full suite, SEKALI
php artisan route:list --name=koreksi
php artisan migrate:status | tail -5
git status --short                  # bersih
git log --oneline -14
```
Merah baru yang tidak ada di baseline Tahap 1: jangan diperbaiki sembarangan; laporkan nama uji dan pesan error.

### Laporan akhir (wajib, format ini)
1. Commit dan file per tahap.
2. Hasil uji (perintah, lulus/gagal), merah baseline, merah baru.
3. Uji lama yang diubah (nama + alasan).
4. Jawaban pemeriksaan Tahap 1 (no. 1-6), termasuk `match` enum yang ditambah arm dan file view Permohonan pegawai.
5. Penyimpangan dari instruksi dan alasannya (kosong bila tidak ada).
6. Hal yang **tidak bisa diverifikasi** tanpa browser/perangkat: tampilan form tiga mode baru, tombol di modal Riwayat, header "Lupa absen satu hari", halaman detail admin, e2e Playwright yang tidak dijalankan.
7. Catatan perilaku untuk pemilik produk: tombol footer modal Riwayat disembunyikan seluruhnya bila Clock In punya pengajuan koreksi menunggu (termasuk "Lupa mulai lembur"); untuk tanggal lampau, proyek yang kini tidak aktif tidak bisa dipilih pada lupa absen satu hari (keterbatasan yang sudah tercatat di desain bagian 11).

## Di luar cakupan Bagian 2 (jangan dikerjakan)
Penguncian periode atau batas umur catatan, peran/izin baru, dependensi baru, perubahan alur absen normal, notifikasi baru ke admin, perubahan jam/lokasi oleh admin saat menyetujui, serta seluruh isi Bagian 2 dokumen Hermes lama (lampiran 2 MB + kompresi, catatan penolakan wajib, `ValidationFromAbort`, `abort(422)` → pesan form).
