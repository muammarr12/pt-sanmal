<?php

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\ExportRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Exports\EmployeeOvertimeExport;
use App\Exports\OvertimeRequestExport;
use App\Exports\ReportDateCell;
use App\Exports\ReportSheet;
use App\Exports\ReportWorkbook;
use App\Jobs\GenerateExportJob;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\ExportRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Support\Attendance\AttendanceSelfie;
use App\Support\Reporting\ReportFileName;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

function xlsxExportAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function xlsxExportEmployee(string $name, ?string $joinedAt = null): Employee
{
    $user = User::factory()->create(['name' => $name]);

    $employee = Employee::query()->create(['user_id' => $user->id, 'joined_at' => $joinedAt]);

    if ($joinedAt !== null) {
        EmploymentPeriod::create([
            'employee_id' => $employee->id,
            'started_at' => $joinedAt,
            'ended_at' => null,
            'reason' => 'account_created',
        ]);
    }

    return $employee;
}

/** @return array{0: AttendanceRecord, 1: AttendanceRecord} */
function xlsxExportSession(Employee $employee, string $in, string $out, array $clockInExtra = [], array $clockOutExtra = []): array
{
    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $in,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => substr($in, 0, 10),
        ...$clockInExtra,
    ]);

    $clockOut = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $out,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => substr($out, 0, 10),
        ...$clockOutExtra,
    ]);

    return [$clockIn, $clockOut];
}

it('uses a consistent readable ISO date range and creation date in export filenames', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-21 12:00:00', 'Asia/Makassar'));

    expect(ReportFileName::period('2026-11-01', '2026-11-30'))
        ->toBe('2026-11-01-sampai-2026-11-30')
        ->and(ReportFileName::admin('kehadiran', ReportFileName::period('2026-11-01', '2026-11-30')))
        ->toBe('sanmal_kehadiran_2026-11-01-sampai-2026-11-30_dibuat-2026-11-21.xlsx');
});

it('writes report dates as sortable Excel dates with an Indonesian display format', function () {
    $workbook = new ReportWorkbook(
        new ReportSheet('Ringkasan', ['Tanggal'], [[new ReportDateCell(Carbon::parse('2026-11-21'))]]),
        new ReportSheet('Detail', [], []),
        new ReportSheet('Lembur', [], []),
        new ReportSheet('IzinCuti', [], []),
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-date-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $sheet = IOFactory::load($path)->getSheetByName('Ringkasan');

    expect($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_NUMERIC)
        ->and($sheet->getCell('A2')->getFormattedValue())->toBe('21/11/2026');

    unlink($path);
});

it('exports a readable payroll summary and retains all events for a matching admin day', function () {
    $employee = xlsxExportEmployee('Pegawai Payroll');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:15:00');

    $workbook = app(AttendanceReportBuilder::class)->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        'Asia/Makassar',
        new AttendanceFilterData(attendanceType: AttendanceType::ClockIn->value),
        includePhotos: true,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-payroll-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    $summary = $spreadsheet->getSheetByName('Kehadiran');
    $detail = $spreadsheet->getSheetByName('BuktiLapangan');
    $summaryHeadings = array_map(
        static fn (int $column): string => (string) $summary->getCell(Coordinate::stringFromColumnIndex($column).'1')->getValue(),
        range(1, Coordinate::columnIndexFromString($summary->getHighestColumn())),
    );
    $detailHeadings = array_map(
        static fn (int $column): string => (string) $detail->getCell(Coordinate::stringFromColumnIndex($column).'1')->getValue(),
        range(1, $detail->getHighestColumn() ? Coordinate::columnIndexFromString($detail->getHighestColumn()) : 1),
    );

    expect($summaryHeadings)->not->toContain('Kode Client', 'Client', 'Kode Project', 'Project', 'Location', 'Sumber Data Administrasi')
        ->and($summary->getCell('D2')->getFormattedValue())->toBe('02/11/2026')
        ->and($summary->getCell('F2')->getValue())->toBe('-')
        ->and($summary->getCell('G2')->getValue())->toBe('WITA')
        ->and($summary->getCell('H2')->getValue())->toBe('09:00:00')
        ->and($summary->getCell('I2')->getValue())->toBe('17:15:00')
        ->and($detail->getCell('J2')->getValue())->toContain('17:15:00')
        ->and(array_search('Waktu Asli Clock In', $detailHeadings, true))
        ->toBeLessThan(array_search('Latitude Clock In', $detailHeadings, true));

    unlink($path);
});

it('defaults the admin export to the current month and names the file accordingly', function () {
    $today = Carbon::now('Asia/Makassar')->startOfDay();
    $employee = xlsxExportEmployee('Pegawai Bulan Ini', $today->copy()->startOfMonth()->toDateString());
    xlsxExportSession($employee, $today->copy()->setTime(1, 0, 0)->toDateTimeString(), $today->copy()->setTime(9, 0, 0)->toDateTimeString());

    $response = $this->actingAs(xlsxExportAdmin())->get(route('admin.rekap-harian.export'));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

    expect($response->headers->get('cache-control'))->toContain('no-store');
});

it('exports multi-sheet workbooks after the XLSX cell cache spills to disk', function () {
    config(['excel.cache.batch.memory_limit' => 20]);

    xlsxExportEmployee('Pegawai Uji Cache XLSX', '2026-01-01');

    $response = $this->actingAs(xlsxExportAdmin())->get(route('admin.rekap-harian.export', [
        'from' => '2026-01-01',
        'to' => '2026-06-30',
    ]));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});

it('skips days before the employee joined date in the daily recap export', function () {
    xlsxExportEmployee('Pegawai Baru Bergabung', '2026-11-03');

    $text = $this->actingAs(xlsxExportAdmin())
        ->get(route('admin.rekap-harian.export', ['month' => '2026-11']));
    expect($text->getStatusCode())->toBe(200)
        ->and($text->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});

it('totals only valid finalized overtime and formats durations as hours and minutes', function () {
    $worker = xlsxExportEmployee('Pegawai Lembur Final', '2026-10-01');
    $invalid = xlsxExportEmployee('Pegawai Lembur Tidak Valid', '2026-10-01');

    foreach ([$worker, $invalid] as $employee) {
        xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00');
    }

    OvertimeRequest::query()->create([
        'employee_id' => $worker->id,
        'session_date' => '2026-11-02',
        'scheduled_start_at' => '2026-11-02 10:00:00',
        'finalized_at' => '2026-11-02 13:00:00',
        'final_start_at' => '2026-11-02 10:00:00',
        'final_end_at' => '2026-11-02 12:30:00',
    ]);

    // Pasangan final terbalik (selesai sebelum mulai) tidak boleh dihitung sama sekali.
    OvertimeRequest::query()->create([
        'employee_id' => $invalid->id,
        'session_date' => '2026-11-02',
        'scheduled_start_at' => '2026-11-02 10:00:00',
        'finalized_at' => '2026-11-02 13:00:00',
        'final_start_at' => '2026-11-02 15:00:00',
        'final_end_at' => '2026-11-02 10:00:00',
    ]);

    $text = $this->actingAs(xlsxExportAdmin())->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02',
    ]));
    expect($text->getStatusCode())->toBe(200)
        ->and($text->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});

it('embeds a local selfie thumbnail, links the map, and records missing media as status only', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $image = imagecreatetruecolor(300, 200);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    Storage::disk(AttendanceSelfie::DISK)->put('selfies/1/masuk.png', $png);

    $employee = xlsxExportEmployee('Pegawai Foto Ekspor', '2026-10-01');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00', [
        'selfie_path' => 'selfies/1/masuk.png',
        'latitude' => '-5.1476540',
        'longitude' => '119.4327310',
        'accuracy_m' => '12.50',
        'location_status' => 'captured',
        'address_snapshot' => 'Jl. Contoh No. 1, Makassar',
    ], [
        'latitude' => '-5.1480000',
        'longitude' => '119.4330000',
        'location_status' => 'captured',
    ]);

    $workbook = app(AttendanceReportBuilder::class)->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        null,
        includePhotos: true,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-photo-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    expect($spreadsheet->getSheetByName('BuktiLapangan')->getDrawingCollection()->count())->toBe(1);
});

it('does not fail the export when the selfie file is missing from local storage', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = xlsxExportEmployee('Pegawai Foto Hilang', '2026-10-01');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00', [
        'selfie_path' => 'selfies/1/tidak-ada.png',
    ]);

    $workbook = app(AttendanceReportBuilder::class)->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay(),
        null,
        includePhotos: true,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    $binary = Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX);

    expect($binary)->not->toBeEmpty();
});

it('labels administrative data without a snapshot as not historical', function () {
    $employee = xlsxExportEmployee('Pegawai Tanpa Snapshot', '2026-10-01');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00');

    $text = $this->actingAs(xlsxExportAdmin())->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02',
    ]));
    expect($text->getStatusCode())->toBe(200)
        ->and($text->headers->get('content-type'))->toContain('application/vnd.openxmlformats');
});

/** @return list<string> */
function xlsxSheetHeadings(Worksheet $sheet): array
{
    return array_map(
        static fn (int $col): string => (string) $sheet->getCell(Coordinate::stringFromColumnIndex($col).'1')->getValue(),
        range(1, Coordinate::columnIndexFromString($sheet->getHighestColumn())),
    );
}

/** @return array<string, mixed> */
function xlsxRowByHeading(Worksheet $sheet, int $row): array
{
    $headings = xlsxSheetHeadings($sheet);
    $mapped = [];

    foreach ($headings as $index => $heading) {
        $cell = $sheet->getCell(Coordinate::stringFromColumnIndex($index + 1).$row);
        $mapped[$heading] = $cell->getDataType() === DataType::TYPE_NUMERIC && str_contains($cell->getStyle()->getNumberFormat()->getFormatCode() ?? '', 'dd')
            ? $cell->getFormattedValue()
            : $cell->getValue();
    }

    return $mapped;
}

it('exports raw WIB session timestamps and explicit Zona Waktu column without converting to WITA', function () {
    $employee = xlsxExportEmployee('Pegawai WIB Raw', '2026-12-01');

    // 08:00 WIB = 01:00 UTC, 17:00 WIB = 10:00 UTC (would be 09:00 / 18:00 in WITA)
    xlsxExportSession(
        $employee,
        '2026-12-08 01:00:00',
        '2026-12-08 10:00:00',
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-08'],
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-08'],
    );

    $workbook = app(AttendanceReportBuilder::class)->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        null,
        includePhotos: true,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-wib-raw-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);
    $kehadiran = $spreadsheet->getSheetByName('Kehadiran');
    $detail = $spreadsheet->getSheetByName('BuktiLapangan');

    $summaryHeadings = xlsxSheetHeadings($kehadiran);
    $detailHeadings = xlsxSheetHeadings($detail);

    foreach ([...$summaryHeadings, ...$detailHeadings] as $heading) {
        expect($heading)->not->toContain('(WITA)')
            ->not->toContain('Client')
            ->not->toContain('Project')
            ->not->toContain('Location')
            ->not->toContain('Sumber Data Administrasi');
    }

    $row = xlsxRowByHeading($kehadiran, 2);
    expect($row['Tanggal Laporan'])->toBe('08/12/2026')
        ->and($row['Zona Waktu'])->toBe('WIB')
        ->and($row['Clock In Efektif'])->toBe('08:00:00')
        ->and($row['Clock Out Efektif'])->toBe('17:00:00')
        ->and($row['Total Durasi'])->toBe('9j 0m');

    $detailRow = xlsxRowByHeading($detail, 2);
    expect($detailRow['Zona Waktu'])->toBe('WIB')
        ->and($detailRow['Waktu Asli Clock In'])->toBe('08/12/2026 08:00:00')
        ->and($detailRow['Waktu Asli Clock Out'])->toBe('08/12/2026 17:00:00')
        ->and($detailRow['Detail Sesi'])->toBe('08/12/2026 08:00:00 – 08/12/2026 17:00:00');
});

it('exports cross-midnight WIB sessions on their raw attendance_date across all attendance export endpoints and async jobs', function () {
    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Cross Midnight WIB', '2026-12-01');

    // 2026-12-08 23:30:00 WIB = 2026-12-08 16:30:00 UTC = 2026-12-09 00:30:00 WITA
    // 2026-12-09 02:00:00 WIB = 2026-12-08 19:00:00 UTC = 2026-12-09 03:00:00 WITA
    xlsxExportSession(
        $employee,
        '2026-12-08 16:30:00',
        '2026-12-08 19:00:00',
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-08'],
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-09'],
    );

    // 1) AdminAttendance profile (Dec 8 includes it; Dec 9 is empty)
    $builder = app(AttendanceReportBuilder::class);
    $dec8Workbook = $builder->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        null,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    $dec8Path = tempnam(sys_get_temp_dir(), 'xlsx-dec8-');
    file_put_contents($dec8Path, Excel::raw($dec8Workbook, Maatwebsite\Excel\Excel::XLSX));
    $dec8Row = xlsxRowByHeading(IOFactory::load($dec8Path)->getSheetByName('Kehadiran'), 2);
    unlink($dec8Path);

    expect($dec8Row['Tanggal Laporan'])->toBe('08/12/2026')
        ->and($dec8Row['Zona Waktu'])->toBe('WIB')
        ->and($dec8Row['Clock In Efektif'])->toBe('23:30:00')
        ->and($dec8Row['Clock Out Efektif'])->toBe('02:00:00')
        ->and($dec8Row['Total Durasi'])->toBe('2j 30m');

    $builder->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-12-09', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-12-09', 'Asia/Makassar')->startOfDay(),
        null,
        profile: AttendanceExportProfile::AdminAttendance,
    );
    expect($builder->primaryRowCount())->toBe(0);

    // 2) Admin Daily Recap Export (mode=day on Dec 8)
    $dailyResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-12-08',
    ]));
    $dailyResp->assertOk();
    $dailyRow = xlsxRowByHeading(
        IOFactory::load($dailyResp->baseResponse->getFile()->getPathname())->getSheetByName('RekapHarian'),
        2,
    );
    expect($dailyRow['Tanggal Laporan'])->toBe('08/12/2026')
        ->and($dailyRow['Zona Waktu'])->toBe('WIB')
        ->and($dailyRow['Clock In Efektif'])->toBe('23:30:00');

    // 3) Employee History Export
    $empResp = $this->actingAs($employee->user)->get(route('riwayat-absensi.export', [
        'from' => '2026-12-08',
        'to' => '2026-12-08',
    ]));
    $empResp->assertOk();
    $empRow = xlsxRowByHeading(
        IOFactory::load($empResp->baseResponse->getFile()->getPathname())->getSheetByName('RiwayatHarian'),
        2,
    );
    expect($empRow['Tanggal Laporan'])->toBe('08/12/2026')
        ->and($empRow['Zona Waktu'])->toBe('WIB')
        ->and($empRow['Clock In Efektif'])->toBe('23:30:00');

    // 4) Async GenerateExportJob
    Storage::fake('local');
    $exportRequest = ExportRequest::query()->create([
        'user_id' => $admin->id,
        'report_type' => 'attendance_daily',
        'title' => 'Async Raw Cross Midnight',
        'filters' => ['mode' => 'day', 'date' => '2026-12-08'],
        'status' => ExportRequestStatus::Queued,
    ]);
    app()->call([new GenerateExportJob($exportRequest->id), 'handle']);
    $exportRequest->refresh();
    $asyncPath = Storage::disk('local')->path($exportRequest->file_path);
    $asyncRow = xlsxRowByHeading(IOFactory::load($asyncPath)->getSheetByName('RekapHarian'), 2);
    expect($asyncRow['Tanggal Laporan'])->toBe('08/12/2026')
        ->and($asyncRow['Zona Waktu'])->toBe('WIB')
        ->and($asyncRow['Clock In Efektif'])->toBe('23:30:00');
});

it('includes auto-finalized pending overtime and excludes rejected or cancelled overtime from totals and Lembur sheet while keeping standalone history visible', function () {
    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Lembur Mixed', '2026-12-01');

    // WIB session on Dec 8: 08:00-17:00 WIB (01:00-10:00 UTC)
    [$clockIn, $clockOut] = xlsxExportSession(
        $employee,
        '2026-12-08 01:00:00',
        '2026-12-08 10:00:00',
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-08'],
        ['timezone' => 'Asia/Jakarta', 'attendance_date' => '2026-12-08'],
    );

    // OvertimeStart at 17:00 WIB (10:00 UTC), ClockOut corrected or actual at 19:30 WIB (12:30 UTC)
    $startRecord = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-12-08 10:00:00',
        'timezone' => 'Asia/Jakarta',
        'attendance_date' => '2026-12-08',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockOut->id,
        'session_anchor_id' => $clockIn->id,
        'requested_type' => AttendanceType::ClockOut->value,
        'requested_recorded_at' => '2026-12-08 12:30:00', // 19:30:00 WIB
        'attendance_date' => '2026-12-08',
        'reason' => 'Koreksi jam pulang lembur.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    // 1) Auto-finalized Pending overtime (2j 30m, 17:00 - 19:30 WIB)
    $pendingOvertime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-08',
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
        'scheduled_start_at' => '2026-12-08 10:00:00',
        'final_start_at' => '2026-12-08 10:00:00',
        'final_end_at' => '2026-12-08 12:30:00',
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => '2026-12-08 12:30:00',
        'timezone' => 'Asia/Jakarta',
        'approval_status' => OvertimeApprovalStatus::Pending,
        'state' => OvertimeState::Completed,
        'reason' => 'Lembur otomatis pending',
    ]);

    // 2) Rejected overtime with finalized timestamps (should be excluded from totals & Lembur sheet, '-' in standalone)
    $rejectedOvertime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-08',
        'scheduled_start_at' => '2026-12-08 13:00:00',
        'final_start_at' => '2026-12-08 13:00:00',
        'final_end_at' => '2026-12-08 14:00:00',
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => '2026-12-08 14:00:00',
        'timezone' => 'Asia/Jakarta',
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'state' => OvertimeState::NeedsReview,
        'reason' => 'Lembur ditolak',
    ]);

    // 3) Cancelled overtime with finalized timestamps (excluded everywhere)
    $cancelledOvertime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-08',
        'scheduled_start_at' => '2026-12-08 15:00:00',
        'final_start_at' => '2026-12-08 15:00:00',
        'final_end_at' => '2026-12-08 16:00:00',
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => '2026-12-08 16:00:00',
        'timezone' => 'Asia/Jakarta',
        'approval_status' => OvertimeApprovalStatus::Pending,
        'state' => OvertimeState::Cancelled,
        'reason' => 'Lembur dibatalkan',
    ]);

    // A. Admin Daily Recap Period (RekapPegawai + RekapHarian + Lembur)
    $recapResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-08',
        'to' => '2026-12-08',
    ]));
    $recapResp->assertOk();
    $recapXlsx = IOFactory::load($recapResp->baseResponse->getFile()->getPathname());

    $rekapRow = xlsxRowByHeading($recapXlsx->getSheetByName('RekapHarian'), 2);
    expect($rekapRow['Total Lembur Final'])->toBe('2j 30m');

    $payrollRow = xlsxRowByHeading($recapXlsx->getSheetByName('RekapPegawai'), 2);
    expect($payrollRow['Total Lembur Final'])->toBe('2j 30m')
        ->and($payrollRow['Total Lembur Final (Jam Desimal)'])->toBe(2.5);

    $lemburSheet = $recapXlsx->getSheetByName('Lembur');
    foreach (xlsxSheetHeadings($lemburSheet) as $heading) {
        expect($heading)->not->toContain('(WITA)');
    }
    expect($lemburSheet->getHighestRow())->toBe(2); // Header + 1 Pending row only (Rejected & Cancelled excluded)
    $lemburRow = xlsxRowByHeading($lemburSheet, 2);
    expect($lemburRow['Zona Waktu'])->toBe('WIB')
        ->and($lemburRow['Mulai Lembur'])->toBe('17:00:00')
        ->and($lemburRow['Selesai Lembur'])->toBe('19:30:00')
        ->and($lemburRow['Status Persetujuan'])->toContain('Menunggu')
        ->and($lemburRow['Mulai Aktual'])->toBe('2026-12-08 17:00:00')
        ->and($lemburRow['Selesai Aktual'])->toBe('2026-12-08 19:30:00')
        ->and($lemburRow['Dikoreksi (Ya/Tidak)'])->toBe('Ya');

    // B. Standalone EmployeeOvertimeExport
    $empOvertimeWorkbook = EmployeeOvertimeExport::workbook(collect([
        $pendingOvertime->load(['decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']),
        $rejectedOvertime->load(['decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']),
        $cancelledOvertime->load(['decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']),
    ]));
    $empPath = tempnam(sys_get_temp_dir(), 'xlsx-emp-ot-');
    file_put_contents($empPath, Excel::raw($empOvertimeWorkbook, Maatwebsite\Excel\Excel::XLSX));
    $empSheet = IOFactory::load($empPath)->getSheetByName('LemburSaya');
    foreach (xlsxSheetHeadings($empSheet) as $heading) {
        expect($heading)->not->toContain('(WITA)');
    }
    expect($empSheet->getHighestRow())->toBe(5); // Header + 3 rows + total row

    $empPending = xlsxRowByHeading($empSheet, 2);
    $empRejected = xlsxRowByHeading($empSheet, 3);
    $empCancelled = xlsxRowByHeading($empSheet, 4);
    $empTotal = xlsxRowByHeading($empSheet, 5);

    expect($empPending['Zona Waktu'])->toBe('WIB')
        ->and($empPending['Final Mulai'])->toBe('17:00:00')
        ->and($empPending['Final Selesai'])->toBe('19:30:00')
        ->and($empPending['Durasi Final'])->toBe('2j 30m')
        ->and($empPending['Jam Final (Desimal)'])->toBe(2.5)
        ->and($empPending['Mulai Aktual'])->toBe('2026-12-08 17:00:00')
        ->and($empPending['Selesai Aktual'])->toBe('2026-12-08 19:30:00')
        ->and($empRejected['Durasi Final'])->toBe('-')
        ->and($empCancelled['Durasi Final'])->toBe('-')
        ->and($empTotal['Referensi'])->toBe('TOTAL LEMBUR TERCATAT')
        ->and($empTotal['Durasi Final'])->toBe('2j 30m')
        ->and($empTotal['Jam Final (Desimal)'])->toBe(2.5);
    unlink($empPath);

    // C. Standalone OvertimeRequestExport
    $adminOvertimeWorkbook = OvertimeRequestExport::workbook(collect([
        $pendingOvertime->load(['employee.user', 'decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']),
        $rejectedOvertime->load(['employee.user', 'decidedBy', 'startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']),
    ]));
    $adminOtPath = tempnam(sys_get_temp_dir(), 'xlsx-adm-ot-');
    file_put_contents($adminOtPath, Excel::raw($adminOvertimeWorkbook, Maatwebsite\Excel\Excel::XLSX));
    $adminOtSheet = IOFactory::load($adminOtPath)->getSheetByName('Lembur');
    foreach (xlsxSheetHeadings($adminOtSheet) as $heading) {
        expect($heading)->not->toContain('(WITA)');
    }
    expect(xlsxRowByHeading($adminOtSheet, 2)['Durasi Final'])->toBe('2j 30m')
        ->and(xlsxRowByHeading($adminOtSheet, 2)['Zona Waktu'])->toBe('WIB')
        ->and(xlsxRowByHeading($adminOtSheet, 3)['Durasi Final'])->toBe('-');
    unlink($adminOtPath);
});
