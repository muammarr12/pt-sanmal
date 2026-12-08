<?php

use App\Enums\EmploymentStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\Employee;
use App\Models\User;

it('restores the selected enum values on editable forms', function (): void {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employeeUser = User::factory()->create();
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $employeeUser->id,
        'employment_status' => EmploymentStatus::Contract,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('value="contract"', false)
        ->assertSee('selected', false)
        ->assertSee(EmploymentStatus::Contract->label());

    expect(OvertimeFinalizationSource::Actual->value)->toBe('actual')
        ->and(OvertimeFinalizationSource::cases())->toBe([
            OvertimeFinalizationSource::Actual,
            OvertimeFinalizationSource::Manual,
        ])
        ->and(WorkType::Onsite->label())->toBe('Onsite');
});
