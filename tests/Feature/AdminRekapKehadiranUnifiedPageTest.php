<?php

use App\Enums\AppTimezone;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

function unifiedRecapAdmin(): User
{
    $user = User::factory()->create(['name' => 'Supervisor SanMal']);
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function unifiedRecapEmployee(string $name, string $employeeNumber = 'SM-001'): Employee
{
    $user = User::factory()->create([
        'name' => $name,
        'created_at' => Carbon::parse('2026-12-01 00:00:00'),
    ]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => $employeeNumber,
        'joined_at' => '2026-12-01',
    ]);

    EmploymentPeriod::query()->create([
        'employee_id' => $employee->id,
        'started_at' => Carbon::parse('2026-12-01 00:00:00', 'Asia/Makassar'),
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    return $employee;
}

afterEach(function (): void {
    Carbon::setTestNow();
});

it('renders unified Rekap Kehadiran page in daily mode with monthly review banner, per-event timezone/work type, photo export toggle, and inline selfie/GPS evidence', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $budi = unifiedRecapEmployee('Budi Santoso', 'SM-001');
    $rina = unifiedRecapEmployee('Rina Kusuma', 'SM-002');

    // Budi: cross-timezone & cross-worktype session (08:02 WIB Kantor -> 18:15 WITA Onsite = 9j 13m)
    $budiIn = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:02:00', 'Asia/Jakarta')->utc(),
        'timezone' => AppTimezone::Wib->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
        'latitude' => -6.2610000,
        'longitude' => 106.8100000,
        'accuracy_m' => 12.5,
        'address_snapshot' => 'Kantor Cabang Jakarta Selatan',
        'selfie_path' => 'selfies/budi-in.jpg',
    ]);

    $budiOut = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'session_anchor_id' => $budiIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-08 18:15:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
        'latitude' => -5.1470000,
        'longitude' => 119.4320000,
        'accuracy_m' => 15.0,
        'address_snapshot' => 'RSUD Makassar Sulawesi Selatan',
        'selfie_path' => 'selfies/budi-out.jpg',
    ]);

    // Rina: NeedsReview on an earlier day in the same month (short < 60m session on 2026-12-05)
    $rinaIn = AttendanceRecord::query()->create([
        'employee_id' => $rina->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-05',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $rina->id,
        'session_anchor_id' => $rinaIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 08:30:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-05',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian', ['date' => '2026-12-08']));

    $response->assertOk()
        ->assertSee('Rekap Kehadiran')
        ->assertSee('Mode Harian')
        ->assertSee('Bulanan per Pegawai')
        ->assertSee('Perlu ditinjau bulan ini')
        ->assertSee('Rina Kusuma')
        ->assertSee('08:02')
        ->assertSee('WIB')
        ->assertSee('Kantor')
        ->assertSee('18:15')
        ->assertSee('WITA')
        ->assertSee('Onsite')
        ->assertSee('9j 13m')
        ->assertSee('include_photos', false)
        ->assertSee(route('admin.attendance.selfie', $budiIn), false)
        ->assertSee(route('admin.attendance.selfie', $budiOut), false)
        ->assertSee('max-w-3xl', false)
        ->assertSee('h-20 w-20', false)
        ->assertSee('Kantor Cabang Jakarta Selatan')
        ->assertSee('RSUD Makassar Sulawesi Selatan')
        ->assertSee('Lihat rekap 1 bulan pegawai ini');
});

it('renders monthly per-employee mode with 5 payroll summary metrics, descending dates, filter controls, and single-employee export option', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $budi = unifiedRecapEmployee('Budi Santoso', 'SM-001');
    unifiedRecapEmployee('Andi Saputra', 'SM-002');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-07 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-07',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $overtimeStart = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-07 17:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-07',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $clockOut = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-07 19:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-07',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $budi->id,
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $overtimeStart->id,
        'clock_out_record_id' => $clockOut->id,
        'session_date' => '2026-12-07',
        'timezone' => AppTimezone::Wita->value,
        'scheduled_start_at' => Carbon::parse('2026-12-07 17:00:00', 'Asia/Makassar')->utc(),
        'reason' => 'Kalibrasi alat lanjutan',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-12-07 17:00:00', 'Asia/Makassar')->utc(),
        'final_end_at' => Carbon::parse('2026-12-07 19:00:00', 'Asia/Makassar')->utc(),
        'finalized_at' => now(),
    ]);

    $html = Livewire::actingAs($admin)
        ->withQueryParams([
            'mode' => 'monthly',
            'employeeId' => (string) $budi->id,
            'month' => '2026-12',
        ])
        ->test('pages::admin.rekap-harian')
        ->assertSet('mode', 'monthly')
        ->assertSet('employeeId', (string) $budi->id)
        ->assertSet('month', '2026-12')
        ->assertSee('Total jam kerja')
        ->assertSee('Total lembur')
        ->assertSee('Izin / Sakit / Cuti')
        ->assertSee('11j')
        ->assertSee('2j')
        ->assertSee('employee_id='.$budi->id, false)
        ->html();

    // Verify descending date order: 08 Des 2026 appears before 07 Des 2026
    expect(strpos($html, '08 Des 2026'))->toBeLessThan(strpos($html, '07 Des 2026'));
});

it('transitions cleanly from daily mode to monthly mode via openMonthlyFor', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $budi = unifiedRecapEmployee('Budi Santoso', 'SM-001');

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08'])
        ->test('pages::admin.rekap-harian')
        ->assertSet('mode', 'daily')
        ->call('openMonthlyFor', $budi->id)
        ->assertSet('mode', 'monthly')
        ->assertSet('employeeId', (string) $budi->id)
        ->assertSet('month', '2026-12');
});

it('renders only valid contextual correction tabs per row state and includes 2-step confirmation UI', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $noRecordEmp = unifiedRecapEmployee('Hendra Kosong', 'SM-011');
    $openSessionEmp = unifiedRecapEmployee('Dedi Terbuka', 'SM-012');
    $needsReviewEmp = unifiedRecapEmployee('Siti Tinjau', 'SM-013');
    $presentEmp = unifiedRecapEmployee('Arif Hadir', 'SM-014');

    // Open session (Clock In without Clock Out)
    AttendanceRecord::query()->create([
        'employee_id' => $openSessionEmp->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-08 07:50:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    // NeedsReview with valid Clock In + Clock Out (< 1 hour)
    $sitiIn = AttendanceRecord::query()->create([
        'employee_id' => $needsReviewEmp->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $needsReviewEmp->id,
        'session_anchor_id' => $sitiIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:30:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    // Present with valid Clock In + Clock Out
    $arifIn = AttendanceRecord::query()->create([
        'employee_id' => $presentEmp->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $presentEmp->id,
        'session_anchor_id' => $arifIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 17:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    // 1. Belum absen row: Input Lupa Absen + Ubah Status Non-Kehadiran (NO Lengkapi Clock Out, NO Konfirmasi Hadir, NO Present option)
    $noRecordHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Hendra Kosong'])
        ->test('pages::admin.rekap-harian')
        ->html();

    preg_match('/<select[^>]*name="status"[^>]*>.*?<\/select>/s', $noRecordHtml, $statusSelectMatch);

    expect($noRecordHtml)
        ->toContain('Input Lupa Absen (1 Hari)')
        ->toContain('Ubah Status Non-Kehadiran')
        ->toContain(route('admin.rekap-harian.forgot-full-day'))
        ->toContain(route('admin.rekap-harian.correct'))
        ->toContain('Konfirmasi Perubahan Data')
        ->toContain('Sebelum')
        ->toContain('Sesudah')
        ->toContain('Ya, Simpan Koreksi')
        ->not->toContain('Lengkapi Clock Out')
        ->not->toContain('Konfirmasi Hadir')
        ->and($statusSelectMatch[0] ?? '')
        ->toContain('value="permission"')
        ->toContain('value="sick"')
        ->toContain('value="permission"')
        ->toContain('value="leave"')
        ->not->toContain('value="present"');

    // 2. Open session row: Lengkapi Clock Out + Edit Event + Ubah Status Non-Kehadiran (NO Input Lupa Absen, NO Konfirmasi Hadir)
    $openHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Dedi Terbuka'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($openHtml)
        ->toContain('Lengkapi Clock Out')
        ->toContain('Edit Event')
        ->toContain('Ubah Status Non-Kehadiran')
        ->toContain(route('admin.rekap-harian.complete-clock-out'))
        ->not->toContain('Input Lupa Absen (1 Hari)')
        ->not->toContain('Konfirmasi Hadir');

    // 3. NeedsReview with valid pair: Edit Event + Konfirmasi Hadir + Ubah Status Non-Kehadiran
    $reviewHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Siti Tinjau'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($reviewHtml)
        ->toContain('Edit Event')
        ->toContain('Konfirmasi Hadir')
        ->toContain('Ubah Status Non-Kehadiran')
        ->toContain(route('admin.rekap-harian.confirm-present'))
        ->not->toContain('Input Lupa Absen (1 Hari)')
        ->not->toContain('Lengkapi Clock Out');

    // 4. Present with valid pair: Edit Event + Ubah Status Non-Kehadiran (NO Konfirmasi Hadir)
    $presentHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Arif Hadir'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($presentHtml)
        ->toContain('Edit Event')
        ->toContain('Ubah Status Non-Kehadiran')
        ->not->toContain('Konfirmasi Hadir')
        ->not->toContain('Input Lupa Absen (1 Hari)')
        ->not->toContain('Lengkapi Clock Out');
});

it('wires Edit event ini inside the inline detail panel to open the contextual modal pre-selected to that AttendanceRecord', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $employee = unifiedRecapEmployee('Budi Edit Event', 'SM-020');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
        'source' => AttendanceRecordSource::Attendance,
    ]);

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Budi Edit Event'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($html)
        ->toContain('Edit event ini')
        ->toContain('open-contextual-correction')
        // Mekanisme reopen kini memakai event Alpine `modal-show`: listener
        // x-on:modal-show.document selalu dirender, sedangkan dispatcher
        // $dispatch hanya muncul saat reopenModal (jalur old() diuji workflow test).
        ->toContain('modal-show')
        ->toContain('max-w-2xl text-left')
        ->toContain('sm:col-span-6')
        ->toContain((string) $clockIn->id)
        ->toContain(route('admin.kehadiran.correct-timestamp', $clockIn));
});

it('returns JSON redirect on AJAX correction success and JSON 422 on business-rule failure while showing upfront pending overtime warning in modal', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $employee = unifiedRecapEmployee('Dina Lembur Pending', 'SM-030');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $overtimeStart = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 17:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $clockOut = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 19:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $overtimeStart->id,
        'clock_out_record_id' => $clockOut->id,
        'session_date' => '2026-12-08',
        'timezone' => AppTimezone::Wita->value,
        'scheduled_start_at' => Carbon::parse('2026-12-08 17:00:00', 'Asia/Makassar')->utc(),
        'reason' => 'Lembur proyek akhir bulan',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-12-08 17:00:00', 'Asia/Makassar')->utc(),
        'final_end_at' => Carbon::parse('2026-12-08 19:00:00', 'Asia/Makassar')->utc(),
        'finalized_at' => now(),
    ]);

    // 1. Modal shows upfront warning + Detail Lembur link and submits via JSON fetch handler
    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Dina Lembur Pending'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($html)
        ->toContain('submitCorrection')
        ->toContain(route('admin.lembur.show', $overtime))
        ->toContain('Selesaikan persetujuan atau peninjauan lembur terlebih dahulu');

    // 2. JSON POST returns 422 JSON message when blocked by Pending overtime
    $this->actingAs($admin)
        ->postJson(route('admin.rekap-harian.confirm-present'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-08',
            'reason' => 'Mencoba konfirmasi hadir saat lembur pending',
        ])
        ->assertUnprocessable()
        ->assertJsonStructure(['message']);

    // 3. After overtime is approved, JSON POST returns 200 JSON with redirect URL + flashed status
    $overtime->update(['approval_status' => OvertimeApprovalStatus::Approved]);

    $this->actingAs($admin)
        ->postJson(route('admin.rekap-harian.confirm-present'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-08',
            'reason' => 'Lembur sudah disetujui dan kehadiran valid',
            'redirect_mode' => 'monthly',
            'redirect_month' => '2026-12',
            'redirect_employee_id' => $employee->id,
        ])
        ->assertOk()
        ->assertJsonPath(
            'redirect',
            route('admin.rekap-harian', ['mode' => 'monthly', 'month' => '2026-12', 'employeeId' => $employee->id]),
        )
        ->assertSessionHas('status');
});

it('hides Koreksi and Edit event ini buttons on the logged-in admin own employee row in both daily and monthly modes', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $adminEmployee = Employee::query()->create([
        'user_id' => $admin->id,
        'employee_number' => 'SM-ADM',
        'joined_at' => '2026-12-01',
    ]);
    EmploymentPeriod::query()->create([
        'employee_id' => $adminEmployee->id,
        'started_at' => Carbon::parse('2026-12-01 00:00:00', 'Asia/Makassar'),
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $otherEmployee = unifiedRecapEmployee('Budi Pegawai Lain', 'SM-031');

    foreach ([$adminEmployee, $otherEmployee] as $emp) {
        AttendanceRecord::query()->create([
            'employee_id' => $emp->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse('2026-12-08 08:00:00', 'Asia/Makassar')->utc(),
            'timezone' => AppTimezone::Wita->value,
            'timezone_source' => TimezoneSource::Manual,
            'attendance_date' => '2026-12-08',
            'location_status' => GeoLocationStatus::Captured,
        ]);
    }

    // Daily mode filtered to admin's own row: no modal, no Edit event ini, shows Akun sendiri
    $selfDailyHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Supervisor SanMal'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($selfDailyHtml)
        ->toContain('Akun sendiri')
        ->not->toContain('daily-correction-desktop-'.$adminEmployee->id)
        ->not->toContain('Edit event ini');

    // Monthly mode for admin's own row: no modal, no Edit event ini
    $selfMonthlyHtml = Livewire::actingAs($admin)
        ->withQueryParams(['mode' => 'monthly', 'employeeId' => (string) $adminEmployee->id, 'month' => '2026-12'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($selfMonthlyHtml)
        ->toContain('Akun sendiri')
        ->not->toContain('daily-correction-desktop-'.$adminEmployee->id.'-2026-12-08')
        ->not->toContain('Edit event ini');

    // Other employee row still shows correction controls
    $otherDailyHtml = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Budi Pegawai Lain'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($otherDailyHtml)
        ->toContain('daily-correction-desktop-'.$otherEmployee->id)
        ->toContain('Edit event ini');
});

it('validates Step 1 required inputs via reportValidity before advancing to Step 2 and shows inline-photo copy in the export dialog', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    unifiedRecapEmployee('Pegawai Cek Modal', 'SM-032');

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08', 'q' => 'Pegawai Cek Modal'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($html)
        ->toContain('x-ref="correctionForm"')
        // Validasi reportValidity() kini berada di modul Alpine
        // attendance-correction-modal (submitCorrection()).
        ->toContain('submitCorrection()')
        ->toContain('Sertakan thumbnail foto selfie')
        ->toContain('Menanamkan foto Masuk &amp; Pulang langsung di sheet Detail')
        ->not->toContain('Menambahkan sheet bukti lapangan');
});

it('omits duplicate attendance events from the bottom activity list, renders full-size tabs and always-visible filter shortcuts without collapsible review banner', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 06:00:00', 'UTC'));

    $admin = unifiedRecapAdmin();
    $budi = unifiedRecapEmployee('Budi Event Tunggal', 'SM-040');
    $rina = unifiedRecapEmployee('Rina Anomali Bulan', 'SM-041');

    // Budi has a normal ClockIn + ClockOut on 2026-12-08 with notes
    $budiIn = AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 08:05:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
        'notes' => 'Catatan masuk kantor',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $budi->id,
        'session_anchor_id' => $budiIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-08 17:05:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    // Rina has a NeedsReview anomaly on 2026-12-05 (earlier in same month)
    $rinaIn = AttendanceRecord::query()->create([
        'employee_id' => $rina->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-05',
        'location_status' => GeoLocationStatus::Captured,
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $rina->id,
        'session_anchor_id' => $rinaIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 08:25:00', 'Asia/Makassar')->utc(),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-05',
        'location_status' => GeoLocationStatus::Captured,
    ]);

    // 1. No duplicate clock_in/clock_out in bottom activity list; no collapsible banner; 44px+ tablist
    $component = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-08'])
        ->test('pages::admin.rekap-harian');

    $dailyHtml = $component->html();

    expect($dailyHtml)
        ->toContain('Catatan masuk kantor')
        ->toContain('min-h-11')
        ->toContain('Perlu ditinjau bulan ini')
        ->toContain('$wire.toggleMonthlyNeedsReviewFilter()')
        ->toContain('!border-sanmal-warning/65')
        ->not->toContain('Belum ada aktivitas tambahan pada tanggal ini.')
        ->not->toContain('Pintasan filter kehadiran')
        ->not->toContain('toggleNeedsReviewFilter')
        ->not->toContain('Lihat daftar bulan ini')
        ->not->toContain('Absensi · clock_in')
        ->not->toContain('Absensi · clock_out')
        ->not->toContain('Lihat bukti absensi');

    // 2. Activating monthly needs-review filter shortcut displays monthly anomalies directly in main view with active background
    $activeHtml = $component
        ->call('toggleMonthlyNeedsReviewFilter')
        ->assertSet('reviewScope', 'month')
        ->assertSet('status', 'needs_review')
        ->assertSee('Rina Anomali Bulan')
        ->assertSee('05 Des 2026')
        ->assertDontSee('Budi Event Tunggal')
        ->html();

    expect($activeHtml)
        ->toContain('!border-sanmal-warning !bg-sanmal-warning-surface/75');

    $component
        ->call('toggleMonthlyNeedsReviewFilter')
        ->assertSet('reviewScope', '')
        ->assertSet('status', '')
        ->assertSee('Budi Event Tunggal');
});
