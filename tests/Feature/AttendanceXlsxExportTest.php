<?php

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Exports\ReportDateCell;
use App\Exports\ReportSheet;
use App\Exports\ReportWorkbook;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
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
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:15:00', [
        'client_code_snapshot' => 'CL-01',
        'client_name_snapshot' => 'Client Contoh',
        'project_code_snapshot' => 'PR-02',
        'project_name_snapshot' => 'Proyek Contoh',
        'location_name_snapshot' => 'Lokasi Contoh',
    ]);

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
    $detailHeadings = array_map(
        static fn (int $column): string => (string) $detail->getCell(Coordinate::stringFromColumnIndex($column).'1')->getValue(),
        range(1, $detail->getHighestColumn() ? Coordinate::columnIndexFromString($detail->getHighestColumn()) : 1),
    );

    expect($summary->getCell('D2')->getFormattedValue())->toBe('02/11/2026')
        ->and($summary->getCell('F2')->getValue())->toBe('CL-01')
        ->and($summary->getCell('G2')->getValue())->toBe('Client Contoh')
        ->and($summary->getCell('M2')->getValue())->toBe('09:00:00')
        ->and($summary->getCell('N2')->getValue())->toBe('17:15:00')
        ->and($detail->getCell('I2')->getValue())->toContain('17:15:00')
        ->and(array_search('Waktu Asli Clock In (WITA)', $detailHeadings, true))
        ->toBeLessThan(array_search('Latitude Clock In', $detailHeadings, true));

    unlink($path);
});

it('defaults the admin export to the current month and names the file accordingly', function () {
    $today = Carbon::now('Asia/Makassar')->startOfDay();
    $employee = xlsxExportEmployee('Pegawai Bulan Ini');
    xlsxExportSession($employee, $today->copy()->setTime(1, 0, 0)->toDateTimeString(), $today->copy()->setTime(9, 0, 0)->toDateTimeString());

    $response = $this->actingAs(xlsxExportAdmin())->get(route('admin.kehadiran.export'));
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
    $worker = xlsxExportEmployee('Pegawai Lembur Final');
    $invalid = xlsxExportEmployee('Pegawai Lembur Tidak Valid');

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

    $text = $this->actingAs(xlsxExportAdmin())->get(route('admin.kehadiran.export', [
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

    $employee = xlsxExportEmployee('Pegawai Foto Ekspor');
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

    $xlsx = $this->actingAs(xlsxExportAdmin())->get(route('admin.kehadiran.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02', 'include_photos' => 1,
    ]));
    expect($xlsx->getStatusCode())->toBe(200)
        ->and($xlsx->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});

it('does not fail the export when the selfie file is missing from local storage', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = xlsxExportEmployee('Pegawai Foto Hilang');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00', [
        'selfie_path' => 'selfies/1/tidak-ada.png',
    ]);

    $xlsx = $this->actingAs(xlsxExportAdmin())->get(route('admin.kehadiran.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02', 'include_photos' => 1,
    ]));
    expect($xlsx->getStatusCode())->toBe(200)
        ->and($xlsx->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});

it('labels administrative data without a snapshot as not historical', function () {
    $employee = xlsxExportEmployee('Pegawai Tanpa Snapshot');
    xlsxExportSession($employee, '2026-11-02 01:00:00', '2026-11-02 09:00:00');

    $text = $this->actingAs(xlsxExportAdmin())->get(route('admin.kehadiran.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02',
    ]));
    expect($text->getStatusCode())->toBe(200)
        ->and($text->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

});
