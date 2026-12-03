<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

function adminAccessUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'is_active' => true,
    ])->save();

    return $user;
}

it('denies employees access to administrative detail and decision endpoints', function () {
    $employee = adminAccessUser(UserRole::Employee);
    $targetUser = User::factory()->create();
    $targetEmployee = Employee::query()->create(['user_id' => $targetUser->id]);

    $this->actingAs($employee)
        ->post(route('admin.pegawai.temporary-password', $targetEmployee))
        ->assertForbidden();

    $this->actingAs($employee)
        ->post(route('admin.rekap-harian.correct'), [
            'employee_id' => $targetEmployee->id,
            'attendance_date' => '2026-11-02',
            'status' => 'absent',
            'reason' => 'Koreksi untuk pengujian permission.',
        ])
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.pengajuan', ['tab' => 'permohonan']))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.pengajuan', ['tab' => 'lembur']))
        ->assertForbidden();
});

it('allows both administrator roles to access administrative employee pages', function () {
    foreach ([UserRole::Admin, UserRole::Superadmin] as $role) {
        $user = adminAccessUser($role);

        $this->actingAs($user)
            ->get(route('admin.pegawai.index'))
            ->assertOk();
    }
});

it('ignores role escalation fields when an admin updates an employee account', function () {
    $admin = adminAccessUser(UserRole::Admin);
    $employeeUser = adminAccessUser(UserRole::Employee);
    $employee = Employee::query()->create(['user_id' => $employeeUser->id, 'position' => 'technician']);

    $this->actingAs($admin)
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employeeUser->name,
            'email' => $employeeUser->email,
            'position' => 'technician',
            'is_active' => true,
            'role' => 'superadmin',
        ])
        ->assertRedirect();

    expect($employeeUser->fresh()->role)->toBe(UserRole::Employee);
});

it('limits admin account management to employee accounts and reserves admin accounts for superadmin', function () {
    $admin = adminAccessUser(UserRole::Admin);
    $employeeUser = adminAccessUser(UserRole::Employee);
    Employee::query()->create(['user_id' => $employeeUser->id, 'position' => 'technician']);
    $otherAdmin = adminAccessUser(UserRole::Admin);
    $adminProfile = Employee::query()->create(['user_id' => $otherAdmin->id, 'position' => 'staff_administration']);

    $this->actingAs($admin)
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee($employeeUser->email)
        ->assertDontSee($otherAdmin->email);

    $this->actingAs($admin)
        ->get(route('admin.pegawai.edit', $adminProfile))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.pegawai.update', $adminProfile), [
            'name' => 'Tidak Boleh Diubah',
            'email' => 'admin-target@example.test',
            'position' => 'staff_administration',
            'is_active' => false,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.pegawai.temporary-password', $adminProfile))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.pegawai.rotate-temporary-password', $adminProfile))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.pegawai.resend-activation', $adminProfile))
        ->assertForbidden();

    $this->actingAs(adminAccessUser(UserRole::Superadmin))
        ->get(route('admin.pegawai.edit', $adminProfile))
        ->assertOk();
});

it('forbids a superadmin from deactivating themselves', function () {
    $superadmin = adminAccessUser(UserRole::Superadmin);
    $employee = Employee::query()->create(['user_id' => $superadmin->id, 'position' => 'staff_administration']);

    $this->actingAs($superadmin)
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'position' => 'staff_administration',
            'joined_at' => '2026-11-01',
            'is_active' => false,
            'employment_status' => 'permanent',
        ])
        ->assertStatus(403);

    expect($superadmin->fresh()->is_active)->toBeTrue();
});

it('allows superadmin to deactivate an admin or employee account', function () {
    $superadmin = adminAccessUser(UserRole::Superadmin);
    $adminUser = adminAccessUser(UserRole::Admin);
    $employeeUser = adminAccessUser(UserRole::Employee);
    $superadminEmp = Employee::query()->create(['user_id' => $superadmin->id, 'position' => 'staff_administration']);
    $adminEmp = Employee::query()->create(['user_id' => $adminUser->id, 'position' => 'staff_administration']);
    $employeeEmp = Employee::query()->create(['user_id' => $employeeUser->id, 'position' => 'technician']);

    $this->actingAs($superadmin)
        ->put(route('admin.pegawai.update', $adminEmp), [
            'name' => $adminUser->name,
            'email' => $adminUser->email,
            'role' => 'admin',
            'position' => 'staff_administration',
            'joined_at' => '2026-11-01',
            'is_active' => false,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($adminUser->fresh()->is_active)->toBeFalse();
});

it('lets only superadmin open the employee account creation form', function () {
    $this->actingAs(adminAccessUser(UserRole::Superadmin))
        ->get(route('admin.pegawai.create'))
        ->assertOk();

    $this->actingAs(adminAccessUser(UserRole::Admin))
        ->get(route('admin.pegawai.create'))
        ->assertForbidden();

    $this->actingAs(adminAccessUser(UserRole::Employee))
        ->get(route('admin.pegawai.create'))
        ->assertForbidden();
});

it('rejects direct employee account creation requests from admin and employee roles', function () {
    $payload = [
        'name' => 'Pegawai Ditolak',
        'email' => 'pegawai.ditolak@example.com',
        'employee_number' => 'EMP-DENIED',
        'phone' => '081234567890',
        'title_id' => null,
        'joined_at' => '2026-11-05',
    ];

    foreach ([UserRole::Admin, UserRole::Employee] as $role) {
        $this->actingAs(adminAccessUser($role))
            ->post(route('admin.pegawai.store'), $payload)
            ->assertForbidden();
    }

    expect(User::query()->where('email', 'pegawai.ditolak@example.com')->exists())->toBeFalse()
        ->and(Employee::query()->where('employee_number', 'EMP-DENIED')->exists())->toBeFalse();
});

it('keeps existing employee management available to admin and superadmin but not employees', function () {
    $targetUser = User::factory()->create();
    $targetEmployee = Employee::query()->create(['user_id' => $targetUser->id]);

    foreach ([UserRole::Admin, UserRole::Superadmin] as $role) {
        $this->actingAs(adminAccessUser($role))
            ->get(route('admin.pegawai.edit', $targetEmployee))
            ->assertOk();
    }

    $this->actingAs(adminAccessUser(UserRole::Employee))
        ->get(route('admin.pegawai.index'))
        ->assertForbidden();

    $this->actingAs(adminAccessUser(UserRole::Employee))
        ->get(route('admin.pegawai.edit', $targetEmployee))
        ->assertForbidden();
});
