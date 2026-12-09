<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use App\Support\Reporting\ExportRangeOptions;
use Illuminate\Support\Carbon;

function rangeOptionsUser(UserRole $role, bool $withEmployee = false): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    if ($withEmployee) {
        Employee::query()->create(['user_id' => $user->id]);
    }

    return $user;
}

/** @return array<string, string> label => rentang "from|to" */
function rangeOptionsParsed(array $options): array
{
    return collect($options)->mapWithKeys(function (array $option): array {
        parse_str((string) parse_url($option['href'], PHP_URL_QUERY), $query);

        return [$option['label'] => ($query['from'] ?? '').'|'.($query['to'] ?? '')];
    })->all();
}

it('builds today, this week, and this month ranges in WITA with fixed filters', function () {
    $options = ExportRangeOptions::make(
        'admin.rekap-harian.export',
        ['employee_id' => 5, 'search' => '', 'work_type' => null],
        today: Carbon::parse('2026-11-06 23:30:00', 'Asia/Makassar'),
    );

    expect(rangeOptionsParsed($options))->toBe([
        'Hari ini' => '2026-11-06|2026-11-06',
        'Minggu ini' => '2026-11-02|2026-11-08',
        'Bulan ini' => '2026-11-01|2026-11-30',
    ]);

    parse_str((string) parse_url($options[0]['href'], PHP_URL_QUERY), $query);

    expect($query)->toHaveKey('employee_id', '5')
        ->not->toHaveKeys(['search', 'work_type']);
});

it('adds the page date filter as a custom option and hides it when it duplicates a preset', function () {
    $today = Carbon::parse('2026-11-06', 'Asia/Makassar');

    $custom = ExportRangeOptions::make('admin.rekap-harian.export', customFrom: '2026-10-30', customTo: '2026-11-02', today: $today);
    $duplicate = ExportRangeOptions::make('admin.rekap-harian.export', customFrom: '2026-11-01', customTo: '2026-11-30', today: $today);

    expect(rangeOptionsParsed($custom))->toHaveKey('Sesuai filter tanggal', '2026-10-30|2026-11-02')
        ->and($custom[3]['divider_before'])->toBeTrue()
        ->and($duplicate)->toHaveCount(3);
});

it('uses the fallback option only when there is no date range and a fallback is given', function () {
    $today = Carbon::parse('2026-11-06', 'Asia/Makassar');

    $with = ExportRangeOptions::make('admin.rekap-harian.export', customFallback: 'Tanpa filter tanggal.', today: $today);
    $without = ExportRangeOptions::make('admin.rekap-harian.export', today: $today);

    expect($with)->toHaveCount(4)
        ->and($with[3]['description'])->toBe('Tanpa filter tanggal.')
        ->and($with[3]['href'])->not->toContain('from=')
        ->and($without)->toHaveCount(3);
});

it('exports the daily recap for an explicit date range and keeps the month parameter working', function () {
    $employeeUser = User::factory()->create(['name' => 'Pegawai Rentang Rekap']);
    $employee = Employee::query()->create(['user_id' => $employeeUser->id, 'joined_at' => '2026-10-01']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);
    $admin = rangeOptionsUser(UserRole::Admin);

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'from' => '2026-11-02', 'to' => '2026-11-03',
    ]));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', ['month' => '2026-11']));
    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('content-type'))->toContain('application/vnd.openxmlformats');

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', ['from' => '2026-11-05', 'to' => '2026-11-02']))
        ->assertSessionHasErrors('to');
});

it('accepts an explicit attendance export range of 366 inclusive dates', function () {
    $employeeUser = User::factory()->create(['name' => 'Pegawai Batas Rentang']);
    $employee = Employee::query()->create([
        'user_id' => $employeeUser->id,
        'joined_at' => '2024-12-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2024-12-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);
    $admin = rangeOptionsUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => '2025-01-01',
            'to' => '2026-01-01',
        ]))
        ->assertOk();
});

it('rejects an attendance export range longer than 366 inclusive dates', function () {
    $admin = rangeOptionsUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => '2025-01-01',
            'to' => '2026-01-02',
        ]))
        ->assertStatus(422);
});

it('rejects an invalid date in an attendance export range', function () {
    $admin = rangeOptionsUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => '2025-02-30',
            'to' => '2025-03-01',
        ]))
        ->assertSessionHasErrors('from');
});

it('treats an attendance export from date without a to date as one day', function () {
    $admin = rangeOptionsUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', ['from' => '2025-01-01']))
        ->assertSessionHasNoErrors();
});

it('rejects an attendance export to date without a from date', function () {
    $admin = rangeOptionsUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', ['to' => '2025-01-01']))
        ->assertSessionHasErrors('from');
});

it('shows the same Hari ini, Minggu ini, and Bulan ini export options on every export page', function () {
    $admin = rangeOptionsUser(UserRole::Admin);
    $employee = rangeOptionsUser(UserRole::Employee, withEmployee: true);

    $this->actingAs($admin)->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('Tanggal terpilih sesuai filter')
        ->assertSee('Bulan terpilih, seluruh pegawai')
        ->assertSee('Konfirmasi export rekap kehadiran');

    foreach ([
        [$employee, route('riwayat-absensi.index')],
        [$employee, route('permohonan.index')],
        [$admin, route('admin.audit-log.index')],
    ] as [$user, $url]) {
        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Hari ini')
            ->assertSee('Minggu ini')
            ->assertSee('Bulan ini');
    }
});

it('keeps the leave request filters in every export option', function () {
    $employee = rangeOptionsUser(UserRole::Employee, withEmployee: true);

    $html = $this->actingAs($employee)
        ->get(route('permohonan.index', ['status' => 'pending', 'type' => 'izin', 'q' => 'keluarga']))
        ->assertOk()
        ->getContent();

    preg_match_all('/href="([^"]*permohonan\/ekspor[^"]*)"/', $html, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $href) {
        $decoded = html_entity_decode($href);

        expect($decoded)->toContain('status=pending')->toContain('type=izin')->toContain('q=keluarga');
    }
});
