<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee leave and history views use shared flatpickr datepicker instead of raw date inputs', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user);

    // Form permohonan cuti/izin
    $responseCreate = $this->get(route('leave-requests.create'));
    $responseCreate->assertOk();
    $responseCreate->assertDontSee('type="date"');
    $responseCreate->assertSee('data-date-picker-root', false);

    // Riwayat absensi
    $responseHistory = $this->get(route('attendance-history.index'));
    $responseHistory->assertOk();
    $responseHistory->assertDontSee('type="date"');
    $responseHistory->assertSee('data-date-picker-root', false);

    // Daftar permohonan cuti/izin
    $responseIndex = $this->get(route('leave-requests.index'));
    $responseIndex->assertOk();
    $responseIndex->assertDontSee('type="date"');
    $responseIndex->assertSee('data-date-picker-root', false);
});

test('admin project form uses shared flatpickr datepicker instead of raw date inputs', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin);

    $response = $this->get(route('admin.projects.create'));
    $response->assertOk();
    $response->assertDontSee('type="date"');
    $response->assertSee('data-date-picker-root', false);
});
