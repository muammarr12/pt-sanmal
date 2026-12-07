<?php

use App\Enums\UserRole;
use App\Models\DailyStatusCorrection;
use App\Models\ExportRequest;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Notifications\ExportReadyNotification;
use Carbon\CarbonImmutable;

test('superadmin user menu shows Super Admin role label, Keluar action, and mobile profile photo', function () {
    $superadmin = User::factory()->create([
        'name' => 'Kepala Lab',
        'email' => 'kepala@sanmal.test',
        'profile_photo_path' => 'profile-photos/kepala.jpg',
    ]);
    $superadmin->forceFill([
        'role' => UserRole::Superadmin,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    $response = $this->actingAs($superadmin->fresh())
        ->get(route('dashboard'))
        ->assertOk();

    $response->assertSee('Super Admin')
        ->assertSee('Keluar')
        ->assertDontSee('Log out')
        ->assertDontSee('Pegawai SanMal')
        ->assertSee($superadmin->fresh()->profilePhotoUrl(), false);
});

test('attendance corrected notification formats date in Indonesian while keeping ISO date field', function () {
    $correction = new DailyStatusCorrection([
        'attendance_date' => CarbonImmutable::parse('2026-12-06'),
        'reason' => 'Penyesuaian jadwal dinas luar.',
    ]);

    $payload = (new AttendanceCorrectedNotification($correction))->toDatabase(new User);

    expect($payload['attendance_date'])->toBe('2026-12-06')
        ->and($payload['message'])->toContain('6 Desember 2026')
        ->and($payload['message'])->not->toContain('2026-12-06');
});

test('carbon relative time defaults to Indonesian locale', function () {
    $text = CarbonImmutable::now()->subHours(2)->diffForHumans();

    expect($text)->toContain('jam yang lalu');
});

test('export ready notification uses consistent Export terminology', function () {
    $export = new ExportRequest([
        'uuid' => '00000000-0000-0000-0000-000000000001',
        'title' => 'Laporan Kehadiran',
        'file_size' => 2048,
    ]);

    $successPayload = (new ExportReadyNotification($export, true))->toDatabase(new User);
    $failedPayload = (new ExportReadyNotification($export, false))->toDatabase(new User);

    expect($successPayload['title'])->toBe('File export siap diunduh')
        ->and($successPayload['message'])->toContain('Riwayat Export')
        ->and($failedPayload['title'])->toBe('Export gagal diproses');
});
