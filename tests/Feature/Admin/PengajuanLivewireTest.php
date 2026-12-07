<?php

use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Livewire\Admin\AdminPengajuan;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Livewire\Livewire;

it('mounts with default tab permohonan and loads items', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
});

it('renders all four tabs', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
    $response->assertSee('Lembur');
    $response->assertSee('Koreksi Absensi');
    $response->assertSee('Permintaan Reset Kata Sandi');
});

it('filters items by status via URL query string', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian pending',
        'status' => 'pending',
    ]);
    $leaveType2 = LeaveType::query()->create(['code' => 'SAK', 'name' => 'Sakit', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType2->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian approved',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', [
        'tab' => 'permohonan',
        'status' => 'pending',
    ]));

    $response->assertOk();
    $response->assertSee('Menunggu');
    // Only 1 item should appear (the pending one)
    $response->assertSee('1–1 dari 1');
    $response->assertSee($employee->user->name);
    $response->assertSee('Cuti Tahunan');
});

it('renders export button with ExportRangeOptions in page header', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Daftar Pengajuan');
    $response->assertSee('Export');
    $response->assertSee('Hari ini');
    $response->assertSee('Minggu ini');
    $response->assertSee('Bulan ini');
});

it('shows sort direction arrow on Diajukan column by default', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Diajukan');
    $response->assertSee('data-flux-table-sortable'); // flux:table renders sort arrow via flux:icon chevron SVG
});

it('setStatus updates status filter and resets page without error', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();

    $this->actingAs($admin);

    Livewire::test(AdminPengajuan::class)
        ->call('setStatus', 'approved')
        ->assertHasNoErrors()
        ->assertSet('status', 'approved');
});

it('setStatus switches status and keeps page at 1', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class)
        ->call('gotoPage', 3)
        ->call('setStatus', 'pending')
        ->assertHasNoErrors();

    $component->call('setStatus', 'approved')
        ->assertHasNoErrors()
        ->assertSet('status', 'approved')
        ->assertSet('paginators.page', 1);
});

it('applies status filter on reset password tab', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();

    $pendingUser = User::factory()->create([
        'role' => UserRole::Employee->value,
        'name' => 'Pegawai Pending',
        'is_active' => true,
    ]);
    $approvedUser = User::factory()->create([
        'role' => UserRole::Employee->value,
        'name' => 'Pegawai Approved',
        'is_active' => true,
    ]);

    PasswordResetRequest::query()->create(['user_id' => $pendingUser->id, 'status' => 'pending']);
    PasswordResetRequest::query()->create(['user_id' => $approvedUser->id, 'status' => 'approved']);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class)
        ->set('tab', 'reset-password')
        ->set('status', 'pending');

    expect($component->instance()->items)->toHaveCount(1)
        ->and($component->instance()->items->first()->user_id)->toBe($pendingUser->id);
});

it('sorts by employee name through the user relation', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    foreach (['Zebra' => 'EMP-Z', 'Anwar' => 'EMP-A'] as $name => $number) {
        $user = User::factory()->create(['name' => $name, 'is_active' => true]);
        $employee = Employee::create(['user_id' => $user->id, 'employee_number' => $number]);
        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'reason' => 'Keperluan pengujian urutan',
            'status' => 'pending',
        ]);
    }

    $this->actingAs($admin);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', [
        'tab' => 'permohonan',
        'sort_by' => 'employee_name',
        'sort_direction' => 'asc',
    ]));
    $response->assertOk();

    $component = Livewire::test(AdminPengajuan::class)
        ->set('sort_by', 'employee_name')
        ->set('sort_direction', 'asc');

    $names = $component->instance()->items
        ->map(fn ($item) => $item->employee?->user?->name)
        ->all();

    expect($names)->toBe(['Anwar', 'Zebra']);
});

it('falls back to created_at for an unknown sort column from the query string', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', [
        'tab' => 'permohonan',
        'sort_by' => 'no_such_column',
        'sort_direction' => 'desc',
    ]));

    $response->assertOk();
});

it('shows empty state when a tab has no items', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', ['tab' => 'lembur']));

    $response->assertOk();
    $response->assertSee('Tidak ada pengajuan pada filter ini.');
});

it('leave type filter applies only to the permohonan tab', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian',
        'status' => 'pending',
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class, ['tab' => 'lembur', 'leave_type_id' => $leaveType->id]);

    expect($component->instance()->items)->toHaveCount(0);
});

it('computes accurate metrics for approved, rejected, pending, and total without mutating base query', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    foreach (['pending', 'approved', 'approved', 'rejected'] as $status) {
        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'reason' => 'Pengujian metrik '.$status,
            'status' => $status,
        ]);
    }

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class);
    $metrics = $component->instance()->metrics;

    expect($metrics['total'])->toBe(4)
        ->and($metrics['pending_global'])->toBe(1)
        ->and($metrics['pending'])->toBe(1)
        ->and($metrics['approved'])->toBe(2)
        ->and($metrics['rejected'])->toBe(1);
});

it('filters lembur tab by session_date range without error', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-10',
        'scheduled_start_at' => '2026-11-10 18:00:00',
        'scheduled_end_at' => '2026-11-10 20:00:00',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'timezone' => 'Asia/Makassar',
        'reason' => 'Lembur dalam rentang',
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-25',
        'scheduled_start_at' => '2026-11-25 18:00:00',
        'scheduled_end_at' => '2026-11-25 20:00:00',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'timezone' => 'Asia/Makassar',
        'reason' => 'Lembur di luar rentang',
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class, [
        'tab' => 'lembur',
        'from' => '2026-11-01',
        'to' => '2026-11-15',
    ]);

    expect($component->instance()->items)->toHaveCount(1)
        ->and($component->instance()->items->first()->reason)->toBe('Lembur dalam rentang');

    $component->assertSee('10/11/2026');
});

it('filters koreksi-absensi tab by attendance_date range and search', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();

    $budiUser = User::factory()->create(['name' => 'Budi Santoso', 'is_active' => true]);
    $budi = Employee::create(['user_id' => $budiUser->id, 'employee_number' => 'EMP-101']);

    $sitiUser = User::factory()->create(['name' => 'Siti Aminah', 'is_active' => true]);
    $siti = Employee::create(['user_id' => $sitiUser->id, 'employee_number' => 'EMP-202']);

    AttendanceCorrection::query()->create([
        'employee_id' => $budi->id,
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => '2026-11-05 08:00:00',
        'attendance_date' => '2026-11-05',
        'reason' => 'Lupa absen masuk',
        'status' => 'pending',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $siti->id,
        'requested_type' => AttendanceType::ClockOut,
        'requested_recorded_at' => '2026-11-05 17:00:00',
        'attendance_date' => '2026-11-05',
        'reason' => 'Lupa absen pulang',
        'status' => 'cancelled',
    ]);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class, [
        'tab' => 'koreksi-absensi',
        'from' => '2026-11-01',
        'to' => '2026-11-10',
        'search' => 'EMP-101',
    ]);

    expect($component->instance()->items)->toHaveCount(1)
        ->and($component->instance()->items->first()->employee_id)->toBe($budi->id);
});

it('sorts by employee_name even when created_at timestamps differ', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    $zebraUser = User::factory()->create(['name' => 'Zebra', 'is_active' => true]);
    $zebra = Employee::create(['user_id' => $zebraUser->id, 'employee_number' => 'EMP-Z']);
    $zebraReq = LeaveRequest::query()->create([
        'employee_id' => $zebra->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Zebra request',
        'status' => 'pending',
    ]);
    $zebraReq->forceFill(['created_at' => now()])->save();

    $anwarUser = User::factory()->create(['name' => 'Anwar', 'is_active' => true]);
    $anwar = Employee::create(['user_id' => $anwarUser->id, 'employee_number' => 'EMP-A']);
    $anwarReq = LeaveRequest::query()->create([
        'employee_id' => $anwar->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Anwar request',
        'status' => 'pending',
    ]);
    $anwarReq->forceFill(['created_at' => now()->subDays(3)])->save();

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class)
        ->call('sortBy', 'employee_name');

    $names = $component->instance()->items
        ->map(fn ($item) => $item->employee?->user?->name)
        ->all();

    expect($names)->toBe(['Anwar', 'Zebra']);
});

it('switches tab reactively via setTab and resets incompatible sort column', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();

    $this->actingAs($admin);

    Livewire::test(AdminPengajuan::class, ['sort_by' => 'leave_type_id', 'sort_direction' => 'asc'])
        ->call('setTab', 'reset-password')
        ->assertSet('tab', 'reset-password')
        ->assertSet('sort_by', 'created_at')
        ->assertSet('sort_direction', 'desc')
        ->assertHasNoErrors();
});

it('provides pending tabCounts across all four tabs', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $empUser = User::factory()->create(['role' => UserRole::Employee->value, 'is_active' => true]);
    $employee = Employee::create(['user_id' => $empUser->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Pending leave',
        'status' => 'pending',
    ]);

    PasswordResetRequest::query()->create(['user_id' => $empUser->id, 'status' => 'pending']);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class);

    expect($component->instance()->tabCounts)->toBe([
        'permohonan' => 1,
        'lembur' => 0,
        'koreksi-absensi' => 0,
        'reset-password' => 1,
    ]);
});

it('filters reset password requests by date while sorted by employee name', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee->value, 'is_active' => true])->save();
    PasswordResetRequest::query()->create(['user_id' => $employee->id, 'status' => 'pending']);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class)
        ->set('tab', 'reset-password')
        ->call('sortBy', 'employee_name')
        ->set('from', now()->subDay()->toDateString())
        ->set('to', now()->addDay()->toDateString())
        ->assertOk();

    expect($component->instance()->items)->toHaveCount(1);
});
