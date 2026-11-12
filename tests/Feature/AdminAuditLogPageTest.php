<?php

use App\Enums\UserRole;
use App\Models\User;

function auditLogPageAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
    ])->save();

    return $user;
}

it('renders the audit log filters in the adaptive Admin panel and preserves GET query keys', function () {
    $this->actingAs(auditLogPageAdmin())
        ->get(route('admin.audit-logs.index', [
            'action' => 'leave.approved',
            'from' => '2026-11-01',
            'to' => '2026-11-12',
        ]))
        ->assertOk()
        ->assertSee('Filter')
        ->assertSee('x-bind:role=', false)
        ->assertSee('x-bind:aria-modal=', false)
        ->assertSee('x-trap.noscroll=', false)
        ->assertSee('name="action"', false)
        ->assertSee('name="from"', false)
        ->assertSee('name="to"', false)
        ->assertDontSee('name="q"', false)
        ->assertSee('value="leave.approved"', false)
        ->assertSee('2026-11-01')
        ->assertSee('2026-11-12');
});

it('retains the existing audit log date range validation', function () {
    $this->actingAs(auditLogPageAdmin())
        ->from(route('admin.audit-logs.index'))
        ->get(route('admin.audit-logs.index', [
            'from' => '2026-11-12',
            'to' => '2026-11-01',
        ]))
        ->assertRedirect(route('admin.audit-logs.index'))
        ->assertSessionHasErrors('to');
});
