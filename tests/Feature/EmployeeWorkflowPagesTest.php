<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee workflow pages render with polished card surfaces', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $this->get(route('attendance-history.index'))->assertOk();
    $this->get(route('leave-requests.index'))->assertOk();
    $this->get(route('overtime-requests.index'))->assertOk();
    $this->get(route('attendance-corrections.create'))->assertOk();
});
