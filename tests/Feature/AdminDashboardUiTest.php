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
    $response->assertSee(__('Reset kata sandi menunggu'));
    $response->assertSee(__('Izin / Cuti / Sakit'));
    $response->assertSee(__('Perlu perhatian hari ini'));
    $response->assertSee('Rina Kalibrasi');
    $response->assertSee('SM-021');
    $response->assertSee('Teknisi');
    $response->assertDontSee('technician');
});

test('admin action queue heading is rendered inside its card container', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $card = $xpath->query('//section[@aria-labelledby="admin-queue-heading"]/div')->item(0);

    expect($card)->toBeInstanceOf(DOMElement::class)
        ->and($xpath->query('.//*[@id="admin-queue-heading"]', $card)->length)->toBe(1)
        ->and($card->getAttribute('class'))->toContain('rounded-xl')->toContain('border');
});

test('admin action queue lists four request types without the duplicate needs-review row', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

    $response->assertDontSee(__('Catatan perlu ditinjau'));

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//nav[@aria-label="Antrean tindakan"]/a')->length)->toBe(4);

    $response
        ->assertSee(route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'pending']))
        ->assertSee(route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']))
        ->assertSee(route('admin.pengajuan', ['tab' => 'koreksi-absensi', 'status' => 'pending']))
        ->assertSee(route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending']));
});
