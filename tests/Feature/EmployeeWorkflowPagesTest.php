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

    $this->get(route('riwayat-absensi.index'))->assertOk();
    $this->get(route('permohonan.index'))->assertOk();
    $this->get(route('lembur.index'))->assertOk();
    $this->get(route('koreksi-absensi.create'))->assertOk();
});

test('file uploads use a visually hidden input opened by a button', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    $this->get(route('permohonan.create'))
        ->assertOk()
        ->assertSee('type="file"', false)
        ->assertSee('data-flux-input-file', false)
        ->assertSee('pointer-events-none', false)
        ->assertSee('data-flux-button', false);
});

test('employee core navigation keeps dashboard and attendance routes aligned', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="employee-attendance-hero"', false)
        ->assertSee('href="'.route('absensi').'"', false);

    $this->get(route('absensi'))
        ->assertOk()
        ->assertSee(__('Absensi'));

    $this->get(route('my-dashboard'))->assertNotFound();
});
