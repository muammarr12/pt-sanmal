<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('attendance page renders native livewire week calendar without flatpickr prototype', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('attendance'));
    $response->assertOk();
    $response->assertDontSee('attendance-date-picker__prototype', false);
    $response->assertDontSee('useFlatpickrPrototype', false);
    $response->assertSee('data-calendar-month-trigger', false);
});
