<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;

test('employee dashboard displays live attendance hero card with punch shortcut and monthly metrics', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-attendance-hero"', false);
    $response->assertSee(__('Absensi hari ini'));
    $response->assertSee(__('Ringkasan bulan ini'));
});

test('employee dashboard uses concise copy and a compact responsive attendance summary', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    $employee = Employee::create(['user_id' => $user->id]);
    $recordedAt = now('Asia/Makassar')->subHour();
    $todayWita = now('Asia/Makassar')->toDateString();

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => $recordedAt->copy()->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $todayWita,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Absensi hari ini')
        ->assertSee('Jam kerja')
        ->assertSee('Durasi')
        ->assertDontSee('Durasi kerja')
        ->assertSee('Lembur')
        ->assertSee('Aktivitas terbaru')
        ->assertSee('Onsite (Proyek)')
        ->assertSee('whitespace-nowrap px-1.5 py-0.5 text-[10px] leading-3', false)
        ->assertSee('Riwayat')
        ->assertSee('Pengajuan')
        ->assertSee('Profil')
        ->assertSee('grid grid-cols-3 gap-2 sm:gap-3', false)
        ->assertSee('aria-label="Buka riwayat absensi"', false)
        ->assertSee('aria-label="Buka profil pegawai"', false)
        ->assertSee('aria-label="Lihat semua pengajuan"', false)
        ->assertDontSee('Status absensi hari ini')
        ->assertDontSee('Riwayat absensi')
        ->assertDontSee('Profil pegawai')
        ->assertDontSee('Aktivitas absensi terbaru')
        ->assertDontSee('Pengajuan yang masih menunggu keputusan')
        ->assertDontSee('Lima aktivitas terakhir')
        ->assertDontSee('clock-in')
        ->assertDontSee('clock-out');
});
