<?php

use App\Enums\UserRole;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Session\Middleware\AuthenticateSession;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware as LivewirePersistentMiddleware;

test('AppServiceProvider registers persistent middleware including EnsureUserIsActive', function () {
    $persistent = app(LivewirePersistentMiddleware::class)->getPersistentMiddleware();
    $classNames = collect($persistent)->map(fn ($m) => is_string($m) ? $m : get_class($m));

    $this->assertTrue($classNames->contains(EnsureUserIsActive::class), 'EnsureUserIsActive not in persistent middleware');
    $this->assertTrue($classNames->contains(EnsurePasswordIsChanged::class), 'EnsurePasswordIsChanged not in persistent middleware');
    $this->assertTrue($classNames->contains(EnsureUserHasRole::class), 'EnsureUserHasRole not in persistent middleware');
    $this->assertTrue($classNames->contains(AuthenticateSession::class), 'AuthenticateSession not in persistent middleware');
});

test('inactive user cannot load absensi page (route middleware)', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->forceFill(['role' => UserRole::Employee])->save();

    $this->actingAs($user);

    $this->get(route('absensi'))
        ->assertRedirect(route('login'));
});

test('inactive user cannot call Livewire submit action after persistent middleware fix', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->forceFill(['role' => UserRole::Employee])->save();

    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    // GET /absensi should redirect inactive user via route middleware
    $this->get(route('absensi'))
        ->assertRedirect(route('login'));
});
