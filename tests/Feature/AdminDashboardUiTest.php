<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;

test('admin dashboard renders operational overview and triage queue', function () {
    $this->travelTo(Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar'));

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $employeeUser = User::factory()->create(['name' => 'Rina Kalibrasi']);
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::create([
        'user_id' => $employeeUser->id,
        'employee_number' => 'SM-021',
        'position' => 'calibration_technician',
        'joined_at' => '2026-11-01',
    ]);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-09 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => 'manual',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-09',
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
    $response->assertDontSee(__('Koreksi absensi menunggu'));
    $response->assertSee(__('Reset kata sandi menunggu'));
    $response->assertSee(__('Izin / Cuti / Sakit'));
    $response->assertSee(__('Perlu ditinjau (bulan ini)'));
    $response->assertDontSee(__('Perlu perhatian hari ini'));
    $response->assertSee('Rina Kalibrasi');
    $response->assertSee('SM-021');
    $response->assertSee('Teknisi');
    $response->assertDontSee('calibration_technician');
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

test('admin action queue lists three request types without the duplicate needs-review row', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

    $response->assertDontSee(__('Catatan perlu ditinjau'));

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//nav[@aria-label="Antrean tindakan"]/a')->length)->toBe(3);

    $response
        ->assertSee(route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'pending']))
        ->assertSee(route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']))
        ->assertDontSee('koreksi-absensi')
        ->assertSee(route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending']));
});

test('admin dashboard uses balanced equal-width stretched grids and places needs-review badges inline with the employee name row', function () {
    $this->travelTo(Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar'));

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $employeeUser = User::factory()->create(['name' => 'Agus Setiawan']);
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::create([
        'user_id' => $employeeUser->id,
        'employee_number' => 'EMP-008',
        'position' => 'calibration_technician',
        'joined_at' => '2026-11-01',
    ]);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-09 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => 'manual',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-09',
    ]);

    $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();

    // Both admin dashboard rows share the same aligned 1.25fr : 1fr stretched track layout
    expect(substr_count($html, 'xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] xl:items-stretch'))->toBe(2)
        ->and($html)->not->toContain('1.45fr')
        ->and($html)->not->toContain('1.15fr');

    // Needs-review item renders employee name and date badge in the same header flex row
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    $needsReviewLink = $xpath->query('//section[@aria-labelledby="needs-review-heading"]//a[contains(., "Agus Setiawan")]')->item(0);
    expect($needsReviewLink)->toBeInstanceOf(DOMElement::class);

    $firstRow = $xpath->query('./div[1]', $needsReviewLink)->item(0);
    expect($firstRow)->toBeInstanceOf(DOMElement::class)
        ->and($firstRow->textContent)->toContain('Agus Setiawan')
        ->and($firstRow->textContent)->toContain('09 Nov 2026');
});
