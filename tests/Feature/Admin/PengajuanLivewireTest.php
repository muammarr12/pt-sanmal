<?php

use App\Enums\UserRole;
use App\Livewire\Admin\AdminPengajuan;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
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
    $response->assertSee('Permintaan Reset Password');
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
    $response->assertSee('Ekspor');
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
