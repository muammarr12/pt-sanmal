<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

it('does not register a standalone location detail route', function () {
    expect(Route::has('admin.lokasi.show'))->toBeFalse();
});

it('keeps the client-owned location management routes available', function () {
    expect(Route::has('admin.lokasi.index'))->toBeTrue()
        ->and(Route::has('admin.lokasi.create'))->toBeTrue()
        ->and(Route::has('admin.lokasi.store'))->toBeTrue()
        ->and(Route::has('admin.lokasi.edit'))->toBeTrue()
        ->and(Route::has('admin.lokasi.update'))->toBeTrue();
});

it('registers localized resource route names and paths', function (): void {
    expect(Route::has('admin.klien.index'))->toBeTrue()
        ->and(Route::has('admin.proyek.index'))->toBeTrue()
        ->and(Route::has('admin.pegawai.index'))->toBeTrue()
        ->and(Route::has('admin.koreksi-absensi.index'))->toBeTrue()
        ->and(Route::has('admin.permohonan.index'))->toBeTrue()
        ->and(Route::has('admin.lembur.index'))->toBeTrue()
        ->and(Route::has('admin.permintaan-reset-password.index'))->toBeTrue()
        ->and(Route::has('admin.audit-log.index'))->toBeTrue()
        ->and(Route::has('admin.rekap-harian'))->toBeTrue()
        ->and(Route::has('riwayat-absensi.index'))->toBeTrue()
        ->and(Route::has('koreksi-absensi.create'))->toBeTrue()
        ->and(Route::has('permohonan.index'))->toBeTrue()
        ->and(Route::has('lembur.index'))->toBeTrue()
        ->and(Route::has('notifikasi.index'))->toBeTrue();

    expect(route('admin.klien.index', absolute: false))->toBe('/admin/klien')
        ->and(route('admin.lokasi.index', absolute: false))->toBe('/admin/lokasi')
        ->and(route('admin.proyek.index', absolute: false))->toBe('/admin/proyek');
});

it('returns 404 for legacy admin resource URLs for guests', function (string $legacyUrl): void {
    $this->get($legacyUrl)
        ->assertNotFound();
})->with([
    '/admin/clients?sort=name',
    '/admin/clients/12/edit?tab=account',
    '/admin/locations/create?client_id=4',
    '/admin/projects/9?tab=details',
]);

it('returns 404 for legacy admin resource URLs for authenticated users', function (string $legacyUrl): void {
    $this->actingAs(User::factory()->create())
        ->get($legacyUrl)
        ->assertNotFound();
})->with([
    '/admin/clients?sort=name',
    '/admin/clients/12/edit?tab=account',
    '/admin/locations/create?client_id=4',
    '/admin/projects/9?tab=details',
]);
