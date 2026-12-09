<?php

use App\Enums\UserRole;
use App\Livewire\Employee\AttendancePage;
use App\Models\Employee;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function attendancePageSecurityEmployeeUser(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    return $user;
}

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

test('today date is locked against client updates', function () {
    $component = Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class);

    expect(fn () => $component->set('todayDate', '2000-01-01'))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $component->assertSet('todayDate', now('Asia/Makassar')->toDateString());
});

test('valid selected date updates the calendar month', function () {
    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-12-10')
        ->assertSet('selectedDate', '2026-12-10')
        ->assertSet('calendarMonth', '2026-12-01');
});

test('impossible selected date is rejected without a server error', function () {
    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-02-30')
        ->assertStatus(422);
});

test('malformed selected date is rejected without a server error', function () {
    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('selectedDate', 'not-a-date')
        ->assertStatus(422);
});

test('calendar month only accepts the first day of a valid month', function () {
    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('calendarMonth', '2026-12-01')
        ->assertSet('calendarMonth', '2026-12-01');

    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('calendarMonth', '2026-12-02')
        ->assertStatus(422);
});

test('malformed calendar month is rejected without a server error', function () {
    Livewire::actingAs(attendancePageSecurityEmployeeUser())
        ->test(AttendancePage::class)
        ->set('calendarMonth', '2026-13-01')
        ->assertStatus(422);
});
