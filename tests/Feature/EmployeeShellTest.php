<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee shell uses employee dialect and touch targets', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-test="sidebar-theme-toggle"', false)
        ->assertSee('data-test="mobile-theme-toggle"', false)
        ->assertSee('dialect-employee', false)
        ->assertSee('aria-label="Toggle sidebar"', false)
        ->assertSee('min-h-11', false)
        ->assertSee(__('Beranda'), false)
        ->assertSee(__('Absensi'), false)
        ->assertSee(__('Riwayat'), false)
        ->assertSee(__('Permohonan'), false)
        ->assertSee(__('Lembur'), false);

    $themeButtons = preg_match_all(
        '/<button\\b(?=[^>]*data-test="(?:sidebar-theme-toggle|mobile-theme-toggle)")(?=[^>]*min-h-11 min-w-11)[^>]*>/s',
        $response->getContent(),
    );

    expect($themeButtons)->toBe(2);
});

test('employee attendance route retains the employee mobile dock', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('attendance'));

    $response->assertOk()
        ->assertSee('dialect-employee', false)
        ->assertSee('data-test="employee-mobile-dock"', false)
        ->assertDontSee('data-test="admin-mobile-header"', false)
        ->assertSee('pb-28 lg:pb-0', false)
        ->assertSee('w-full min-w-0 flex-1', false)
        ->assertSee('data-test="employee-mobile-dock"', false);
});

test('admin shell does not use employee dialect', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertDontSee('dialect-employee', false);
});

test('admin mobile shell keeps the admin drawer and hides the employee dock when an employee profile exists', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('admin.projects.index'));

    $response->assertOk()
        ->assertSee('dialect-admin', false)
        ->assertSee('data-test="admin-mobile-header"', false)
        ->assertSee('aria-label="Toggle sidebar"', false)
        ->assertSee(__('Proyek'))
        ->assertDontSee('data-test="employee-mobile-dock"', false)
        ->assertDontSee('pb-28 lg:pb-0', false);
});

test('admin personal employee routes keep the admin mobile drawer without the employee dock', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('attendance'));

    $response->assertOk()
        ->assertSee('dialect-employee', false)
        ->assertSee('data-test="admin-mobile-header"', false)
        ->assertSee('fixed inset-x-0 top-0 z-30 h-16', false)
        ->assertSee('aria-label="Toggle sidebar"', false)
        ->assertDontSee('data-test="employee-mobile-dock"', false)
        ->assertDontSee('pb-28 lg:pb-0', false)
        ->assertSee('<section class="w-full min-w-0" wire:poll.30s>', false);

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $main = $xpath->query('//body/*[@data-flux-main]')->item(0);

    expect($main?->getAttribute('class') ?? '')
        ->toContain('w-full')
        ->toContain('min-w-0')
        ->toContain('flex-1');
});
