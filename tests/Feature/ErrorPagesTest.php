<?php

use App\Enums\UserRole;
use App\Models\User;

test('missing route renders redesigned Indonesian 404 page for authenticated users and guest 404 routes', function () {
    $this->get('/admin/clients/tidak-ada')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee('Kembali ke dashboard')
        ->assertSee('Halaman sebelumnya')
        ->assertSee('SanMal Calibration Laboratory')
        ->assertDontSee('Absensi hari ini');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/halaman-yang-tidak-pernah-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee('SanMal Calibration Laboratory');
});

test('forbidden route renders redesigned Indonesian 403 page', function () {
    $employee = User::factory()->create();
    $employee->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    $this->actingAs($employee->fresh())
        ->get(route('admin.audit-log.index'))
        ->assertForbidden()
        ->assertSee('403')
        ->assertSee('Akses tidak tersedia')
        ->assertSee('Kembali ke dashboard')
        ->assertSee('Halaman sebelumnya');
});

test('all error page views render cleanly with Indonesian copy and expected actions', function (string $code, string $title, string $primaryAction) {
    $html = view('errors.'.$code)->render();

    expect($html)->toContain($code)
        ->and($html)->toContain($title)
        ->and($html)->toContain($primaryAction)
        ->and($html)->toContain('SanMal Calibration Laboratory');
})->with([
    '403' => ['403', 'Akses tidak tersedia', 'Kembali ke dashboard'],
    '404' => ['404', 'Halaman tidak ditemukan', 'Kembali ke dashboard'],
    '419' => ['419', 'Sesi formulir kedaluwarsa', 'Muat ulang halaman'],
    '429' => ['429', 'Terlalu banyak permintaan', 'Coba lagi'],
    '500' => ['500', 'Terjadi gangguan pada server', 'Muat ulang halaman'],
    '503' => ['503', 'Sedang dalam pemeliharaan', 'Muat ulang halaman'],
]);

test('error page respects dark appearance cookie', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withUnencryptedCookie('sanmal-appearance', 'dark')
        ->get('/halaman-tidak-ditemukan-dark')
        ->assertNotFound()
        ->assertSee('class="dark"', false);
});
