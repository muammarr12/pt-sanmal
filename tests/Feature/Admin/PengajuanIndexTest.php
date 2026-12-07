<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;

it('shows all three tabs on admin pengajuan page', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertStatus(200);
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
    $response->assertSee('Lembur');
    $response->assertDontSee('Koreksi Absensi');
    $response->assertSee('Permintaan Reset Kata Sandi');
    $response->assertSee('flex-nowrap', false);
    $response->assertSee('overflow-x-auto', false);
    $response->assertDontSee('flex-wrap items-center gap-3 border-b', false);
});

it('renders mobile cards with name and status badge in the top row and full-width details below', function () {
    $admin = User::factory()->create(['name' => 'Admin Penguji']);
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id, 'employee_number' => 'EMP-CARD']);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-29',
        'end_date' => '2026-11-30',
        'reason' => 'Keperluan keluarga.',
        'status' => 'pending',
    ]);

    $html = $this->actingAs($admin)
        ->get(route('admin.pengajuan'))
        ->assertOk()
        ->getContent();

    preg_match('/<article\b[^>]*>.*?<\/article>/s', $html, $articleMatch);
    $article = $articleMatch[0] ?? '';

    expect($article)
        ->not->toBeEmpty()
        ->toContain('Admin Penguji')
        ->toContain('EMP-CARD')
        ->toContain('Menunggu')
        ->toContain('Cuti Tahunan')
        ->toContain('bg-sanmal-surface-secondary/60')
        ->toContain('sanmal-button-ghost')
        ->not->toContain('sanmal-button-secondary');

    expect(strpos($article, 'Menunggu'))
        ->toBeLessThan(strpos($article, 'Cuti Tahunan'));
});
