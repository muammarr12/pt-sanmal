<?php

use App\Enums\DailyAttendanceStatus;
use App\Enums\UserRole;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use Illuminate\Support\Str;

test('notifications page renders employee dialect', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('notifikasi.index'));

    $response->assertOk()
        ->assertSee('Notifikasi', false)
        ->assertSee('flex min-w-0 pb-1 flex-row items-start justify-between gap-3', false)
        ->assertSee('w-auto shrink-0 justify-end', false)
        ->assertSee('Pantau pemberitahuan aktivitas dan perubahan yang tercatat pada akun Anda.', false)
        ->assertSee('bg-sanmal-surface-page', false)
        ->assertSee('rounded-[var(--sanmal-dialect-radius-lg)]', false)
        ->assertSee('text-[var(--sanmal-text-primary)]', false)
        ->assertSee('text-[var(--sanmal-text-secondary)]', false)
        ->assertSee('leading-relaxed', false);
});

test('notifications page offers a confirmed inbox clear action only when notifications exist', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertDontSee('Hapus semua notifikasi');

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\TestNotification',
        'data' => [
            'title' => 'Notifikasi uji',
            'message' => 'Pesan notifikasi uji.',
        ],
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertSee('Hapus semua notifikasi')
        ->assertSee('!rounded-full', false)
        ->assertSee('!bg-sanmal-danger/10', false)
        ->assertSee('[&.sanmal-button-ghost:hover]:!bg-sanmal-danger/15', false)
        ->assertSee('Hapus semua notifikasi?', false)
        ->assertSee('Anda akan menghapus 1 notifikasi dari inbox akun ini secara permanen.', false)
        ->assertSee('Tindakan ini tidak dapat dibatalkan.', false)
        ->assertDontSee('aria-label="Pagination Navigation"', false);
});

test('notification pagination is hidden when the inbox fits on one page', function () {
    $user = User::factory()->create();
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\TestNotification',
        'data' => ['title' => 'Satu notifikasi'],
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertDontSee('aria-label="Pagination Navigation"', false);
});

test('clearing the inbox permanently deletes only the authenticated users notifications', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    foreach (range(1, 2) as $index) {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'data' => ['title' => "Notifikasi {$index}"],
            'read_at' => null,
        ]);
    }

    $otherUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\TestNotification',
        'data' => ['title' => 'Notifikasi milik pengguna lain'],
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->delete(route('notifikasi.destroy-all'))
        ->assertRedirect(route('notifikasi.index'))
        ->assertSessionHas('status', 'Semua notifikasi telah dihapus dari inbox.');

    expect($user->notifications()->count())->toBe(0)
        ->and($otherUser->notifications()->count())->toBe(1);
});

test('notification pagination appears when the inbox spans multiple pages', function () {
    $user = User::factory()->create();

    foreach (range(1, 21) as $index) {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'data' => ['title' => "Notifikasi {$index}"],
            'read_at' => null,
        ]);
    }

    $this->actingAs($user)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertSee('aria-label="Navigasi halaman"', false);
});

test('attendance corrected notification redirects to attendance history on the corrected date', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $user->id]);

    $correction = DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-02',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Dikonfirmasi supervisor.',
        'created_by' => $user->id,
    ]);

    $user->notify(new AttendanceCorrectedNotification($correction));
    $notification = $user->notifications()->firstOrFail();

    $this->actingAs($user)
        ->patch(route('notifikasi.read', $notification))
        ->assertRedirect(route('riwayat-absensi.index', ['from' => '2026-12-02', 'to' => '2026-12-02']));
});

test('opening a notification without an explicit url redirects based on notification context and role', function () {
    $employeeUser = User::factory()->create();
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create(['user_id' => $employeeUser->id]);

    $leaveNotif = $employeeUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'leave.approved',
        'data' => ['title' => 'Pengajuan cuti disetujui'],
        'read_at' => null,
    ]);

    $this->actingAs($employeeUser)
        ->patch(route('notifikasi.read', $leaveNotif))
        ->assertRedirect(route('permohonan.index'));

    $findingNotif = $employeeUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'attendance.finding',
        'data' => ['title' => 'Absensi perlu klarifikasi', 'attendance_date' => '2026-10-14'],
        'read_at' => null,
    ]);

    $this->actingAs($employeeUser)
        ->patch(route('notifikasi.read', $findingNotif))
        ->assertRedirect(route('riwayat-absensi.index', ['from' => '2026-10-14', 'to' => '2026-10-14']));

    $adminUser = User::factory()->create();
    $adminUser->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $overtimeNotif = $adminUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'overtime.pending',
        'data' => ['title' => 'Pengajuan lembur baru'],
        'read_at' => null,
    ]);

    $this->actingAs($adminUser)
        ->patch(route('notifikasi.read', $overtimeNotif))
        ->assertRedirect(route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']));

    $passwordResetNotif = $adminUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'password_reset.pending',
        'data' => ['title' => 'Permintaan reset password menunggu'],
        'read_at' => null,
    ]);

    $this->actingAs($adminUser)
        ->patch(route('notifikasi.read', $passwordResetNotif))
        ->assertRedirect(route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending']));
});
