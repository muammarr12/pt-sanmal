<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

function dailyAttendancePageAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function dailyAttendancePageEmployee(string $name): Employee
{
    $user = User::factory()->create([
        'name' => $name,
        'created_at' => Carbon::parse('2026-11-01 00:00:00'),
    ]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create(['user_id' => $user->id]);
    EmploymentPeriod::query()->create([
        'employee_id' => $employee->id,
        'started_at' => Carbon::parse('2026-11-01 00:00:00', 'Asia/Makassar'),
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    return $employee;
}

afterEach(function (): void {
    Carbon::setTestNow();
});

it('defaults the Livewire daily recap date to the current WITA calendar date', function () {
    $admin = dailyAttendancePageAdmin();

    Carbon::setTestNow(Carbon::parse('2026-11-10 16:30:00 UTC'));

    Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->assertSet('date', '2026-11-11');
});

it('restores the selected date and combined filters from URL query parameters', function () {
    $admin = dailyAttendancePageAdmin();
    $target = dailyAttendancePageEmployee('Pegawai URL Target');
    dailyAttendancePageEmployee('Pegawai URL Lain');

    DailyStatusCorrection::query()->create([
        'employee_id' => $target->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status hadir dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    $leaveType = LeaveType::query()->create([
        'code' => 'izin',
        'name' => 'Izin',
        'is_active' => true,
    ]);

    LeaveRequest::query()->create([
        'employee_id' => $target->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'reason' => 'Menunggu persetujuan admin.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $this->actingAs($admin);

    Livewire::withQueryParams([
        'date' => '2026-11-10',
        'q' => 'Pegawai URL Target',
        'status' => DailyAttendanceStatus::Present->value,
    ])
        ->test('pages::admin.rekap-harian')
        ->assertSet('date', '2026-11-10')
        ->assertSet('search', 'Pegawai URL Target')
        ->assertSet('status', DailyAttendanceStatus::Present->value)
        ->assertSee('Pegawai URL Target')
        ->assertDontSee('Pegawai URL Lain');
});

it('resets Livewire pagination when a URL-bound filter changes', function () {
    $admin = dailyAttendancePageAdmin();

    foreach (range(1, 51) as $number) {
        dailyAttendancePageEmployee(sprintf('Pegawai %03d', $number));
    }

    Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->set('date', '2026-11-10')
        ->call('setPage', 2)
        ->assertSet('paginators.page', 2)
        ->assertSee('Pegawai 051')
        ->set('search', 'Pegawai 001')
        ->assertSet('paginators.page', 1)
        ->assertSee('Pegawai 001')
        ->assertDontSee('Pegawai 051');
});

it('validates URL-bound date and filter values', function () {
    $admin = dailyAttendancePageAdmin();

    $this->actingAs($admin);

    Livewire::withQueryParams([
        'date' => 'not-a-date',
        'status' => 'unknown-status',
    ])
        ->test('pages::admin.rekap-harian')
        ->assertHasErrors(['date', 'status']);
});

it('forbids employee access to the Livewire daily recap page', function () {
    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    Livewire::actingAs($employee)
        ->test('pages::admin.rekap-harian')
        ->assertForbidden();
});

it('renders the validated total work duration in both desktop and mobile daily recap layouts', function () {
    $admin = dailyAttendancePageAdmin();
    $employee = dailyAttendancePageEmployee('Pegawai Dengan Durasi');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:00:00',
        'timezone' => 'Asia/Makassar',
        'timezone_source' => 'legacy',
        'attendance_date' => '2026-11-10',
    ]);

    $clockOut = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 08:00:00',
        'timezone' => 'Asia/Makassar',
        'timezone_source' => 'legacy',
        'attendance_date' => '2026-11-10',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockOut->id,
        'session_anchor_id' => $clockIn->id,
        'requested_type' => AttendanceType::ClockOut->value,
        'requested_recorded_at' => '2026-11-10 08:30:00',
        'attendance_date' => '2026-11-10',
        'reason' => 'Koreksi waktu pulang.',
        'status' => 'approved',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Pegawai Dengan Durasi')
        ->assertSee('8j 30m');
});

it('sums only complete positive sessions in the daily recap duration', function () {
    $admin = dailyAttendancePageAdmin();
    $employee = dailyAttendancePageEmployee('Pegawai Beberapa Sesi');

    foreach ([
        ['2026-11-10 00:00:00', '2026-11-10 01:00:00'],
        ['2026-11-10 02:00:00', '2026-11-10 04:30:00'],
        ['2026-11-10 05:00:00', '2026-11-10 04:00:00'],
    ] as [$clockInAt, $clockOutAt]) {
        $clockIn = AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => $clockInAt,
            'timezone' => 'Asia/Makassar',
            'timezone_source' => 'legacy',
            'attendance_date' => '2026-11-10',
        ]);

        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'session_anchor_id' => $clockIn->id,
            'type' => AttendanceType::ClockOut,
            'work_type' => WorkType::Office,
            'recorded_at' => $clockOutAt,
            'timezone' => 'Asia/Makassar',
            'timezone_source' => 'legacy',
            'attendance_date' => '2026-11-10',
        ]);
    }

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Pegawai Beberapa Sesi')
        ->assertSee('3j 30m');
});

it('renders a semantic seven-column desktop attendance table', function () {
    $admin = dailyAttendancePageAdmin();
    dailyAttendancePageEmployee('Pegawai Tabel');

    Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->assertSee('aria-label="Daftar rekap absensi harian"', false)
        ->assertSee('<table', false)
        ->assertSee('<th', false)
        ->assertSee('Pegawai')
        ->assertSee('Status')
        ->assertSee('Masuk')
        ->assertSee('Pulang')
        ->assertSee('Durasi')
        ->assertSee('Aktivitas')
        ->assertSee('Detail');
});

it('renders an equivalent responsive employee card list for mobile', function () {
    $admin = dailyAttendancePageAdmin();
    dailyAttendancePageEmployee('Pegawai Mobile');

    Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->assertSee('daily-attendance-mobile-list', false)
        ->assertSee('Pegawai Mobile')
        ->assertSee('Lihat aktivitas');
});

it('renders compact mobile status badges, end-aligned actions, and pagination clearance', function () {
    $admin = dailyAttendancePageAdmin();
    $employee = dailyAttendancePageEmployee('Pegawai Perlu Ditinjau');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:00:00',
        'timezone' => 'Asia/Makassar',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-10',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:30:00',
        'timezone' => 'Asia/Makassar',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-10',
    ]);

    $leaveType = LeaveType::query()->create([
        'code' => 'izin',
        'name' => 'Izin',
        'is_active' => true,
    ]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'reason' => 'Menunggu persetujuan admin.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Export')
        ->assertDontSee('Ekspor Excel')
        ->assertSee('daily-attendance-filter-panel', false)
        ->assertSee('justify-end', false)
        ->assertSee('data-testid="daily-attendance-mobile-statuses"', false)
        ->assertDontSee('Perlu perhatian')
        ->assertDontSee('perlu perhatian')
        ->assertSee('Perlu ditinjau')
        ->html();

    expect($html)->toContain('1 aktivitas');
});

it('supports date navigation while preserving the other filters', function () {
    $admin = dailyAttendancePageAdmin();

    Livewire::actingAs($admin)
        ->withQueryParams([
            'date' => '2026-11-10',
            'q' => 'Andi',
            'status' => DailyAttendanceStatus::Present->value,
        ])
        ->test('pages::admin.rekap-harian')
        ->call('previousDay')
        ->assertSet('date', '2026-11-09')
        ->assertSet('search', 'Andi')
        ->assertSet('status', DailyAttendanceStatus::Present->value)
        ->call('nextDay')
        ->assertSet('date', '2026-11-10');
});

it('resets non-date filters without changing the selected report date', function () {
    $admin = dailyAttendancePageAdmin();

    Livewire::actingAs($admin)
        ->withQueryParams([
            'date' => '2026-11-03',
            'q' => 'Andi',
            'status' => DailyAttendanceStatus::Present->value,
        ])
        ->test('pages::admin.rekap-harian')
        ->call('resetFilters')
        ->assertSet('date', '2026-11-03')
        ->assertSet('search', '')
        ->assertSet('status', '');
});

it('renders the batched employee activity timeline in desktop and mobile disclosures', function () {
    $admin = dailyAttendancePageAdmin();
    $employee = dailyAttendancePageEmployee('Pegawai Dengan Timeline');
    $leaveType = LeaveType::query()->create([
        'code' => 'sakit-timeline',
        'name' => 'Sakit',
        'is_active' => true,
    ]);
    $leave = LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'reason' => 'Sedang menjalani pemeriksaan.',
        'status' => LeaveRequestStatus::Pending,
    ]);
    $leave->forceFill([
        'created_at' => Carbon::parse('2026-11-10 01:15:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-10 01:15:00', 'UTC'),
    ])->saveQuietly();

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('daily-attendance-detail-'.$employee->id, false)
        ->assertSee('daily-attendance-mobile-detail-'.$employee->id, false)
        ->assertSee('x-data="{ expanded: false }"', false)
        ->assertSee('x-on:click="expanded = ! expanded"', false)
        ->assertSee('x-bind:aria-expanded="expanded"', false)
        ->assertSee('aria-controls="daily-attendance-detail-'.$employee->id.'"', false)
        ->assertSee('aria-controls="daily-attendance-mobile-detail-'.$employee->id.'"', false)
        ->assertSee('Aktivitas pada tanggal ini')
        ->assertSee('Sakit')
        ->assertSee('Menunggu')
        ->assertSee('Sedang menjalani pemeriksaan.')
        ->assertSee('09:15')
        ->assertSee(route('admin.permohonan.show', $leave), false)
        ->html();

    expect(substr_count($html, 'x-on:click="expanded = ! expanded"'))
        ->toBe(2)
        ->and($html)
        ->toContain('x-show="expanded"')
        ->not->toContain('wire:click="toggle');
});

it('renders a clear empty state inside each employee activity disclosure without redundant secondary activity block', function () {
    $admin = dailyAttendancePageAdmin();
    dailyAttendancePageEmployee('Pegawai Tanpa Aktivitas');

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Belum ada event absensi tercatat pada tanggal ini.')
        ->assertDontSee('Belum ada aktivitas tambahan pada tanggal ini.');
});

it('renders one always-visible inline filter form without changing Livewire bindings', function () {
    $admin = dailyAttendancePageAdmin();

    $html = Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->assertDontSee('admin-filter-dialog-title', false)
        ->assertDontSee('x-bind:aria-modal=', false)
        ->assertSee('sm:grid-cols-4', false)
        ->assertSee('name="date"', false)
        ->assertSee('wire:model.live="date"', false)
        ->assertSee('Tanggal rekap')
        ->assertSee('Hari sebelumnya')
        ->assertSee('Hari berikutnya')
        ->assertSee('Hari ini')
        ->assertSee('wire:model.live.debounce.300ms="search"', false)
        ->assertSee('wire:model.live="status"', false)
        ->assertDontSee('daily-attendance-activity', false)
        ->html();

    expect(substr_count($html, 'name="date"'))->toBe(1)
        ->and(substr_count($html, 'data-date-picker-root'))->toBe(1)
        ->and(substr_count($html, 'name="daily-attendance-search"'))->toBe(1)
        ->and(substr_count($html, 'name="daily-attendance-status"'))->toBe(1)
        ->and($html)->not->toContain('wire:model.live="activity"')
        ->and($html)->not->toContain('aria-label="Navigasi tanggal rekap"');
});

it('shows the daily status correction trigger and form target on the Livewire page', function () {
    $admin = dailyAttendancePageAdmin();
    dailyAttendancePageEmployee('Pegawai Tombol Koreksi');

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Koreksi status harian')
        ->assertSee(route('admin.rekap-harian.correct'), false)
        ->assertSee('daily-correction-desktop-', false)
        ->assertSee('daily-correction-mobile-', false);
});

it('refreshes the daily recap with visible-only polling instead of a dead Echo listener', function () {
    $admin = dailyAttendancePageAdmin();

    $html = Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($html)->toContain('wire:poll.visible.60s')
        ->and($html)->not->toContain("window.Echo.private('attendance.*')");
});

it('does not register visible-only polling in monthly mode', function () {
    $admin = dailyAttendancePageAdmin();

    $monthlyHtml = Livewire::actingAs($admin)
        ->withQueryParams(['mode' => 'monthly'])
        ->test('pages::admin.rekap-harian')
        ->assertSet('mode', 'monthly')
        ->html();

    expect($monthlyHtml)->not->toContain('wire:poll.visible.60s');
});

it('shows the admin correction reason in the daily recap row', function () {
    $admin = dailyAttendancePageAdmin();
    $employee = dailyAttendancePageEmployee('Pegawai Alasan Koreksi');

    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Surat dokter diterima admin.',
        'created_by' => $admin->id,
    ]);

    Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Surat dokter diterima admin.');
});

it('exposes estimated row counts on every recap export option', function () {
    $admin = dailyAttendancePageAdmin();
    dailyAttendancePageEmployee('Pegawai Estimasi Satu');
    dailyAttendancePageEmployee('Pegawai Estimasi Dua');

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-12-01'])
        ->test('pages::admin.rekap-harian')
        ->html();

    expect($html)->toContain('data-estimated-rows="2"')
        ->and($html)->toContain('data-estimated-rows="62"')
        ->and($html)->not->toContain('allowAsync')
        ->and($html)->not->toContain('Proses di latar belakang (antrean)');
});
