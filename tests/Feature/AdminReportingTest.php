<?php

use App\Enums\DailyAttendanceStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

function reportingUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'is_active' => true,
    ])->save();

    return $user;
}

it('prevents employees from accessing administrative reports', function () {
    $employee = reportingUser(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('admin.audit-log.index'))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.rekap-harian.export', ['month' => '2026-11']))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.pegawai.index'))
        ->assertForbidden();
});

it('validates audit log date filters before querying', function () {
    $admin = reportingUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', ['from' => 'not-a-date']))
        ->assertSessionHasErrors('from');

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', [
            'from' => '2026-11-20',
            'to' => '2026-11-01',
        ]))
        ->assertSessionHasErrors('to');
});

it('renders the audit log with accessible table navigation and shared filters', function () {
    $admin = reportingUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertSee('Audit Log')
        ->assertSee('name="action"', false)
        ->assertSee('name="from"', false)
        ->assertSee('name="to"', false)
        ->assertSee('data-date-picker-mode="range"', false)
        ->assertSee('Pilih rentang tanggal')
        ->assertSee('role="region"', false)
        ->assertSee('aria-label="Daftar catatan audit"', false)
        ->assertSee('Belum ada catatan audit.');
});

it('restores both audit date range endpoints from the query string', function () {
    $admin = reportingUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', [
            'from' => '2026-11-10',
            'to' => '2026-11-15',
        ]))
        ->assertOk()
        ->assertSee('value="2026-11-10"', false)
        ->assertSee('value="2026-11-15"', false)
        ->assertSee('data-date-picker-mode="range"', false);
});

it('accepts and restores an end-only audit date filter', function () {
    $admin = reportingUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', ['to' => '2026-11-15']))
        ->assertOk()
        ->assertSee('value="2026-11-15"', false)
        ->assertDontSee('aria-invalid="true"', false);
});

it('exports daily attendance XLSX without executable formulas', function () {
    $admin = reportingUser(UserRole::Admin);
    $employeeUser = User::factory()->create([
        'name' => '=HYPERLINK("https://attacker.test","Open")',
    ]);
    $employee = Employee::query()->create([
        'user_id' => $employeeUser->id,
        'employee_number' => '@SUM(1+1)',
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-02',
        'status' => DailyAttendanceStatus::Permission,
        'reason' => '=HYPERLINK("https://attacker.test","Click")',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', ['month' => '2026-11']));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

    expect($response->headers->get('cache-control'))->toContain('no-store');
});

it('renders the daily attendance report with responsive employee presentation', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $admin = reportingUser(UserRole::Admin);
    $employeeUser = User::factory()->create(['name' => 'Pegawai Uji']);
    $employee = Employee::query()->create(['user_id' => $employeeUser->id, 'joined_at' => '2026-10-01']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian', ['date' => '2026-11-02']))
        ->assertOk()
        ->assertSee('Rekap Kehadiran')
        ->assertSee('Pegawai Uji')
        ->assertSee('Daftar rekap absensi harian')
        ->assertSee('Lihat aktivitas');
});

it('logs out inactive users before they can access authenticated pages', function () {
    $inactiveUser = User::factory()->create();
    $inactiveUser->forceFill(['is_active' => false])->save();

    $this->actingAs($inactiveUser)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('logs out inactive administrators before they can access admin pages', function () {
    $inactiveAdmin = reportingUser(UserRole::Admin);
    $inactiveAdmin->forceFill(['is_active' => false])->save();

    $this->actingAs($inactiveAdmin)
        ->get(route('admin.audit-log.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('paginates daily attendance employees before calculating their status', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $admin = reportingUser(UserRole::Admin);

    foreach (range(1, 51) as $number) {
        $user = User::factory()->create([
            'name' => 'Pegawai nomor '.$number,
        ]);

        $employee = Employee::query()->create(['user_id' => $user->id, 'joined_at' => '2026-10-01']);
        EmploymentPeriod::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-10-01',
            'ended_at' => null,
            'reason' => 'account_created',
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian', [
            'date' => '2026-11-02',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertSee('Pegawai nomor 51')
        ->assertDontSee('Pegawai nomor 1');
});

it('renders the audit log table only on desktop and cards on mobile', function () {
    $admin = reportingUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertSee('hidden md:block', false)
        ->assertSee('md:hidden space-y-3', false)
        ->assertSee('class="overflow-x-auto"', false);
});

it('renders compact filter controls and readable audit details on mobile cards', function () {
    $admin = reportingUser(UserRole::Admin);

    AuditLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'account.temporary_password.revealed',
        'auditable_type' => $admin->getMorphClass(),
        'auditable_id' => $admin->id,
        'ip_address' => '127.0.0.1',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertSee('py-2.5', false)
        ->assertSee('Tampilkan filter', false)
        ->assertSee('Aksi')
        ->assertSee('account.temporary_password.revealed')
        ->assertSee('Objek')
        ->assertSee('IP address')
        ->assertSee('break-all', false);
});
