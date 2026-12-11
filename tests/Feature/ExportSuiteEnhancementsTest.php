<?php

use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\EmploymentStatus;
use App\Enums\ExportRequestStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Events\NotificationCreated;
use App\Jobs\GenerateExportJob;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\ExportRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\ExportReadyNotification;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

function createExportTestUser(UserRole $role, string $name = 'Pengguna Uji', ?string $empNo = null): array
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => $role, 'is_active' => true, 'must_change_password' => false])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => $empNo ?? 'SM-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        'employment_status' => EmploymentStatus::Permanent,
        'joined_at' => '2026-01-01',
    ]);

    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-01-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    return [$user, $employee];
}

function loadXlsxFromResponse(BinaryFileResponse $response): Spreadsheet
{
    return IOFactory::load($response->getFile()->getPathname());
}

it('uses Excel-safe empty strings for null optional dates and numbers', function () {
    expect(ReportCell::optionalDate(null))->toBe('')
        ->and(ReportCell::optionalNumber(null))->toBe('')
        ->and(ReportCell::text(null))->toBe('-');
});

it('exports admin pengajuan permohonan and lembur as single focused sheets', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Pengajuan');
    [, $employee] = createExportTestUser(UserRole::Employee, 'Teknisi Lapangan', 'SM-0099');
    $leaveType = LeaveType::query()->create(['code' => 'cuti', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-12',
        'reason' => '=HYPERLINK("https://evil.example","Klik")',
        'status' => LeaveRequestStatus::Approved,
        'decided_by' => $admin->id,
        'decided_at' => '2026-11-09 05:00:00',
        'decision_note' => 'Disetujui sesuai jatah cuti',
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-15',
        'scheduled_start_at' => '2026-11-15 10:00:00',
        'scheduled_end_at' => '2026-11-15 12:00:00',
        'final_start_at' => '2026-11-15 10:00:00',
        'final_end_at' => '2026-11-15 12:30:00',
        'finalized_at' => '2026-11-15 13:00:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
        'decided_by' => $admin->id,
        'decided_at' => '2026-11-15 08:00:00',
        'reason' => 'Kalibrasi darurat',
    ]);

    /** @var BinaryFileResponse $permohonanResp */
    $permohonanResp = $this->actingAs($admin)->get(route('admin.pengajuan.export', ['type' => 'permohonan']))->baseResponse;
    $permohonanXlsx = loadXlsxFromResponse($permohonanResp);
    expect($permohonanXlsx->getSheetNames())->toBe(['Permohonan']);
    $permohonanSheet = $permohonanXlsx->getSheetByName('Permohonan');
    expect($permohonanSheet->getCell('B2')->getValue())->toBe('SM-0099')
        ->and($permohonanSheet->getCell('C2')->getValue())->toBe('Teknisi Lapangan')
        ->and($permohonanSheet->getCell('E2')->getValue())->toBe('Cuti Tahunan')
        ->and($permohonanSheet->getCell('I2')->getValue())->toBe(3)
        ->and($permohonanSheet->getCell('J2')->getValue())->toStartWith("'")
        ->and($permohonanSheet->getCell('K2')->getValue())->toBe('Disetujui');

    /** @var BinaryFileResponse $lemburResp */
    $lemburResp = $this->actingAs($admin)->get(route('admin.pengajuan.export', ['type' => 'lembur']))->baseResponse;
    $lemburXlsx = loadXlsxFromResponse($lemburResp);
    expect($lemburXlsx->getSheetNames())->toBe(['Lembur'])
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('D2')->getFormattedValue())->toBe('15 November 2026')
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('E2')->getValue())->toBe('WITA')
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('J2')->getValue())->toBe('2j 30m')
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('L2')->getValue())->toBe('Disetujui');
});

it('redirects back with warning instead of downloading empty XLSX when daily recap filter matches zero rows', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Rekap');
    [, $employee] = createExportTestUser(UserRole::Employee, 'Pegawai Hadir');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-10',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'mode' => 'day',
            'date' => '2026-11-10',
            'search' => 'NamaYangTidakMungkinAdaXYZ',
        ]));

    $response->assertRedirect();
    $response->assertSessionHas('warning');
});

it('exports employee history as RingkasanSaya and RiwayatHarian without no_record, and adds BuktiKehadiran only when requested', function () {
    [$user, $employee] = createExportTestUser(UserRole::Employee, 'Budi Teknisi', 'SM-0101');

    $in = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-05 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-05',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $in->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-05 09:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-05',
    ]);

    $testResponse = $this->actingAs($user)->get(route('riwayat-absensi.export', [
        'from' => '2026-11-01',
        'to' => '2026-11-10',
    ]));

    $testResponse->assertOk();
    expect($testResponse->headers->get('content-disposition'))
        ->toContain('rekap-riwayat-absensi-november-2026-')
        ->toEndWith('.xlsx');

    /** @var BinaryFileResponse $base */
    $base = $testResponse->baseResponse;
    $xlsx = loadXlsxFromResponse($base);
    expect($xlsx->getSheetNames())->toBe(['RingkasanSaya', 'RiwayatHarian'])
        ->and($xlsx->getSheetByName('RiwayatHarian')->getHighestRow())->toBe(2)
        ->and($xlsx->getSheetByName('RingkasanSaya')->getCell('E2')->getValue())->toBe(1);

    /** @var BinaryFileResponse $withEvidence */
    $withEvidence = $this->actingAs($user)->get(route('riwayat-absensi.export', [
        'from' => '2026-11-01',
        'to' => '2026-11-10',
        'include_photos' => 1,
    ]))->baseResponse;
    expect(loadXlsxFromResponse($withEvidence)->getSheetNames())
        ->toBe(['RingkasanSaya', 'RiwayatHarian', 'BuktiKehadiran']);
});

it('removes AdminAttendance profile and builds AdminDailyRecapDay as single Detail sheet with optional inline photos', function () {
    expect(AttendanceExportProfile::cases())->toBe([
        AttendanceExportProfile::AdminDailyRecapDay,
        AttendanceExportProfile::AdminDailyRecapPeriod,
        AttendanceExportProfile::EmployeeHistory,
    ]);

    [, $employee] = createExportTestUser(UserRole::Employee, 'Siti Koordinator', 'SM-0202');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 09:30:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);

    $builder = app(AttendanceReportBuilder::class);
    $start = Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay();
    $end = Carbon::parse('2026-11-02', 'Asia/Makassar')->startOfDay();

    $workbook = $builder->build(
        Employee::query()->whereKey($employee->id)->with('user'),
        $start,
        $end,
        null,
        includePhotos: false,
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $path = tempnam(sys_get_temp_dir(), 'xlsx-adm-');
    file_put_contents($path, Excel::raw($workbook, Maatwebsite\Excel\Excel::XLSX));
    $spreadsheet = IOFactory::load($path);
    unlink($path);

    expect($spreadsheet->getSheetNames())->toBe(['Detail'])
        ->and($spreadsheet->getSheetByName('Detail')->getHighestRow())->toBe(2)
        ->and($spreadsheet->getSheetByName('Detail')->getHighestColumn())->toBe('J');

    // Dengan includePhotos=true -> tetap 1 sheet Detail namun kolom Foto Masuk & Foto Pulang muncul (12 kolom)
    $withPhotosWorkbook = $builder->build(
        Employee::query()->whereKey($employee->id)->with('user'),
        $start,
        $end,
        null,
        includePhotos: true,
        profile: AttendanceExportProfile::AdminDailyRecapDay,
    );
    $withPhotosPath = tempnam(sys_get_temp_dir(), 'xlsx-adm-photos-');
    file_put_contents($withPhotosPath, Excel::raw($withPhotosWorkbook, Maatwebsite\Excel\Excel::XLSX));
    $withPhotosXlsx = IOFactory::load($withPhotosPath);
    unlink($withPhotosPath);

    expect($withPhotosXlsx->getSheetNames())->toBe(['Detail'])
        ->and($withPhotosXlsx->getSheetByName('Detail')->getHighestColumn())->toBe('L');
});

it('exports admin daily recap period with Ringkasan, Detail, Lembur, Izin and day mode with 1 Detail sheet', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Payroll');
    [, $employee] = createExportTestUser(UserRole::Employee, 'Siti Payroll', 'SM-0205');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 09:30:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-02',
        'scheduled_start_at' => '2026-11-02 10:00:00',
        'final_start_at' => '2026-11-02 10:00:00',
        'final_end_at' => '2026-11-02 11:30:00',
        'finalized_at' => '2026-11-02 12:00:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
    ]);

    // Mode hari -> 1 sheet Detail
    /** @var BinaryFileResponse $dayResp */
    $dayResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-11-02',
    ]))->baseResponse;
    expect(loadXlsxFromResponse($dayResp)->getSheetNames())->toBe(['Detail']);

    // Mode rentang -> Ringkasan, Detail (termasuk no_record), Lembur, Izin
    /** @var BinaryFileResponse $periodResp */
    $periodResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-02',
        'to' => '2026-11-03',
    ]))->baseResponse;
    $periodXlsx = loadXlsxFromResponse($periodResp);
    $payroll = $periodXlsx->getSheetByName('Ringkasan');

    expect($periodXlsx->getSheetNames())->toBe(['Ringkasan', 'Detail', 'Lembur', 'Izin'])
        ->and($payroll->getCell('A3')->getValue())->toBe('SM-0205')
        ->and($payroll->getCell('D3')->getDataType())->toBe(DataType::TYPE_NUMERIC)
        ->and($payroll->getCell('D3')->getValue())->toBe(1)
        ->and($payroll->getCell('I3')->getValue())->toBe('9 jam')
        ->and($payroll->getCell('J3')->getValue())->toBe('2 jam');
});

it('exports employee overtime with total approved row and blocks zero-row download', function () {
    [$userA, $empA] = createExportTestUser(UserRole::Employee, 'Pegawai A', 'SM-0301');
    [$userC] = createExportTestUser(UserRole::Employee, 'Pegawai Baru', 'SM-0303');

    // User tanpa lembur -> redirect warning
    $emptyResp = $this->actingAs($userC)->get(route('lembur.export'));
    $emptyResp->assertRedirect();
    $emptyResp->assertSessionHas('warning');

    OvertimeRequest::query()->create([
        'employee_id' => $empA->id,
        'session_date' => '2026-11-05',
        'scheduled_start_at' => '2026-11-05 10:00:00',
        'final_start_at' => '2026-11-05 10:00:00',
        'final_end_at' => '2026-11-05 12:00:00',
        'finalized_at' => '2026-11-05 12:30:00',
        'timezone' => 'Asia/Makassar',
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::Completed,
        'reason' => 'Lembur milik A',
    ]);

    /** @var BinaryFileResponse $resp */
    $resp = $this->actingAs($userA)->get(route('lembur.export'))->baseResponse;
    $sheet = loadXlsxFromResponse($resp)->getSheetByName('LemburSaya');

    expect($sheet->getHighestRow())->toBe(3)
        ->and($sheet->getCell('C2')->getValue())->toBe('WITA')
        ->and($sheet->getCell('I2')->getValue())->toBe(2.0)
        ->and($sheet->getCell('L2')->getValue())->toBe('Lembur milik A')
        ->and($sheet->getCell('A3')->getValue())->toBe('TOTAL LEMBUR TERCATAT')
        ->and($sheet->getCell('H3')->getValue())->toBe('2j 0m')
        ->and($sheet->getCell('I3')->getValue())->toBe(2.0);
});

it('exports employee directory scoped by role and audit logs with audit trail', function () {
    [$superadmin] = createExportTestUser(UserRole::Superadmin, 'Superadmin Utama', 'SM-0001');
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Staf', 'SM-0002');
    [$empUser] = createExportTestUser(UserRole::Employee, 'Pegawai Biasa', 'SM-0003');

    $this->actingAs($empUser)->get(route('admin.pegawai.export'))->assertForbidden();
    $this->actingAs($empUser)->get(route('admin.audit-log.export'))->assertForbidden();

    /** @var BinaryFileResponse $adminResp */
    $adminResp = $this->actingAs($admin)->get(route('admin.pegawai.export'))->baseResponse;
    $adminSheet = loadXlsxFromResponse($adminResp)->getSheetByName('Pegawai');
    expect($adminSheet->getHighestRow())->toBe(2)
        ->and($adminSheet->getCell('B2')->getValue())->toBe('Pegawai Biasa');

    /** @var BinaryFileResponse $superResp */
    $superResp = $this->actingAs($superadmin)->get(route('admin.pegawai.export'))->baseResponse;
    $superSheet = loadXlsxFromResponse($superResp)->getSheetByName('Pegawai');
    expect($superSheet->getHighestRow())->toBe(4);

    /** @var BinaryFileResponse $auditResp */
    $auditResp = $this->actingAs($admin)->get(route('admin.audit-log.export'))->baseResponse;
    $auditSheet = loadXlsxFromResponse($auditResp)->getSheetByName('AuditLog');
    expect($auditSheet->getHighestRow())->toBeGreaterThanOrEqual(2);
    expect(AuditLog::query()->where('action', 'audit_log.exported')->exists())->toBeTrue();
});

it('queues async export job, sends notification, serves authorized download, and prunes expired exports', function () {
    Queue::fake();

    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Antrean');
    [$otherUser, $employee] = createExportTestUser(UserRole::Employee, 'Pegawai Lain');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-10',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-01',
        'to' => '2026-11-30',
        'async' => 1,
    ]));

    $response->assertRedirect(route('ekspor.index'));
    $response->assertSessionHas('status');

    Queue::assertPushed(GenerateExportJob::class);

    $exportRequest = ExportRequest::query()->firstOrFail();
    expect($exportRequest->status)->toBe(ExportRequestStatus::Queued)
        ->and($exportRequest->user_id)->toBe($admin->id)
        ->and(Str::isUuid($exportRequest->uuid))->toBeTrue();

    Storage::fake('local');
    Notification::fake();
    Event::fake([NotificationCreated::class]);

    app()->call([new GenerateExportJob($exportRequest->id), 'handle']);

    $exportRequest->refresh();
    expect($exportRequest->status)->toBe(ExportRequestStatus::Ready)
        ->and($exportRequest->row_count)->toBe(60)
        ->and($exportRequest->file_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($exportRequest->file_path))->toBeTrue()
        ->and(AuditLog::query()
            ->where('action', 'export.generated')
            ->where('auditable_type', ExportRequest::class)
            ->where('auditable_id', $exportRequest->id)
            ->exists())->toBeTrue();

    Notification::assertSentTo($admin, ExportReadyNotification::class);
    Event::assertNotDispatched(NotificationCreated::class);

    $this->actingAs($admin)->get(route('ekspor.index'))
        ->assertOk()
        ->assertSee($exportRequest->title)
        ->assertSee('Unduh XLSX');

    $this->actingAs($otherUser)->get(route('ekspor.download', $exportRequest))->assertForbidden();

    $download = $this->actingAs($admin)->get(route('ekspor.download', $exportRequest));
    $download->assertOk();
    expect($exportRequest->fresh()->downloaded_at)->not->toBeNull();

    $exportRequest->update(['expires_at' => now()->subMinute()]);
    $this->artisan('exports:prune')->assertSuccessful();

    $exportRequest->refresh();
    expect($exportRequest->status)->toBe(ExportRequestStatus::Expired)
        ->and($exportRequest->file_path)->toBeNull();
});

it('downloads a 775-row monthly export synchronously without photos', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Ambang');

    for ($i = 1; $i <= 25; $i++) {
        createExportTestUser(UserRole::Employee, 'Pegawai Ambang '.$i, 'SM-A'.$i);
    }

    Queue::fake();

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'month' => '2026-12',
    ]));

    $response->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    Queue::assertNothingPushed();
    expect(ExportRequest::query()->count())->toBe(0);
});

it('queues a small export when selfie photos are requested', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Foto');
    createExportTestUser(UserRole::Employee, 'Pegawai Foto', 'SM-F1');
    Queue::fake();

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'month' => '2026-12',
        'include_photos' => 1,
    ]));

    $response->assertRedirect(route('ekspor.index'));
    Queue::assertPushed(GenerateExportJob::class);

    $exportRequest = ExportRequest::query()->firstOrFail();
    expect($exportRequest->status)->toBe(ExportRequestStatus::Queued)
        ->and($exportRequest->filters['include_photos'])->toBeTrue();
});

it('queues a monthly export above 1000 rows without photos', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Besar');

    for ($i = 1; $i <= 33; $i++) {
        createExportTestUser(UserRole::Employee, 'Pegawai Besar '.$i, 'SM-B'.$i);
    }

    Queue::fake();

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'month' => '2026-12',
    ]));

    $response->assertRedirect(route('ekspor.index'));
    Queue::assertPushed(GenerateExportJob::class);
    expect(ExportRequest::query()->firstOrFail()->status)->toBe(ExportRequestStatus::Queued);
});

it('renders a self-deciding export confirmation modal without manual queue choice', function () {
    $options = [
        [
            'label' => 'Bulan ini',
            'period' => '01 Nov 2026 – 30 Nov 2026',
            'href' => '/ekspor?from=2026-11-01&to=2026-11-30',
            'description' => 'Ekspor bulan berjalan.',
            'estimated_rows' => 775,
            'icon' => 'calendar',
        ],
    ];

    $response = $this->blade(
        '<x-ui.export-button
            :options="$options"
            summary="Pegawai: Budi Santoso"
            :sheets="[\'Kehadiran\']"
            evidence-sheet="BuktiLapangan"
            sheet-note="Hanya memuat tanggal yang memiliki catatan absensi."
            :allow-photo-toggle="true"
            :default-include-photos="false"
        />',
        ['options' => $options]
    );

    $response
        ->assertSee('Cakupan Export')
        ->assertSee('Filter aktif')
        ->assertSee('Isi Workbook')
        ->assertSee('Opsi Tambahan')
        ->assertSee('Sertakan bukti GPS detail &amp; thumbnail foto selfie', false)
        ->assertSee('data-period="01 Nov 2026 – 30 Nov 2026"', false)
        ->assertSee('data-estimated-rows="775"', false)
        ->assertSee('includePhotos: false', false)
        ->assertSee('estimatedRows: null', false)
        ->assertSee('syncThreshold: 1000', false)
        ->assertSee('get willQueue()', false)
        // Getter memakai `this.` agar akses properti lewat proxy reaktif Alpine.
        ->assertSee('this.includePhotos', false)
        ->assertSee('Unduh sekarang')
        ->assertSee('Proses di latar belakang')
        ->assertSee('Riwayat Export')
        ->assertSee('File langsung diunduh', false)
        ->assertDontSee('Proses di latar belakang (antrean)')
        ->assertDontSee('Antrekan export')
        ->assertDontSee('Konfirmasi dan export')
        ->assertDontSee('Pusat Unduhan')
        ->assertDontSee('asyncMode', false)
        ->assertDontSee('allowAsync', false)
        ->assertDontSee('searchParams.set(\'async\'', false);
});

it('renders structured hierarchy in single-href export confirmation modal', function () {
    $this->blade(
        '<x-ui.export-button
            href="/admin/pegawai/ekspor"
            confirm-title="Konfirmasi ekspor daftar pegawai"
            confirm-period="Direktori pegawai terfilter"
            confirm-description="Mengekspor direktori akun pegawai."
            summary="Status: Aktif"
            :sheets="[\'Pegawai\']"
            sheet-note="Memuat NIP, nama, dan jabatan."
        />'
    )
        ->assertSee('Konfirmasi ekspor daftar pegawai')
        ->assertSee('Cakupan Export')
        ->assertSee('Direktori pegawai terfilter')
        ->assertSee('Mengekspor direktori akun pegawai.')
        ->assertSee('Filter aktif')
        ->assertSee('Status: Aktif')
        ->assertSee('Isi Workbook')
        ->assertSee('Pegawai')
        ->assertSee('Memuat NIP, nama, dan jabatan.')
        ->assertSee('href="/admin/pegawai/ekspor"', false);

    $generatedOptions = ExportRangeOptions::make(
        'admin.audit-log.export',
        subject: 'audit log',
    );

    expect($generatedOptions[0])->toHaveKeys(['label', 'period', 'href', 'description', 'icon'])
        ->and($generatedOptions[0]['period'])->not->toBeEmpty();
});

it('auto-refreshes the export history page only while an export is pending', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Auto Refresh');

    ExportRequest::query()->create([
        'user_id' => $admin->id,
        'report_type' => 'attendance',
        'title' => 'Export Siap',
        'filters' => [],
        'status' => ExportRequestStatus::Ready,
    ]);

    $this->actingAs($admin)->get(route('ekspor.index'))
        ->assertOk()
        ->assertDontSee('setInterval', false)
        ->assertDontSee('export_ready', false);

    ExportRequest::query()->create([
        'user_id' => $admin->id,
        'report_type' => 'attendance',
        'title' => 'Export Menunggu',
        'filters' => [],
        'status' => ExportRequestStatus::Queued,
    ]);

    $this->actingAs($admin)->get(route('ekspor.index'))
        ->assertOk()
        ->assertSee('window.location.reload()', false)
        ->assertSee('document.hidden', false);

    ExportRequest::query()
        ->where('title', 'Export Menunggu')
        ->update(['status' => ExportRequestStatus::Processing]);

    $this->actingAs($admin)->get(route('ekspor.index'))
        ->assertOk()
        ->assertSee('window.location.reload()', false);
});
