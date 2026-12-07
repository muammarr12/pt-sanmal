<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\EmploymentStatus;
use App\Enums\ExportRequestStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\LocationType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Events\NotificationCreated;
use App\Jobs\GenerateExportJob;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\ExportRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ExportReadyNotification;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

it('exports admin pengajuan permohonan, lembur, and koreksi-absensi as single focused sheets', function () {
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

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => AttendanceType::ClockOut,
        'requested_recorded_at' => '2026-11-16 09:00:00',
        'attendance_date' => '2026-11-16',
        'reason' => 'Lupa absen pulang',
        'status' => AttendanceCorrectionStatus::Pending,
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
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('D2')->getFormattedValue())->toBe('15/11/2026')
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('I2')->getValue())->toBe('2j 30m')
        ->and($lemburXlsx->getSheetByName('Lembur')->getCell('K2')->getValue())->toBe('Disetujui');

    /** @var BinaryFileResponse $koreksiResp */
    $koreksiResp = $this->actingAs($admin)->get(route('admin.pengajuan.export', ['type' => 'koreksi-absensi']))->baseResponse;
    $koreksiXlsx = loadXlsxFromResponse($koreksiResp);
    expect($koreksiXlsx->getSheetNames())->toBe(['KoreksiAbsensi'])
        ->and($koreksiXlsx->getSheetByName('KoreksiAbsensi')->getCell('D2')->getFormattedValue())->toBe('16/11/2026')
        ->and($koreksiXlsx->getSheetByName('KoreksiAbsensi')->getCell('E2')->getValue())->toBe('Pulang')
        ->and($koreksiXlsx->getSheetByName('KoreksiAbsensi')->getCell('G2')->getValue())->toBe('Menunggu persetujuan');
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
    expect($testResponse->headers->get('content-disposition'))->toContain('sanmal_riwayat-absensi_budi-teknisi_sm-0101');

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

it('exports admin attendance as single Kehadiran sheet skipping no_record and downloads synchronously for 1 month when actual rows are small', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Kehadiran');
    [, $employee] = createExportTestUser(UserRole::Employee, 'Siti Koordinator', 'SM-0202');

    // Buat 25 pegawai tanpa absen — memastikan 1 bulan hanya mengekspor baris yang punya catatan aktual!
    for ($i = 0; $i < 25; $i++) {
        createExportTestUser(UserRole::Employee, 'Pegawai Cadangan '.$i);
    }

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

    // 1 bulan penuh (30 hari) × 27 pegawai = 810 kombinasi, tetapi hanya 1 catatan aktual -> langsung terunduh!
    $resp = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
        'from' => '2026-11-01',
        'to' => '2026-11-30',
    ]));

    $resp->assertOk();
    /** @var BinaryFileResponse $base */
    $base = $resp->baseResponse;
    $spreadsheet = loadXlsxFromResponse($base);

    expect($spreadsheet->getSheetNames())->toBe(['Kehadiran'])
        ->and($spreadsheet->getSheetByName('Kehadiran')->getHighestRow())->toBe(2);

    // Dengan include_photos=1 -> 2 sheet: Kehadiran + BuktiLapangan
    $withPhotos = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
        'from' => '2026-11-01',
        'to' => '2026-11-30',
        'include_photos' => 1,
    ]));
    $withPhotos->assertOk();
    expect(loadXlsxFromResponse($withPhotos->baseResponse)->getSheetNames())
        ->toBe(['Kehadiran', 'BuktiLapangan']);
});

it('exports admin daily recap period with RekapPegawai, RekapHarian, Lembur, IzinCuti (without Detail) and day mode with 1 sheet', function () {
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

    // Mode hari -> 1 sheet RekapHarian
    /** @var BinaryFileResponse $dayResp */
    $dayResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day',
        'date' => '2026-11-02',
    ]))->baseResponse;
    expect(loadXlsxFromResponse($dayResp)->getSheetNames())->toBe(['RekapHarian']);

    // Mode rentang -> RekapPegawai, RekapHarian (termasuk no_record), Lembur, IzinCuti
    /** @var BinaryFileResponse $periodResp */
    $periodResp = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-02',
        'to' => '2026-11-03',
    ]))->baseResponse;
    $periodXlsx = loadXlsxFromResponse($periodResp);
    $payroll = $periodXlsx->getSheetByName('RekapPegawai');

    expect($periodXlsx->getSheetNames())->toBe(['RekapPegawai', 'RekapHarian', 'Lembur', 'IzinCuti'])
        ->and($payroll->getCell('B3')->getValue())->toBe('SM-0205')
        ->and($payroll->getCell('F3')->getDataType())->toBe(DataType::TYPE_NUMERIC)
        ->and($payroll->getCell('F3')->getValue())->toBe(1)
        ->and($payroll->getCell('H3')->getValue())->toBe(1)
        ->and($payroll->getCell('Q3')->getValue())->toBe(8.5)
        ->and($payroll->getCell('S3')->getValue())->toBe(1.5);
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
        ->and($sheet->getCell('H2')->getValue())->toBe(2.0)
        ->and($sheet->getCell('K2')->getValue())->toBe('Lembur milik A')
        ->and($sheet->getCell('A3')->getValue())->toBe('TOTAL LEMBUR FINAL (DISETUJUI)')
        ->and($sheet->getCell('H3')->getValue())->toBe(2.0);
});

it('exports project directory, project timesheet, and client/location directory for admins', function () {
    [$admin] = createExportTestUser(UserRole::Admin, 'Admin Proyek');
    [$empUser, $employee] = createExportTestUser(UserRole::Employee, 'Teknisi Kalibrasi', 'SM-0401');

    $client = Client::query()->create(['code' => 'CL-99', 'name' => 'PT Klien Nusantara']);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Balikpapan',
        'type' => LocationType::Site,
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $project = Project::query()->create([
        'client_id' => $client->id,
        'location_id' => $site->id,
        'code' => 'PRJ-KAL-01',
        'name' => 'Kalibrasi Flowmeter',
        'project_type' => ProjectType::Service,
        'status' => ProjectStatus::Active,
    ]);

    $in = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'project_id' => $project->id,
        'location_id' => $site->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-12 00:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-12',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $in->id,
        'project_id' => $project->id,
        'location_id' => $site->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-12 06:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-12',
    ]);

    $this->actingAs($empUser)->get(route('admin.proyek.export'))->assertForbidden();
    $this->actingAs($empUser)->get(route('admin.proyek.export-timesheet', $project))->assertForbidden();
    $this->actingAs($empUser)->get(route('admin.klien.export'))->assertForbidden();

    /** @var BinaryFileResponse $dirResp */
    $dirResp = $this->actingAs($admin)->get(route('admin.proyek.export'))->baseResponse;
    $dirSheet = loadXlsxFromResponse($dirResp)->getSheetByName('Proyek');
    expect($dirSheet->getCell('A2')->getValue())->toBe('PRJ-KAL-01')
        ->and($dirSheet->getCell('E2')->getValue())->toBe('Site Balikpapan')
        ->and($dirSheet->getCell('F2')->getValue())->toBe('Kalibrasi');

    /** @var BinaryFileResponse $tsResp */
    $tsResp = $this->actingAs($admin)->get(route('admin.proyek.export-timesheet', [
        'project' => $project->id,
        'from' => '2026-11-01',
        'to' => '2026-11-30',
    ]))->baseResponse;
    $tsXlsx = loadXlsxFromResponse($tsResp);
    expect($tsXlsx->getSheetByName('RekapTeknisi')->getCell('F2')->getValue())->toBe('Teknisi Kalibrasi')
        ->and($tsXlsx->getSheetByName('RekapTeknisi')->getCell('L2')->getValue())->toBe(6.0)
        ->and($tsXlsx->getSheetByName('DetailKehadiran')->getHighestRow())->toBe(2);

    /** @var BinaryFileResponse $clientResp */
    $clientResp = $this->actingAs($admin)->get(route('admin.klien.export'))->baseResponse;
    $clientXlsx = loadXlsxFromResponse($clientResp);
    expect($clientXlsx->getSheetNames())->toBe(['DaftarClient', 'LokasiSiteOffice'])
        ->and($clientXlsx->getSheetByName('DaftarClient')->getCell('A2')->getValue())->toBe('CL-99')
        ->and($clientXlsx->getSheetByName('LokasiSiteOffice')->getCell('C2')->getValue())->toBe('Site Balikpapan');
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
        ->and($adminSheet->getCell('C2')->getValue())->toBe('Pegawai Biasa');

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

    $response = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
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
        ->and($exportRequest->row_count)->toBe(1)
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

it('renders structured hierarchy in export confirmation modals for multi-option and single-href modes', function () {
    $options = [
        [
            'label' => 'Bulan ini',
            'period' => '01 Nov 2026 – 30 Nov 2026',
            'href' => '/ekspor?from=2026-11-01&to=2026-11-30',
            'description' => 'Ekspor bulan berjalan.',
            'icon' => 'calendar',
        ],
    ];

    $this->blade(
        '<x-ui.export-button
            :options="$options"
            summary="Pegawai: Budi Santoso"
            :sheets="[\'Kehadiran\']"
            evidence-sheet="BuktiLapangan"
            sheet-note="Hanya memuat tanggal yang memiliki catatan absensi."
            warning="Data besar diproses di antrean."
            :allow-photo-toggle="true"
            :allow-async="true"
            :default-include-photos="false"
        />',
        ['options' => $options]
    )
        ->assertSee('Cakupan Export')
        ->assertSee('XLSX')
        ->assertSee('Filter aktif')
        ->assertSee('Pegawai: Budi Santoso')
        ->assertSee('Isi Workbook')
        ->assertSee('Kehadiran')
        ->assertSee('+ BuktiLapangan')
        ->assertSee('Hanya memuat tanggal yang memiliki catatan absensi.')
        ->assertSee('Opsi Tambahan')
        ->assertSee('Sertakan bukti GPS detail &amp; thumbnail foto selfie', false)
        ->assertSee('Proses di latar belakang (antrean)')
        ->assertSee('Antrekan export')
        ->assertSee('Data besar diproses di antrean.')
        ->assertSee('data-period="01 Nov 2026 – 30 Nov 2026"', false)
        ->assertSee('includePhotos: false', false)
        ->assertSee('async');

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
