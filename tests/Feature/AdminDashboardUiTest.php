<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('admin dashboard renders operational overview and triage queue', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $employeeUser = User::factory()->create(['name' => 'Rina Kalibrasi']);
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create([
        'user_id' => $employeeUser->id,
        'employee_number' => 'SM-021',
        'position' => 'technician',
    ]);

    $this->actingAs($admin);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="admin-operational-hero"', false);
    $response->assertSee('sanmal-telemetry-band', false);
    $response->assertSee('sanmal-button-primary', false);
    $response->assertSee(__('Antrean tindakan'));
    $response->assertSee(__('Kehadiran hari ini'));
    $response->assertSee(__('Permohonan menunggu'));
    $response->assertSee(__('Koreksi absensi menunggu'));
    $response->assertSee(__('Reset password menunggu'));
    $response->assertSee(__('Izin / Cuti / Sakit'));
    $response->assertSee(__('Perlu perhatian hari ini'));
    $response->assertSee('Rina Kalibrasi');
    $response->assertSee('SM-021');
    $response->assertSee('Teknisi');
    $response->assertDontSee('technician');
});
