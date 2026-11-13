<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee mobile floating dock renders for authenticated employee with tactile feedback and route links', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-mobile-dock"', false);
    $response->assertSee('sanmal-dock', false);
    $response->assertSee('sanmal-press', false);
    $response->assertSee('grid-cols-5', false);
    $response->assertSee('max-w-sm', false);
    $response->assertSee('w-full min-w-0', false);
    $response->assertSee('w-full min-w-0 flex-1', false);
    $response->assertSee(route('attendance'), false);
    $response->assertSee(route('attendance-history.index'), false);
    $response->assertSee(route('leave-requests.index'), false);
    $response->assertSee(route('profile.edit'), false);
});

test('employee layout contains bottom padding compensation for mobile dock', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('pb-28 lg:pb-0', false);
    $response->assertSee('w-full min-w-0', false);
    $response->assertSee('w-full min-w-0 flex-1', false);
    $response->assertSee('min-h-dvh w-full min-w-0 bg-sanmal-surface-page dark:bg-sanmal-surface-page-dark', false);
    $response->assertDontSee('min-h-dvh bg-sanmal-surface-sidebar dark:bg-sanmal-surface-page-dark', false);
});
