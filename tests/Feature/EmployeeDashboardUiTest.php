<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee dashboard displays live attendance hero card with punch shortcut and monthly metrics', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-attendance-hero"', false);
    $response->assertSee(__('Status absensi hari ini'));
    $response->assertSee(__('Ringkasan bulan ini'));
});
