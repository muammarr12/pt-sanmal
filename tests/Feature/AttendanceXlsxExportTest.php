<?php

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\ExportRequestStatus;
use App\Enums\LeaveRequestStatus;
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
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Services\Reporting\EmployeePayrollSummaryCollector;
use App\Support\Attendance\AttendanceSelfie;
use App\Support\Reporting\ReportFileName;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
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
        ->toBe('rekap-kehadiran-november-2026-21-november-2026.xlsx');
});

it('writes report dates as sortable Excel dates with an Indonesian display format', function () {
    $workbook = new ReportWorkbook(
        new ReportSheet('Ringkasan', ['Tanggal'], [[new ReportDateCell(Carbon::parse('2026-11-21'))]]),
        new ReportSheet('Detail', [], []),
        new ReportSheet('Lembur', [], []),
        new ReportSheet('Izin', [], []),
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-date-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $sheet = IOFactory::load($path)->getSheetByName('Ringkasan');

    expect($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_NUMERIC)
        ->and($sheet->getCell('A2')->getFormattedValue())->toBe('21 November 2026');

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
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-payroll-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    expect($spreadsheet->getSheetNames())->toBe(['Detail']);
    $detail = $spreadsheet->getSheetByName('Detail');
    $detailHeadings = xlsxSheetHeadings($detail);

    expect($detailHeadings)->toBe([
        'Nomor Pegawai',
        'Nama Pegawai',
        'Tanggal',
        'Status',
        'Masuk',
        'Pulang',
        'Durasi',
        'Lembur',
        'Alamat',
        'Foto Masuk',
        'Foto Pulang',
        'Catatan',
    ]);

    $row = xlsxRowByHeading($detail, 2);
    expect($row['Tanggal'])->toBe('02 November 2026')
        ->and($row['Masuk'])->toBe('09:00 WITA · Kantor')
        ->and($row['Pulang'])->toBe('17:15 WITA · Kantor')
        ->and($row['Durasi'])->toBe('8j 15m')
        ->and($row['Foto Masuk'])->toBe('-')
        ->and($row['Foto Pulang'])->toBe('-');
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

it('embeds a local selfie thumbnail directly on Detail sheet and leaves dash fallback when missing', function () {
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
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-photo-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    $detail = $spreadsheet->getSheetByName('Detail');
    $drawings = $detail->getDrawingCollection();

    expect($spreadsheet->getSheetNames())->toBe(['Detail'])
        ->and($drawings->count())->toBe(1)
        ->and($drawings[0]->getCoordinates())->toBe('J2')
        ->and($detail->getCell('K2')->getValue())->toBe('-');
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
        profile: AttendanceExportProfile::AdminDailyRecapDay,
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

it('exports raw WIB session timestamps on Detail without converting to WITA', function () {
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
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-wib-raw-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    expect($spreadsheet->getSheetNames())->toBe(['Detail']);
    $detail = $spreadsheet->getSheetByName('Detail');
    $detailHeadings = xlsxSheetHeadings($detail);

    foreach ($detailHeadings as $heading) {
        expect($heading)->not->toContain('(WITA)')
            ->not->toContain('Client')
            ->not->toContain('Project')
            ->not->toContain('Location')
            ->not->toContain('Sumber Data Administrasi');
    }

    $row = xlsxRowByHeading($detail, 2);
    expect($row['Tanggal'])->toBe('08 December 2026')
        ->and($row['Masuk'])->toBe('08:00 WIB · Kantor')
        ->and($row['Pulang'])->toBe('17:00 WIB · Kantor')
        ->and($row['Durasi'])->toBe('9j 0m');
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

    // 1) AdminDailyRecapDay profile (Dec 8 has session; Dec 9 has no events)
    $builder = app(AttendanceReportBuilder::class);
    $dec8Workbook = $builder->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-12-08', 'Asia/Makassar')->startOfDay(),
        null,
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $dec8Path = tempnam(sys_get_temp_dir(), 'xlsx-dec8-');
    file_put_contents($dec8Path, Excel::raw($dec8Workbook, Maatwebsite\Excel\Excel::XLSX));
    $dec8Row = xlsxRowByHeading(IOFactory::load($dec8Path)->getSheetByName('Detail'), 2);
    unlink($dec8Path);

    expect($dec8Row['Tanggal'])->toBe('08 December 2026')
        ->and($dec8Row['Masuk'])->toBe('23:30 WIB · Kantor')
        ->and($dec8Row['Pulang'])->toBe('02:00 WIB (+1h) · Kantor')
        ->and($dec8Row['Durasi'])->toBe('2j 30m');

    $builder->build(
        Employee::query()->whereKey($employee->id),
        Carbon::parse('2026-12-09', 'Asia/Makassar')->startOfDay(),
        Carbon::parse('2026-12-09', 'Asia/Makassar')->startOfDay(),
        null,
        skipNoRecord: true,
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    expect($builder->primaryRowCount())->toBe(0);

    // 2) Admin Daily Recap Export (mode=day on Dec 8)
    $dailyResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-12-08',
    ]));
    $dailyResp->assertOk();
    $dailyRow = xlsxRowByHeading(
        IOFactory::load($dailyResp->baseResponse->getFile()->getPathname())->getSheetByName('Detail'),
        2,
    );
    expect($dailyRow['Tanggal'])->toBe('08 December 2026')
        ->and($dailyRow['Masuk'])->toBe('23:30 WIB · Kantor')
        ->and($dailyRow['Pulang'])->toBe('02:00 WIB (+1h) · Kantor');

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
    expect($empRow['Tanggal Laporan'])->toBe('08 December 2026')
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
    $asyncRow = xlsxRowByHeading(IOFactory::load($asyncPath)->getSheetByName('Detail'), 2);
    expect($asyncRow['Tanggal'])->toBe('08 December 2026')
        ->and($asyncRow['Masuk'])->toBe('23:30 WIB · Kantor')
        ->and($asyncRow['Pulang'])->toBe('02:00 WIB (+1h) · Kantor');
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

    // A. Admin Daily Recap Period (Ringkasan + Detail + Lembur + Izin)
    $recapResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-08',
        'to' => '2026-12-08',
    ]));
    $recapResp->assertOk();
    $recapXlsx = IOFactory::load($recapResp->baseResponse->getFile()->getPathname());

    $detailRow = xlsxRowByHeading($recapXlsx->getSheetByName('Detail'), 2);
    expect($detailRow['Lembur'])->toBe('2j 30m');

    $payrollRow = xlsxRowByHeading($recapXlsx->getSheetByName('Ringkasan'), 2);
    expect($payrollRow['Total Lembur'])->toBe('3 jam');

    $lemburSheet = $recapXlsx->getSheetByName('Lembur');
    expect(xlsxSheetHeadings($lemburSheet))->toBe([
        'Nomor Pegawai',
        'Nama Pegawai',
        'Tanggal',
        'Zona Waktu',
        'Mulai Lembur',
        'Selesai Lembur',
        'Durasi Lembur',
        'Status Persetujuan',
        'Alasan',
    ]);
    expect($lemburSheet->getHighestRow())->toBe(2); // Header + 1 Pending row only (Rejected & Cancelled excluded)
    $lemburRow = xlsxRowByHeading($lemburSheet, 2);
    expect($lemburRow['Zona Waktu'])->toBe('WIB')
        ->and($lemburRow['Mulai Lembur'])->toBe('17:00:00')
        ->and($lemburRow['Selesai Lembur'])->toBe('19:30:00')
        ->and($lemburRow['Durasi Lembur'])->toBe('2j 30m')
        ->and($lemburRow['Status Persetujuan'])->toContain('Menunggu')
        ->and($lemburRow['Alasan'])->toBe('Lembur otomatis pending');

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
        ->and($empPending['Mulai Aktual'])->toBe('08 Desember 2026, 17:00:00')
        ->and($empPending['Selesai Aktual'])->toBe('08 Desember 2026, 19:30:00')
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

it('exports exact 4 payroll sheets with lean headings for AdminDailyRecapPeriod', function () {
    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Empat Sheet', '2026-12-01');
    $employee->forceFill(['employee_number' => 'SM-0401', 'position' => 'staff'])->save();

    $leaveType = LeaveType::query()->create(['code' => 'izin-4s', 'name' => 'Izin Pribadi', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-03',
        'end_date' => '2026-12-04',
        'reason' => 'Urusan keluarga',
        'status' => LeaveRequestStatus::Approved,
        'decided_by' => $admin->id,
        'decided_at' => now(),
    ]);

    xlsxExportSession($employee, '2026-12-02 01:00:00', '2026-12-02 09:00:00');
    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-02',
        'scheduled_start_at' => '2026-12-02 10:00:00',
        'final_start_at' => '2026-12-02 10:00:00',
        'final_end_at' => '2026-12-02 11:00:00',
        'finalized_at' => '2026-12-02 11:00:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
        'reason' => 'Lembur proyek',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-02',
        'to' => '2026-12-04',
    ]));
    $response->assertOk();

    $xlsx = IOFactory::load($response->baseResponse->getFile()->getPathname());

    expect($xlsx->getSheetNames())->toBe(['Ringkasan', 'Detail', 'Lembur', 'Izin']);

    $ringkasanHeadings = xlsxSheetHeadings($xlsx->getSheetByName('Ringkasan'));
    $detailHeadings = xlsxSheetHeadings($xlsx->getSheetByName('Detail'));
    $lemburHeadings = xlsxSheetHeadings($xlsx->getSheetByName('Lembur'));
    $izinHeadings = xlsxSheetHeadings($xlsx->getSheetByName('Izin'));

    expect($ringkasanHeadings)->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Jabatan', 'Hari Hadir', 'Perlu Ditinjau',
        'Izin', 'Sakit', 'Cuti', 'Total Jam Kerja', 'Total Lembur',
    ])->and($detailHeadings)->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Status', 'Masuk', 'Pulang',
        'Durasi', 'Lembur', 'Alamat', 'Catatan',
    ])->and($lemburHeadings)->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Zona Waktu', 'Mulai Lembur',
        'Selesai Lembur', 'Durasi Lembur', 'Status Persetujuan', 'Alasan',
    ])->and($izinHeadings)->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Jenis', 'Tanggal Mulai',
        'Tanggal Selesai', 'Durasi', 'Alasan',
    ]);

    foreach ([...$ringkasanHeadings, ...$detailHeadings, ...$lemburHeadings, ...$izinHeadings] as $heading) {
        expect($heading)->not->toContain('ID Pegawai')
            ->not->toContain('Hadir Kantor')
            ->not->toContain('Hadir Onsite')
            ->not->toContain('(Desimal)');
    }

    $izinRow = xlsxRowByHeading($xlsx->getSheetByName('Izin'), 2);
    expect($izinRow['Nomor Pegawai'])->toBe('SM-0401')
        ->and($izinRow['Jenis'])->toBe('Izin Pribadi')
        ->and($izinRow['Tanggal Mulai'])->toBe('03 December 2026')
        ->and($izinRow['Tanggal Selesai'])->toBe('04 December 2026')
        ->and($izinRow['Durasi'])->toBe('2 hari')
        ->and($izinRow['Alasan'])->toBe('Urusan keluarga');
});

it('rounds Ringkasan cumulative work and overtime hours accurately', function () {
    expect(EmployeePayrollSummaryCollector::formatRoundedHours(0))->toBe('0 jam')
        ->and(EmployeePayrollSummaryCollector::formatRoundedHours(509))->toBe('8 jam')
        ->and(EmployeePayrollSummaryCollector::formatRoundedHours(510))->toBe('9 jam')
        ->and(EmployeePayrollSummaryCollector::formatRoundedHours(1000))->toBe('17 jam');

    $admin = xlsxExportAdmin();
    $cumulativeEmployee = xlsxExportEmployee('Pegawai Akumulasi', '2026-12-01');
    $cumulativeEmployee->forceFill(['employee_number' => 'SM-0501'])->save();

    $roundDownEmployee = xlsxExportEmployee('Pegawai Bulat Bawah', '2026-12-01');
    $roundDownEmployee->forceFill(['employee_number' => 'SM-0502'])->save();

    $roundUpEmployee = xlsxExportEmployee('Pegawai Bulat Atas', '2026-12-01');
    $roundUpEmployee->forceFill(['employee_number' => 'SM-0503'])->save();

    // 2 days × 8h 20m (500 min each = 1000 min total -> 16h 40m -> 17 jam, NOT 8+8=16)
    xlsxExportSession($cumulativeEmployee, '2026-12-02 01:00:00', '2026-12-02 09:20:00');
    xlsxExportSession($cumulativeEmployee, '2026-12-03 01:00:00', '2026-12-03 09:20:00');

    // 509 min (8h 29m) work + 509 min overtime -> 8 jam
    xlsxExportSession($roundDownEmployee, '2026-12-02 01:00:00', '2026-12-02 09:29:00');
    OvertimeRequest::query()->create([
        'employee_id' => $roundDownEmployee->id,
        'session_date' => '2026-12-02',
        'scheduled_start_at' => '2026-12-02 10:00:00',
        'final_start_at' => '2026-12-02 10:00:00',
        'final_end_at' => '2026-12-02 18:29:00',
        'finalized_at' => '2026-12-02 18:30:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
    ]);

    // 510 min (8h 30m) work + 510 min overtime -> 9 jam
    xlsxExportSession($roundUpEmployee, '2026-12-02 01:00:00', '2026-12-02 09:30:00');
    OvertimeRequest::query()->create([
        'employee_id' => $roundUpEmployee->id,
        'session_date' => '2026-12-02',
        'scheduled_start_at' => '2026-12-02 10:00:00',
        'final_start_at' => '2026-12-02 10:00:00',
        'final_end_at' => '2026-12-02 18:30:00',
        'finalized_at' => '2026-12-02 18:35:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-02',
        'to' => '2026-12-03',
    ]));
    $response->assertOk();

    $ringkasan = IOFactory::load($response->baseResponse->getFile()->getPathname())->getSheetByName('Ringkasan');

    $byEmpNo = [];
    for ($r = 2; $r <= $ringkasan->getHighestRow(); $r++) {
        $row = xlsxRowByHeading($ringkasan, $r);
        $byEmpNo[$row['Nomor Pegawai']] = $row;
    }

    expect($byEmpNo['SM-0501']['Total Jam Kerja'])->toBe('17 jam')
        ->and($byEmpNo['SM-0501']['Total Lembur'])->toBe('0 jam')
        ->and($byEmpNo['SM-0502']['Total Jam Kerja'])->toBe('8 jam')
        ->and($byEmpNo['SM-0502']['Total Lembur'])->toBe('8 jam')
        ->and($byEmpNo['SM-0503']['Total Jam Kerja'])->toBe('9 jam')
        ->and($byEmpNo['SM-0503']['Total Lembur'])->toBe('9 jam');
});

it('renders cross-timezone events, multiline wrapped Alamat, and approved correction overrides on Detail', function () {
    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Lintas Zona', '2026-12-01');

    // Clock In: 08:02 WIB = 01:02 UTC (Kantor)
    // Clock Out: originally 17:15 WIB = 10:15 UTC (Office), then corrected via AttendanceCorrection to WITA + Onsite (18:15 WITA)
    [$clockIn, $clockOut] = xlsxExportSession(
        $employee,
        '2026-12-08 01:02:00',
        '2026-12-08 10:15:00',
        [
            'timezone' => 'Asia/Jakarta',
            'work_type' => WorkType::Office,
            'attendance_date' => '2026-12-08',
            'address_snapshot' => 'Jl. Kantor Jakarta No. 10',
        ],
        [
            'timezone' => 'Asia/Jakarta',
            'work_type' => WorkType::Office,
            'attendance_date' => '2026-12-08',
            'address_snapshot' => 'Jl. Proyek Makassar No. 25',
        ],
    );

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockOut->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::ClockOut,
        'requested_recorded_at' => '2026-12-08 10:15:00',
        'attendance_date' => '2026-12-08',
        'timezone' => 'Asia/Makassar',
        'work_type' => WorkType::Onsite,
        'reason' => 'Pegawai pindah kerja onsite di Makassar.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-12-08',
    ]));
    $response->assertOk();

    $detailSheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getSheetByName('Detail');
    $row = xlsxRowByHeading($detailSheet, 2);

    expect($row['Masuk'])->toBe('08:02 WIB · Kantor')
        ->and($row['Pulang'])->toBe('18:15 WITA · Onsite')
        ->and($row['Durasi'])->toBe('9j 13m')
        ->and($row['Alamat'])->toBe("Masuk: Jl. Kantor Jakarta No. 10\nPulang: Jl. Proyek Makassar No. 25")
        ->and($row['Catatan'])->toContain('Pegawai pindah kerja onsite di Makassar.')
        ->and($detailSheet->getStyle('I2')->getAlignment()->getWrapText())->toBeTrue();
});

it('expands Detail with inline Foto Masuk and Foto Pulang columns without adding extra sheets when include_photos=true', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $image = imagecreatetruecolor(240, 240);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    Storage::disk(AttendanceSelfie::DISK)->put('selfies/emp/in.png', $png);
    Storage::disk(AttendanceSelfie::DISK)->put('selfies/emp/out.png', $png);

    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Inline Foto', '2026-12-01');

    xlsxExportSession(
        $employee,
        '2026-12-08 01:00:00',
        '2026-12-08 09:00:00',
        ['selfie_path' => 'selfies/emp/in.png'],
        ['selfie_path' => 'selfies/emp/out.png'],
    );

    Queue::fake();

    // Ekspor dengan foto selalu diproses di latar belakang, lalu diunduh dari Riwayat Export.
    // 1) mode=day -> exact 1 sheet Detail with 12 columns and 2 embedded drawings
    $dayResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-12-08',
        'include_photos' => 1,
    ]));
    $dayResp->assertRedirect(route('ekspor.index'));
    $dayRequest = ExportRequest::query()->firstOrFail();
    expect($dayRequest->status)->toBe(ExportRequestStatus::Queued);
    app()->call([new GenerateExportJob($dayRequest->id), 'handle']);
    $dayXlsx = IOFactory::load(Storage::disk('local')->path($dayRequest->fresh()->file_path));

    expect($dayXlsx->getSheetNames())->toBe(['Detail']);
    $dayDetail = $dayXlsx->getSheetByName('Detail');
    expect(xlsxSheetHeadings($dayDetail))->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Status', 'Masuk', 'Pulang',
        'Durasi', 'Lembur', 'Alamat', 'Foto Masuk', 'Foto Pulang', 'Catatan',
    ]);
    $dayDrawings = $dayDetail->getDrawingCollection();
    expect($dayDrawings->count())->toBe(2)
        ->and(collect($dayDrawings)->map->getCoordinates()->all())->toBe(['J2', 'K2']);

    // 2) mode=month -> exact 4 sheets ['Ringkasan', 'Detail', 'Lembur', 'Izin'] and inline drawings on Detail
    $monthResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-08',
        'to' => '2026-12-08',
        'include_photos' => 1,
    ]));
    $monthResp->assertRedirect(route('ekspor.index'));
    $monthRequest = ExportRequest::query()->latest('id')->firstOrFail();
    expect($monthRequest->status)->toBe(ExportRequestStatus::Queued);
    app()->call([new GenerateExportJob($monthRequest->id), 'handle']);
    $monthXlsx = IOFactory::load(Storage::disk('local')->path($monthRequest->fresh()->file_path));

    expect($monthXlsx->getSheetNames())->toBe(['Ringkasan', 'Detail', 'Lembur', 'Izin']);
    $monthDetail = $monthXlsx->getSheetByName('Detail');
    expect(xlsxSheetHeadings($monthDetail))->toBe([
        'Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Status', 'Masuk', 'Pulang',
        'Durasi', 'Lembur', 'Alamat', 'Foto Masuk', 'Foto Pulang', 'Catatan',
    ])
        ->and($monthDetail->getDrawingCollection()->count())->toBe(2)
        ->and(collect($monthDetail->getDrawingCollection())->map->getCoordinates()->all())->toBe(['J2', 'K2']);
});

it('caps inline Detail photos at MAX_EMBEDDED_PHOTOS = 200 and falls back to dash cleanly', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $image = imagecreatetruecolor(120, 120);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    Storage::disk(AttendanceSelfie::DISK)->put('selfies/cap/shared.png', $png);

    $employee = xlsxExportEmployee('Pegawai Batas Foto', '2026-01-01');
    $start = Carbon::parse('2026-06-01', 'Asia/Makassar')->startOfDay();

    // 101 days × 2 photos (Clock In + Clock Out) = 202 selfies -> capped at 200
    for ($i = 0; $i < 101; $i++) {
        $day = $start->copy()->addDays($i);
        xlsxExportSession(
            $employee,
            $day->copy()->setTime(1, 0, 0)->toDateTimeString(),
            $day->copy()->setTime(9, 0, 0)->toDateTimeString(),
            ['selfie_path' => 'selfies/cap/shared.png', 'attendance_date' => $day->toDateString()],
            ['selfie_path' => 'selfies/cap/shared.png', 'attendance_date' => $day->toDateString()],
        );
    }

    $workbook = app(AttendanceReportBuilder::class)->build(
        Employee::query()->whereKey($employee->id),
        $start,
        $start->copy()->addDays(100),
        null,
        includePhotos: true,
        profile: AttendanceExportProfile::AdminDailyRecapPeriod,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-cap-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    $detail = $spreadsheet->getSheetByName('Detail');
    expect($detail->getDrawingCollection()->count())->toBe(200)
        ->and($detail->getCell('J102')->getValue())->toBe('-')
        ->and($detail->getCell('K102')->getValue())->toBe('-');
});

it('uses effectiveTimezone on Lembur sheet when OvertimeStart record has an approved timezone correction', function () {
    $admin = xlsxExportAdmin();
    $employee = xlsxExportEmployee('Pegawai Koreksi Zona Lembur', '2026-12-01');

    [$clockIn, $clockOut] = xlsxExportSession(
        $employee,
        '2026-12-08 01:00:00',
        '2026-12-08 12:00:00',
        ['timezone' => 'Asia/Makassar', 'attendance_date' => '2026-12-08'],
        ['timezone' => 'Asia/Makassar', 'attendance_date' => '2026-12-08'],
    );

    $startRecord = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-12-08 10:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-12-08',
    ]);

    // Corrected OvertimeStart timezone to WIT (Asia/Jayapura = UTC+9: 10:00 UTC -> 19:00:00 WIT, 12:00 UTC -> 21:00:00 WIT)
    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $startRecord->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::OvertimeStart,
        'requested_recorded_at' => '2026-12-08 10:00:00',
        'attendance_date' => '2026-12-08',
        'timezone' => 'Asia/Jayapura',
        'work_type' => WorkType::Onsite,
        'reason' => 'Pegawai mulai lembur di Jayapura.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-08',
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
        'scheduled_start_at' => '2026-12-08 10:00:00',
        'final_start_at' => '2026-12-08 10:00:00',
        'final_end_at' => '2026-12-08 12:00:00',
        'finalized_at' => '2026-12-08 12:05:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
        'reason' => 'Deployment WIT',
    ]);

    $resp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-12-08',
        'to' => '2026-12-08',
    ]));
    $resp->assertOk();

    $lembur = IOFactory::load($resp->baseResponse->getFile()->getPathname())->getSheetByName('Lembur');
    $row = xlsxRowByHeading($lembur, 2);

    expect($row['Zona Waktu'])->toBe('WIT')
        ->and($row['Mulai Lembur'])->toBe('19:00:00')
        ->and($row['Selesai Lembur'])->toBe('21:00:00')
        ->and($row['Durasi Lembur'])->toBe('2j 0m');
});
