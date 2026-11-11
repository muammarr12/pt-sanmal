<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee mobile floating dock renders for authenticated employee', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-mobile-dock"', false);
    $response->assertSee(route('attendance'), false);
    $response->assertSee(route('attendance-history.index'), false);
    $response->assertSee(route('leave-requests.index'), false);
});
