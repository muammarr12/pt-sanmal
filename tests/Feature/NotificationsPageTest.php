<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('notifications page renders employee dialect', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('notifications.index'));

    $response->assertOk()
        ->assertSee('Notifikasi sistem', false)
        ->assertSee('Pemberitahuan aktivitas dan perubahan yang tercatat oleh sistem.', false)
        ->assertSee('bg-sanmal-surface-page', false)
        ->assertSee('rounded-[var(--sanmal-dialect-radius-lg)]', false)
        ->assertSee('text-[var(--sanmal-text-primary)]', false)
        ->assertSee('text-[var(--sanmal-text-secondary)]', false)
        ->assertSee('leading-relaxed', false);
});
