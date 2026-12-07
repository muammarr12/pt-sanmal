<?php

use App\Enums\UserRole;
use App\Livewire\Employee\AttendancePage;
use App\Models\Employee;
use App\Models\User;
use Livewire\Livewire;

test('attendance page renders native livewire week calendar without flatpickr prototype', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('absensi'));
    $response->assertOk();
    $response->assertDontSee('attendance-date-picker__prototype', false);
    $response->assertDontSee('useFlatpickrPrototype', false);
    $response->assertSee('data-calendar-month-trigger', false);
});

test('employee attendance page offers office and onsite work types without location or project selectors', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    Livewire::actingAs($user)
        ->test(AttendancePage::class)
        ->assertSee('Kantor')
        ->assertSee('Onsite')
        ->assertDontSee('name="locationId"', false)
        ->assertDontSee('name="projectId"', false)
        ->set('workType', 'onsite')
        ->assertDontSee('name="projectId"', false);
});
