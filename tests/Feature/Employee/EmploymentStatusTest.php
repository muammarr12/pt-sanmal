<?php

use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

function employmentStatusSuperadmin(): User
{
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    return $superadmin;
}

it('renders employment status select on employee create form', function () {
    $superadmin = employmentStatusSuperadmin();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->assertSee('name="employment_status"', false)
        ->assertSee(__('Status kepegawaian'));
});

it('renders employment status select on employee edit form', function () {
    $superadmin = employmentStatusSuperadmin();
    $user = User::factory()->create(['name' => 'Pegawai Status', 'email' => 'status@example.com']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'position' => 'calibration_technician',
        'employee_number' => 'EMP-STATUS',
        'joined_at' => '2026-11-01',
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('name="employment_status"', false)
        ->assertSee(__('Status kepegawaian'));
});
