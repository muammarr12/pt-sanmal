<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

function dataMasterAdminUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

test('admin employees page emits dialect badge marker', function () {
    $admin = dataMasterAdminUser();
    $employeeUser = User::factory()->create();
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::query()->create(['user_id' => $employeeUser->id]);

    $this->actingAs($admin)
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('sanmal-badge-dialect', false);
});
