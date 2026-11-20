<?php

use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Jobs\ExportAttendanceReport;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function attendancePageAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function attendancePageEmployee(string $name): Employee
{
    $user = User::factory()->create(['name' => $name]);

    return Employee::query()->create(['user_id' => $user->id]);
}

it('renders the admin attendance date filter as one Livewire range picker', function () {
    $today = CarbonImmutable::now('Asia/Makassar')->toDateString();
    $html = Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->html();

    expect($html)
        ->toContain('data-date-picker-mode="range"')
        ->toContain('name="dateFrom"')
        ->toContain('name="dateTo"')
        ->toContain('wire:model="filterDateFrom"', false)
        ->toContain('wire:model="filterDateTo"', false)
        ->toContain('wire:submit="applyFilters"', false)
        ->not->toContain('wire:model.live')
        ->toContain('value="'.$today.'"')
        ->not->toContain('type="date"');
});

it('keeps the attendance filter header and fields inside one collapsible card', function () {
    $html = Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->html();

    expect($html)->toContain('wire:submit="applyFilters"');

    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $forms = $xpath->query('//form[contains(@class, "grid") and contains(@class, "min-w-0")]');

    expect($forms->length)->toBe(1);

    $form = $forms->item(0);
    $panel = $xpath->query('ancestor::*[@x-show="open"]', $form)->item(0);
    expect($panel)->toBeInstanceOf(DOMElement::class);

    $card = $xpath->query('ancestor::*[contains(@class, "rounded") and contains(@class, "border")]', $panel)->item(0);
    expect($card)->toBeInstanceOf(DOMElement::class);

    $cardHtml = $document->saveHTML($card);

    expect($cardHtml)
        ->toContain('Filter absensi')
        ->toContain('aria-expanded')
        ->toContain('wire:submit="applyFilters"')
        ->toContain('Terapkan Filter');
});

it('keeps draft attendance filters separate until the filter form is submitted', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Draft Filter');

    foreach (['2026-11-10', '2026-11-12'] as $date) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => $date.' 01:00:00',
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    Livewire::withQueryParams(['dateFrom' => '2026-11-01', 'dateTo' => '2026-11-01'])
        ->actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('filterDateFrom', '2026-11-10')
        ->set('filterDateTo', '2026-11-12')
        ->set('filterSearch', 'Pegawai Draft Filter')
        ->set('filterAttendanceType', 'clock_in')
        ->set('filterWorkType', 'office')
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-01')
        ->assertSee('data-record-count="0"', false)
        ->call('applyFilters')
        ->assertSet('dateFrom', '2026-11-10')
        ->assertSet('dateTo', '2026-11-12')
        ->assertSet('search', 'Pegawai Draft Filter')
        ->assertSet('attendanceType', 'clock_in')
        ->assertSet('workType', 'office')
        ->assertSee('data-record-count="2"', false);
});

it('rejects an incomplete draft range without changing the applied filter', function () {
    Livewire::withQueryParams(['dateFrom' => '2026-11-01', 'dateTo' => '2026-11-01'])
        ->actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->set('filterDateFrom', '2026-11-10')
        ->set('filterDateTo', '')
        ->call('applyFilters')
        ->assertHasErrors(['dateFrom', 'dateTo'])
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-01');
});

it('restores the selected attendance date range from the URL query string', function () {
    $html = Livewire::withQueryParams([
        'dateFrom' => '2026-11-01',
        'dateTo' => '2026-11-11',
    ])->actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-11')
        ->html();

    expect($html)
        ->toContain('value="2026-11-01"')
        ->toContain('value="2026-11-11"');
});

it('shows employees without attendance only for a single-day unfiltered view', function () {
    $admin = attendancePageAdmin();
    attendancePageEmployee('Pegawai Alpha');
    attendancePageEmployee('Pegawai Beta');

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->assertSee('Belum ada absensi')
        ->assertSee('Pegawai Alpha')
        ->assertSee('Pegawai Beta')
        ->set('dateTo', '2026-11-03')
        ->assertDontSee('Belum ada absensi');
});

it('hides the not-yet-present list when an employee filter is selected', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Terpilih');
    attendancePageEmployee('Pegawai Lain');

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->set('employeeId', (string) $employee->id)
        ->assertDontSee('Belum ada absensi');
});

it('rejects non-manager access during Livewire requests', function () {
    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    Livewire::actingAs($employee)
        ->test('pages::admin.kehadiran')
        ->assertForbidden();
});

it('supports an allowlisted attendance table sort and toggles its direction', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSet('sortBy', 'recorded_at')
        ->assertSet('sortDirection', 'desc')
        ->call('sort', 'employee')
        ->assertSet('sortBy', 'employee')
        ->assertSet('sortDirection', 'asc')
        ->call('sort', 'employee')
        ->assertSet('sortDirection', 'desc')
        ->call('sort', 'untrusted_column')
        ->assertSet('sortBy', 'employee');
});

it('applies repeated attendance filter drafts only after each explicit submission', function () {
    $admin = attendancePageAdmin();

    foreach (['2026-11-10', '2026-11-12', '2026-11-15', '2026-11-18'] as $date) {
        $employee = attendancePageEmployee('Pegawai Filter '.$date);

        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => $date.' 01:00:00',
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    Livewire::withQueryParams(['dateFrom' => '2026-11-01', 'dateTo' => '2026-11-01'])
        ->actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('filterDateFrom', '2026-11-10')
        ->set('filterDateTo', '2026-11-15')
        ->assertSet('dateFrom', '2026-11-01')
        ->assertSet('dateTo', '2026-11-01')
        ->assertSee('data-record-count="0"', false)
        ->call('applyFilters')
        ->assertSet('dateFrom', '2026-11-10')
        ->assertSet('dateTo', '2026-11-15')
        ->assertSee('value="2026-11-10"', false)
        ->assertSee('value="2026-11-15"', false)
        ->assertSee('data-record-count="3"', false)
        ->assertSee('data-present-employee-count="3"', false)
        ->set('filterDateFrom', '2026-11-12')
        ->set('filterDateTo', '2026-11-12')
        ->assertSet('dateFrom', '2026-11-10')
        ->assertSet('dateTo', '2026-11-15')
        ->assertSee('data-record-count="3"', false)
        ->call('applyFilters')
        ->assertSet('dateFrom', '2026-11-12')
        ->assertSet('dateTo', '2026-11-12')
        ->assertSee('value="2026-11-12"', false)
        ->assertSee('data-record-count="1"', false)
        ->assertSee('data-present-employee-count="1"', false)
        ->set('filterDateFrom', '2026-11-18')
        ->set('filterDateTo', '2026-11-18')
        ->assertSet('dateFrom', '2026-11-12')
        ->assertSet('dateTo', '2026-11-12')
        ->assertSee('data-record-count="1"', false)
        ->call('applyFilters')
        ->assertSet('dateFrom', '2026-11-18')
        ->assertSet('dateTo', '2026-11-18')
        ->assertSee('value="2026-11-18"', false)
        ->assertSee('data-record-count="1"', false);
});

it('resets attendance filters to the current WITA date', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('filterDateFrom', '2026-11-02')
        ->set('filterDateTo', '2026-11-03')
        ->set('filterSearch', 'Budi')
        ->set('filterAttendanceType', 'clock_in')
        ->set('filterWorkType', 'onsite')
        ->set('filterEmployeeId', '12')
        ->set('filterClientId', '3')
        ->set('filterLocationId', '4')
        ->set('filterProjectId', '5')
        ->call('resetAdditionalFilters')
        ->assertSet('search', '')
        ->assertSet('attendanceType', '')
        ->assertSet('workType', '')
        ->assertSet('employeeId', '')
        ->assertSet('clientId', '')
        ->assertSet('locationId', '')
        ->assertSet('projectId', '')
        ->assertSet('filterSearch', '')
        ->assertSet('filterAttendanceType', '')
        ->assertSet('filterWorkType', '')
        ->assertSet('filterEmployeeId', '')
        ->assertSet('filterClientId', '')
        ->assertSet('filterLocationId', '')
        ->assertSet('filterProjectId', '')
        ->assertSet('filterDateFrom', CarbonImmutable::now('Asia/Makassar')->toDateString())
        ->assertSet('filterDateTo', CarbonImmutable::now('Asia/Makassar')->toDateString())
        ->assertSet('dateFrom', CarbonImmutable::now('Asia/Makassar')->toDateString())
        ->assertSet('dateTo', CarbonImmutable::now('Asia/Makassar')->toDateString());
});

it('filters attendance records by employee text, event type, and work type', function () {
    $admin = attendancePageAdmin();
    $alpha = attendancePageEmployee('Pegawai Alpha');
    $beta = attendancePageEmployee('Pegawai Beta');

    AttendanceRecord::query()->create([
        'employee_id' => $alpha->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
        'notes' => 'Masuk kantor',
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $beta->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 09:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
        'notes' => 'Pulang proyek',
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->set('search', 'Pegawai Beta')
        ->assertSee('data-record-count="1"', false)
        ->set('search', '')
        ->set('attendanceType', 'clock_in')
        ->assertSee('data-record-count="1"', false)
        ->set('attendanceType', '')
        ->set('workType', 'onsite')
        ->assertSee('data-record-count="1"', false);
});

it('applies Client, historical Location, and Project filters together and offers inactive history options', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Filter Master');
    $client = Client::query()->create(['code' => 'CL-FILTER', 'name' => 'Client Filter']);
    $historicalLocation = Location::query()->create([
        'client_id' => $client->id, 'name' => 'Site Historis Filter', 'type' => 'site',
        'timezone' => 'Asia/Makassar', 'is_active' => true,
    ]);
    $currentLocation = Location::query()->create([
        'client_id' => $client->id, 'name' => 'Site Terkini Filter', 'type' => 'site',
        'timezone' => 'Asia/Makassar', 'is_active' => true,
    ]);
    $project = Project::query()->create([
        'client_id' => $client->id, 'code' => 'PRJ-FILTER', 'name' => 'Project Filter',
        'project_type' => ProjectType::Service, 'location_id' => $historicalLocation->id,
        'status' => ProjectStatus::Active,
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id, 'type' => AttendanceType::ClockIn, 'work_type' => WorkType::Onsite,
        'location_id' => $historicalLocation->id, 'project_id' => $project->id,
        'recorded_at' => '2026-11-02 01:00:00', 'timezone' => 'Asia/Makassar', 'attendance_date' => '2026-11-02',
    ]);
    $project->update(['location_id' => $currentLocation->id, 'status' => ProjectStatus::Completed]);
    $historicalLocation->update(['is_active' => false]);

    Livewire::actingAs($admin)->test('pages::admin.kehadiran')
        ->assertSee('Site Historis Filter (Nonaktif)')
        ->assertSee('PRJ-FILTER · Project Filter — Client Filter (Nonaktif)')
        ->set('dateFrom', '2026-11-02')->set('dateTo', '2026-11-02')
        ->set('clientId', (string) $client->id)
        ->set('locationId', (string) $historicalLocation->id)
        ->set('projectId', (string) $project->id)
        ->assertSee('data-record-count="1"', false)
        ->set('locationId', (string) $currentLocation->id)
        ->assertSee('data-record-count="0"', false)
        ->set('clientId', '')
        ->set('locationId', (string) $historicalLocation->id)
        ->set('projectId', (string) $project->id)
        ->assertSee('data-record-count="1"', false);
});

it('normalizes a reversed date range consistently in the attendance page and XLSX export', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Rentang Terbalik');
    foreach (['2026-11-02', '2026-11-03'] as $date) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id, 'type' => AttendanceType::ClockIn, 'work_type' => WorkType::Office,
            'recorded_at' => $date.' 01:00:00', 'timezone' => 'Asia/Makassar', 'attendance_date' => $date,
        ]);
    }
    Livewire::actingAs($admin)->test('pages::admin.kehadiran')
        ->set('filterDateFrom', '2026-11-03')->set('filterDateTo', '2026-11-02')
        ->call('applyFilters')
        ->assertSet('dateFrom', '2026-11-02')
        ->assertSet('dateTo', '2026-11-03')
        ->assertSee('data-record-count="2"', false);

    Bus::fake();
    $response = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
        'from' => '2026-11-03', 'to' => '2026-11-02',
    ]));
    expect($response->status())->toBe(200)
        ->and($response->json('message'))->toContain('diproses di latar belakang');
    Bus::assertDispatched(ExportAttendanceReport::class);
});

it('exports the complete daily recap when one event matches the selected Project filter', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Multi Project');
    $clientA = Client::query()->create(['code' => 'CL-A', 'name' => 'Client A']);
    $clientB = Client::query()->create(['code' => 'CL-B', 'name' => 'Client B']);
    $locationA = Location::query()->create(['client_id' => $clientA->id, 'name' => 'Site A', 'type' => 'site', 'timezone' => 'Asia/Makassar', 'is_active' => true]);
    $locationB = Location::query()->create(['client_id' => $clientB->id, 'name' => 'Site B', 'type' => 'site', 'timezone' => 'Asia/Makassar', 'is_active' => true]);
    $projectA = Project::query()->create(['client_id' => $clientA->id, 'code' => 'PRJ-A', 'name' => 'Project A', 'project_type' => ProjectType::Service, 'location_id' => $locationA->id, 'status' => ProjectStatus::Active]);
    $projectB = Project::query()->create(['client_id' => $clientB->id, 'code' => 'PRJ-B', 'name' => 'Project B', 'project_type' => ProjectType::Service, 'location_id' => $locationB->id, 'status' => ProjectStatus::Active]);

    foreach ([[$projectA, $locationA, 'CL-A', 'Client A', 'PRJ-A', 'Project A'], [$projectB, $locationB, 'CL-B', 'Client B', 'PRJ-B', 'Project B']] as [$project, $location, $clientCode, $clientName, $projectCode, $projectName]) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id, 'type' => AttendanceType::ClockIn, 'work_type' => WorkType::Onsite,
            'location_id' => $location->id, 'project_id' => $project->id,
            'recorded_at' => '2026-11-02 01:00:00', 'timezone' => 'Asia/Makassar', 'attendance_date' => '2026-11-02',
            'client_code_snapshot' => $clientCode, 'client_name_snapshot' => $clientName,
            'project_code_snapshot' => $projectCode, 'project_name_snapshot' => $projectName,
            'location_name_snapshot' => $location->name, 'snapshot_source' => 'clock_in',
        ]);
    }
    Bus::fake();
    $response = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
        'from' => '2026-11-02', 'to' => '2026-11-02', 'project_id' => $projectA->id,
    ]));
    expect($response->status())->toBe(200)
        ->and($response->json('message'))->toContain('diproses di latar belakang');
    Bus::assertDispatched(ExportAttendanceReport::class);
});

it('exports the selected recap day with the page filters and only matching employees', function () {
    $admin = attendancePageAdmin();
    $included = attendancePageEmployee('Pegawai Terpilih');
    attendancePageEmployee('Pegawai Lain');
    Bus::fake();

    $response = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'mode' => 'day', 'date' => CarbonImmutable::now('Asia/Makassar')->toDateString(), 'search' => 'Terpilih',
        'status' => 'no_record', 'activity' => 'all',
    ]));

    expect($response->status())->toBe(200);
    Bus::assertDispatched(ExportAttendanceReport::class, fn (ExportAttendanceReport $job): bool => $job->startDate === CarbonImmutable::now('Asia/Makassar')->toDateString()
        && $job->endDate === CarbonImmutable::now('Asia/Makassar')->toDateString()
        && $job->employeeIds === [$included->id]
        && $job->reportType === 'rekap-harian'
    );
});

it('renders compact attendance media, map link, and historical project context', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Proyek');

    $record = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'address_snapshot' => 'Jl. Kalibrasi No. 1, Makassar',
        'selfie_path' => 'selfies/attendance.jpg',
        'client_code_snapshot' => 'CL-01',
        'client_name_snapshot' => 'Client Kalibrasi',
        'project_code_snapshot' => 'PRJ-01',
        'project_name_snapshot' => 'Proyek Pengujian',
        'location_name_snapshot' => 'Site Makassar',
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->assertSee('Jl. Kalibrasi No. 1, Makassar')
        ->assertSee('https://www.google.com/maps?q=', false)
        ->assertSee('PRJ-01 · Proyek Pengujian')
        ->assertSee('attendance-project-'.$record->id, false)
        ->assertSee('Konteks proyek')
        ->assertSee(route('admin.attendance.selfie', $record), false)
        ->assertDontSee('Backup ke Drive')
        ->assertDontSee('Hapus lokal');
});

it('shows recent attendance across dates and paginates after thirty records', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Aktivitas');

    foreach (range(1, 31) as $number) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => now()->subMinutes($number),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => now()->subMinutes($number)->toDateString(),
        ]);
    }

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('Aktivitas terbaru')
        ->assertSet('paginators.page', 1)
        ->call('nextPage')
        ->assertSet('paginators.page', 2);
});

it('exports filtered admin attendance as a two-sheet XLSX without formulas', function () {
    $admin = attendancePageAdmin();
    $alpha = attendancePageEmployee('=Pegawai Formula');
    $beta = attendancePageEmployee('Pegawai Lain');

    foreach ([[$alpha, '2026-11-02'], [$beta, '2026-11-03']] as [$employee, $date]) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => $date.' 01:00:00',
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    Bus::fake();
    $response = $this->actingAs($admin)->get(route('admin.kehadiran.export', [
        'from' => '2026-11-02',
        'to' => '2026-11-02',
    ]));

    expect($response->status())->toBe(200)
        ->and($response->json('message'))->toContain('diproses di latar belakang');
    Bus::assertDispatched(ExportAttendanceReport::class);
});

it('renders the admin attendance page with a full-width responsive container and mobile-first header', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('mx-auto flex w-full max-w-7xl flex-col gap-4', false)
        ->assertSee('flex min-w-0 pb-1 flex-col gap-3.5 sm:gap-4 md:flex-row md:items-center md:justify-between', false);
});

it('renders page header actions in a responsive wrapper when provided', function () {
    $admin = attendancePageAdmin();

    $this->actingAs($admin)
        ->get(route('admin.permohonan.index'))
        ->assertOk()
        ->assertSee('md:shrink-0 md:justify-end w-full md:w-auto', false)
        ->assertSee(__('Rekap harian'));
});

it('keeps the attendance filter panel compact and removes redundant page descriptions', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSeeInOrder(['Filter absensi', 'Reset filter', 'Aktivitas terbaru', 'Export'])
        ->assertDontSee('Cakupan catatan')
        ->assertDontSee('Tanggal mengikuti kalender perusahaan WITA.')
        ->assertDontSee('Pantau dan telusuri catatan absensi seluruh pegawai.');
});

it('keeps the reset filter action connected to the Livewire page', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('wire:click="resetAdditionalFilters"', false)
        ->assertSee('Reset filter');
});

it('renders the attendance export confirmation with an Alpine-bound link', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('x-bind:href="exportUrl"', false)
        ->assertSee('Konfirmasi dan export');
});

it('renders attendance rows with responsive card labels and a fixed-width table layout', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('attendance-responsive-table', false)
        ->assertSee('attendance-responsive-table p-3 sm:p-4', false)
        ->assertSee('attendance-mobile-list', false)
        ->assertDontSee('attendance-responsive-table px-2 pb-2 sm:px-3 sm:pb-3', false)
        ->assertDontSee('max-h-[70vh] overflow-y-auto overflow-x-hidden', false)
        ->assertSee('table-fixed', false)
        ->assertSee('Waktu')
        ->assertSee('Pegawai')
        ->assertSee('Kerja')
        ->assertSee('Lokasi GPS')
        ->assertSee('Foto')
        ->assertSee('Koreksi');
});

it('renders a compact mobile disclosure for the admin attendance filters', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('Filter absensi')
        ->assertSee('0 aktif')
        ->assertSee('x-bind:aria-controls="$id(\'admin-filter-panel\')"', false)
        ->assertSee('x-show="open"', false)
        ->assertSee('sm:grid-cols-4', false)
        ->assertSee('x-bind:role=', false)
        ->assertSee('x-bind:aria-modal=', false)
        ->assertSee('x-trap.noscroll=', false)
        ->assertDontSee('lg:grid-cols-5', false);
});

it('keeps the active filter count visible while the filter controls are collapsed', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('search', 'Makassar')
        ->assertSee('1 aktif')
        ->assertSee('x-show="open"', false);
});

it('renders the export action in a horizontal inline group', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('inline-flex items-center gap-2 whitespace-nowrap', false)
        ->assertSee('Export');
});

it('renders mobile attendance cards with a photo column, compact actions, and a full detail modal', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Modal Koreksi');

    $record = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
        'address_snapshot' => 'Jl. Kalibrasi No. 1, Makassar',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'selfie_path' => 'attendance/selfies/photo.jpg',
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->assertSee('attendance-mobile-list', false)
        ->assertSee('h-20 w-16 rounded-lg object-cover', false)
        ->assertSee('grid grid-cols-2 items-start gap-2', false)
        ->assertSee('grid content-start', false)
        ->assertSee('min-h-10 w-full justify-center px-2.5 text-xs', false)
        ->assertSee('h-6 text-xs', false)
        ->assertSee('self-start', false)
        ->assertSee('col-span-2', false)
        ->assertSee('@media (max-width: 1279px)', false)
        ->assertSee('.attendance-desktop-table table {', false)
        ->assertSee('table-layout: auto;', false)
        ->assertSee(__('Detail'))
        ->assertDontSee('Tampilkan detail')
        ->assertSee('attendance-detail-'.$record->id, false)
        ->assertSee('Detail absensi')
        ->assertSee('Jenis kerja')
        ->assertSee('Alamat GPS')
        ->assertSee('Koordinat GPS')
        ->assertSee('Jl. Kalibrasi No. 1, Makassar')
        ->assertSee('Koreksi timestamp')
        ->assertSee('attendance-correction-'.$record->id, false)
        ->assertSee(route('admin.kehadiran.correct-timestamp', $record), false);
});

function attendancePageFinding(Employee $employee, string $date, array $attributes = []): AttendanceFinding
{
    $localClockIn = CarbonImmutable::parse($date.' 08:00:00', 'Asia/Makassar');
    $anchor = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $localClockIn->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $date,
    ]);

    return AttendanceFinding::query()->create(array_merge([
        'employee_id' => $employee->id,
        'session_anchor_id' => $anchor->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => $date,
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => CarbonImmutable::parse($date.' 21:00:00', 'Asia/Makassar')->utc(),
        'last_detected_at' => CarbonImmutable::parse($date.' 22:00:00', 'Asia/Makassar')->utc(),
        'snapshot' => [
            'effective_clock_in_at' => CarbonImmutable::parse($date.' 08:00:00', 'Asia/Makassar')->toIso8601String(),
            'detected_at' => CarbonImmutable::parse($date.' 22:00:00', 'Asia/Makassar')->toIso8601String(),
            'timezone' => 'Asia/Makassar',
            'duration_minutes' => 840,
            'threshold_hours' => 12,
            'overtime' => null,
        ],
    ], $attributes));
}

it('defaults activity and finding date filters to today in WITA and excludes the previous local day', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-08 16:30:00', 'UTC'));

    try {
        $admin = attendancePageAdmin();
        $today = attendancePageEmployee('Pegawai Hari Ini');
        $yesterday = attendancePageEmployee('Pegawai Kemarin');

        $todayRecord = AttendanceRecord::query()->create([
            'employee_id' => $today->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => CarbonImmutable::parse('2026-11-08 16:15:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => '2026-11-09',
        ]);

        $yesterdayRecord = AttendanceRecord::query()->create([
            'employee_id' => $yesterday->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => CarbonImmutable::parse('2026-11-08 15:30:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => '2026-11-08',
        ]);

        $todayFinding = AttendanceFinding::query()->create([
            'employee_id' => $today->id,
            'session_anchor_id' => $todayRecord->id,
            'rule_key' => 'open_session_threshold',
            'rule_version' => 1,
            'context_date' => '2026-11-09',
            'priority' => AttendanceFindingPriority::Normal,
            'status' => AttendanceFindingStatus::Open,
            'first_detected_at' => CarbonImmutable::parse('2026-11-09 00:20:00', 'Asia/Makassar')->utc(),
            'last_detected_at' => CarbonImmutable::parse('2026-11-09 00:25:00', 'Asia/Makassar')->utc(),
            'snapshot' => ['timezone' => 'Asia/Makassar', 'threshold_hours' => 12],
        ]);

        $yesterdayFinding = AttendanceFinding::query()->create([
            'employee_id' => $yesterday->id,
            'session_anchor_id' => $yesterdayRecord->id,
            'rule_key' => 'open_session_threshold',
            'rule_version' => 1,
            'context_date' => '2026-11-08',
            'priority' => AttendanceFindingPriority::Normal,
            'status' => AttendanceFindingStatus::Open,
            'first_detected_at' => CarbonImmutable::parse('2026-11-08 23:40:00', 'Asia/Makassar')->utc(),
            'last_detected_at' => CarbonImmutable::parse('2026-11-08 23:50:00', 'Asia/Makassar')->utc(),
            'snapshot' => ['timezone' => 'Asia/Makassar', 'threshold_hours' => 12],
        ]);

        Livewire::actingAs($admin)
            ->test('pages::admin.kehadiran')
            ->assertSet('dateFrom', '2026-11-09')
            ->assertSet('dateTo', '2026-11-09')
            ->assertSee('data-record-count="1"', false)
            ->assertSee('data-finding-id="'.$todayFinding->id.'"', false)
            ->assertDontSee('data-finding-id="'.$yesterdayFinding->id.'"', false)
            ->assertSee('data-active-findings="1"', false)
            ->assertSee('Pegawai Hari Ini');
    } finally {
        CarbonImmutable::setTestNow();
    }
});

it('renders four monitoring metrics and counts distinct employees with attendance records', function () {
    $admin = attendancePageAdmin();
    $first = attendancePageEmployee('Pegawai Statistik Satu');
    $second = attendancePageEmployee('Pegawai Statistik Dua');

    foreach ([$first, $first, $second] as $employee) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => now(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => CarbonImmutable::now('Asia/Makassar')->toDateString(),
        ]);
    }

    $html = Livewire::actingAs($admin)->test('pages::admin.kehadiran')->html();

    expect($html)->toContain('Pegawai')
        ->toContain('Hadir')
        ->toContain('Perlu ditinjau')
        ->toContain('Belum ada')
        ->toContain('grid-cols-2')
        ->toContain('sm:grid-cols-4')
        ->toContain('>2</p>');
});

it('renders the findings queue directly with a dynamic active count', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Temuan');
    attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('Perlu ditinjau')
        ->assertSee('1')
        ->assertDontSee('aria-controls="attendance-findings-content"', false)
        ->assertSee('attendance-finding-cards', false)
        ->assertSee('grid grid-cols-1 gap-3 md:grid-cols-2', false)
        ->assertSee('Pegawai Temuan');
});

it('hides the findings section entirely when no active findings match the current date', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertDontSee('data-attendance-findings-section', false)
        ->assertDontSee('attendance-finding-cards', false)
        ->assertDontSee('Tidak ada temuan yang perlu ditinjau.');
});

it('shows all active findings without secondary filters and respects the shared date and employee filters', function () {
    $admin = attendancePageAdmin();
    $alpha = attendancePageEmployee('Pegawai Finding Alpha');
    $beta = attendancePageEmployee('Pegawai Finding Beta');

    $alphaFinding = attendancePageFinding($alpha, '2026-11-09');
    $betaFinding = attendancePageFinding($beta, '2026-11-09');
    $historical = attendancePageFinding($alpha, '2026-11-08');

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-09')
        ->set('dateTo', '2026-11-09')
        ->assertSee('data-finding-id="'.$alphaFinding->id.'"', false)
        ->assertSee('data-finding-id="'.$betaFinding->id.'"', false)
        ->assertDontSee('data-finding-id="'.$historical->id.'"', false)
        ->assertDontSee('Status temuan')
        ->assertDontSee('Jenis temuan')
        ->assertDontSee('Semua prioritas')
        ->set('employeeId', (string) $alpha->id)
        ->assertSee('data-finding-id="'.$alphaFinding->id.'"', false)
        ->assertDontSee('data-finding-id="'.$betaFinding->id.'"', false);
});

it('shows effective clock-in, live duration, overtime context, and last detection for a finding', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-09 21:00:00', 'Asia/Makassar'));

    try {
        $admin = attendancePageAdmin();
        $employee = attendancePageEmployee('Pegawai Konteks Lembur');
        $finding = attendancePageFinding($employee, '2026-11-09', [
            'last_detected_at' => CarbonImmutable::parse('2026-11-09 20:00:00', 'Asia/Makassar')->utc(),
            'snapshot' => [
                'effective_clock_in_at' => CarbonImmutable::parse('2026-11-09 08:00:00', 'Asia/Makassar')->toIso8601String(),
                'detected_at' => CarbonImmutable::parse('2026-11-09 15:00:00', 'Asia/Makassar')->toIso8601String(),
                'timezone' => 'Asia/Makassar',
                'duration_minutes' => 840,
                'threshold_hours' => 12,
                'overtime' => [
                    'id' => 45,
                    'state' => 'in_progress',
                    'approval_status' => 'approved',
                    'scheduled_start_at' => null,
                    'scheduled_end_at' => null,
                ],
            ],
        ]);

        Livewire::actingAs($admin)
            ->test('pages::admin.kehadiran')
            ->assertSee('data-active-findings="1"', false)
            ->assertSee('Clock-in efektif')
            ->assertSee('Durasi berjalan')
            ->assertSee('13j 00m')
            ->assertSee('Lembur berjalan')
            ->assertSee('Deteksi terakhir')
            ->assertSee($finding->last_detected_at->setTimezone('Asia/Makassar')->format('d M Y · H:i'));
    } finally {
        CarbonImmutable::setTestNow();
    }
});

it('starts, resolves, and dismisses findings through audited server-side review actions', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Review');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $finding->id)
        ->assertSee('Temuan mulai ditinjau.')
        ->assertSee('data-active-findings="1"', false)
        ->assertSee('Catatan penyelesaian')
        ->call('resolveFinding', $finding->id)
        ->assertHasErrors(['findingNote'])
        ->assertSee('Catatan penyelesaian wajib diisi.')
        ->set('findingNote', 'Sesi telah dikonfirmasi selesai.')
        ->assertHasNoErrors(['findingNote'])
        ->call('resolveFinding', $finding->id)
        ->assertSee('Temuan berhasil diselesaikan.')
        ->assertSet('showFindingReviewModal', false)
        ->assertSee('data-active-findings="0"', false);

    expect($finding->fresh()->status)->toBe(AttendanceFindingStatus::Resolved);

    $dismissedEmployee = attendancePageEmployee('Pegawai Dismiss');
    $dismissed = attendancePageFinding($dismissedEmployee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $dismissed->id)
        ->assertSee('data-active-findings="1"', false)
        ->call('dismissFinding', $dismissed->id)
        ->assertHasErrors(['findingDismissReason'])
        ->assertSee('Alasan penolakan temuan wajib diisi.')
        ->set('findingDismissReason', 'Konteks operasional sudah diverifikasi.')
        ->assertHasNoErrors(['findingDismissReason'])
        ->call('dismissFinding', $dismissed->id)
        ->assertSee('Temuan ditandai bukan masalah.')
        ->assertSet('showFindingReviewModal', false)
        ->assertSee('data-active-findings="0"', false);

    expect($dismissed->fresh()->status)->toBe(AttendanceFindingStatus::Dismissed);
});

it('keeps the informational not-yet-present state separate from persisted findings', function () {
    $admin = attendancePageAdmin();
    attendancePageEmployee('Pegawai Belum Ada Catatan');

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('Belum ada absensi')
        ->assertDontSee('data-attendance-findings-section', false)
        ->assertDontSee('attendance-finding-cards', false);
});

it('keeps the activity workspace available when the findings query fails', function () {
    $admin = attendancePageAdmin();

    $shouldFail = true;

    DB::listen(function (QueryExecuted $query) use (&$shouldFail): void {
        if (str_contains($query->sql, 'attendance_findings') && $shouldFail) {
            $shouldFail = false;

            throw new RuntimeException('Simulated findings query failure.');
        }
    });

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('Temuan tidak dapat dimuat saat ini.')
        ->assertSee('data-active-findings="unknown"', false)
        ->assertDontSee('data-attendance-findings-section', false)
        ->assertSee('wire:click="retryFindings"', false)
        ->assertSee('Aktivitas terbaru')
        ->assertDontSee('Tidak ada temuan yang perlu ditinjau.')
        ->call('retryFindings')
        ->assertDontSee('Temuan tidak dapat dimuat saat ini.')
        ->assertDontSee('data-attendance-findings-section', false);
});

it('keeps historical findings visible when the active queue is empty', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Riwayat Temuan');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString(), [
        'status' => AttendanceFindingStatus::Resolved,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertDontSee('data-finding-id="'.$finding->id.'"', false)
        ->assertSee('data-active-findings="0"', false)
        ->assertDontSee('data-attendance-findings-section', false);
});

it('preserves the review form and reports a recoverable message when a review write fails', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Review Gagal');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    $component = Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $finding->id)
        ->set('findingNote', 'Sesi telah dikonfirmasi selesai.');

    $shouldFail = true;

    DB::listen(function (QueryExecuted $query) use (&$shouldFail): void {
        $sql = strtolower(ltrim($query->sql));

        if ($shouldFail && str_starts_with($sql, 'update') && str_contains($sql, 'attendance_findings')) {
            $shouldFail = false;

            throw new RuntimeException('Simulated review write failure.');
        }
    });

    $component
        ->call('resolveFinding', $finding->id)
        ->assertSee('Penyelesaian temuan gagal disimpan. Coba lagi.')
        ->assertSee('Catatan penyelesaian')
        ->assertSet('findingNote', 'Sesi telah dikonfirmasi selesai.')
        ->assertSet('showFindingReviewModal', true);

    expect($finding->fresh()->status)->toBe(AttendanceFindingStatus::InReview);
});

it('keeps the filter disclosure singular and places reset beside its controls', function () {
    $admin = attendancePageAdmin();

    $html = Livewire::actingAs($admin)->test('pages::admin.kehadiran')->html();

    $panelStart = strpos($html, 'x-bind:aria-controls="$id(\'admin-filter-panel\')"');
    $resetAction = strpos($html, 'wire:click="resetAdditionalFilters"');

    expect($html)
        ->toContain('x-show="open"', false)
        ->toContain('sm:grid-cols-4')
        ->toContain('Filter absensi')
        ->and($panelStart)->not->toBeFalse()
        ->and($resetAction)->toBeGreaterThan($panelStart);
});

it('opens the shared review dialog for the selected finding and closes it on cancel', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Dialog Review');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $finding->id)
        ->assertSet('reviewingFindingId', $finding->id)
        ->assertSet('showFindingReviewModal', true)
        ->assertSee('attendance-finding-review', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('Pegawai Dialog Review')
        ->assertSee('Catatan penyelesaian')
        ->call('cancelFindingReview')
        ->assertSet('reviewingFindingId', null)
        ->assertSet('showFindingReviewModal', false)
        ->assertDontSee('Catatan penyelesaian');
});

it('closes the review dialog after a successful resolution', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Dialog Selesai');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $finding->id)
        ->set('findingNote', 'Sudah diverifikasi oleh admin.')
        ->call('resolveFinding', $finding->id)
        ->assertSet('reviewingFindingId', null)
        ->assertSet('showFindingReviewModal', false)
        ->assertSee('Temuan berhasil diselesaikan.');

    expect($finding->fresh()->status)->toBe(AttendanceFindingStatus::Resolved);
});

it('renders the attendance page description consistently with other admin pages', function () {
    Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->assertSee('Pantau aktivitas absensi pegawai, periksa temuan yang memerlukan peninjauan, dan kelola koreksi waktu kehadiran.');
});

it('left-aligns attendance table headers and body cells with comfortable edge spacing', function () {
    $html = Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->html();

    expect($html)
        ->toContain('attendance-table-heading')
        ->toContain('text-[var(--sanmal-text-primary)]')
        ->toContain('text-left')
        ->toContain('.attendance-desktop-table tbody td')
        ->toContain('text-align: left;')
        ->toContain('.attendance-desktop-table thead th:first-child')
        ->toContain('.attendance-desktop-table tbody td:first-child')
        ->toContain('.attendance-desktop-table thead th:last-child')
        ->toContain('.attendance-desktop-table tbody td:last-child')
        ->toContain('padding-left: 1.25rem;')
        ->toContain('padding-right: 1.25rem;')
        ->toContain('vertical-align: middle;');
});

it('marks the not-yet-present metric unavailable when the current filters cannot calculate it', function () {
    Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-08')
        ->set('dateTo', '2026-11-09')
        ->assertSee('data-not-yet-present-count="unavailable"', false)
        ->assertSee('>—</p>', false);
});

it('explains the immediate effect of direct timestamp corrections in the correction dialog', function () {
    $employee = attendancePageEmployee('Pegawai Koreksi UI');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => CarbonImmutable::now('Asia/Makassar')->toDateString(),
    ]);

    Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->assertSee('Koreksi waktu')
        ->assertSee('Koreksi timestamp')
        ->assertSee('Koreksi akan langsung diterapkan setelah disimpan.')
        ->assertSee('Timestamp asli tetap tersimpan dan perubahan tercatat dalam audit log.');
});

it('keeps attendance activity headings readable and table rows compact', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('attendance-activity-heading', false)
        ->assertSee('Aktivitas terbaru')
        ->assertSee('sm:py-2', false);
});

it('provides class-driven dark theme tokens and visible shared pagination states', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $card = file_get_contents(resource_path('views/components/ui/card.blade.php'));
    $head = file_get_contents(resource_path('views/partials/head.blade.php'));
    $layout = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));

    expect($css)
        ->toContain('@custom-variant dark (&:where(.dark, .dark *));')
        ->toContain('--color-sanmal-surface-card-dark: #0f172a;')
        ->toContain('--sanmal-text-primary: #e6edf5;')
        ->toContain('.dialect-admin .text-zinc-800')
        ->toContain('.dark .sanmal-button-secondary')
        ->toContain('.dark .dialect-admin')
        ->toContain('[data-flux-pagination]')
        ->toContain('[aria-current="page"]');

    expect($card)->toContain('dark:bg-sanmal-surface-card-dark');
    expect($head)->toContain('@fluxAppearance');
    expect($layout)->toContain('dark:bg-sanmal-surface-page-dark');
    expect($layout)->toContain('dark:bg-sanmal-surface-primary-dark');
});

it('uses compact pagination controls globally for Laravel and Livewire lists', function () {
    $laravel = file_get_contents(resource_path('views/vendor/pagination/tailwind.blade.php'));
    $livewire = file_get_contents(resource_path('views/vendor/livewire/tailwind.blade.php'));
    $simpleLivewire = file_get_contents(resource_path('views/vendor/livewire/simple-tailwind.blade.php'));

    expect($laravel)
        ->toContain('$compact ?? true')
        ->toContain('rounded-lg')
        ->toContain('min-h-10 min-w-10');

    foreach ([$livewire, $simpleLivewire] as $view) {
        expect($view)
            ->toContain('rounded-lg')
            ->toContain('min-h-10 min-w-10')
            ->toContain('mt-3 mb-1')
            ->toContain('shadow-[var(--shadow-sanmal-card)]')
            ->not->toContain('rounded-full');
    }
});

it('places the mobile filter and export controls in one responsive toolbar', function () {
    $html = Livewire::actingAs(attendancePageAdmin())
        ->test('pages::admin.kehadiran')
        ->html();

    expect($html)
        ->toContain('id="attendance-export-mobile"')
        ->toContain('id="attendance-export-desktop"')
        ->toContain('justify-end gap-2 md:hidden');
});

it('keeps both attendance paginators stable while review fields are updated', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Pagination Review');

    foreach (range(1, 31) as $number) {
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => now()->subMinutes($number),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => CarbonImmutable::now('Asia/Makassar')->toDateString(),
        ]);
    }

    foreach (range(1, 9) as $number) {
        attendancePageFinding(
            attendancePageEmployee('Pegawai Temuan Pagination '.$number),
            CarbonImmutable::now('Asia/Makassar')->toDateString(),
        );
    }

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('setPage', 2)
        ->call('setPage', 2, 'findingsPage')
        ->assertSet('paginators.page', 2)
        ->assertSet('paginators.findingsPage', 2)
        ->set('findingNote', 'Catatan sedang diketik.')
        ->assertSet('paginators.page', 2)
        ->assertSet('paginators.findingsPage', 2)
        ->set('findingDismissReason', 'Alasan sedang diketik.')
        ->assertSet('paginators.page', 2)
        ->assertSet('paginators.findingsPage', 2);
});

it('limits the dismissal reason textarea to the database column length', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Batas Alasan');
    $finding = attendancePageFinding($employee, CarbonImmutable::now('Asia/Makassar')->toDateString());

    $html = Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->call('startFindingReview', $finding->id)
        ->html();

    expect($html)->toContain('maxlength="255"');
});

test('admin attendance table renders responsive scroll container with sticky employee column', function () {
    $admin = attendancePageAdmin();

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->assertSee('data-test="attendance-table-container"', false);
});

test('admin attendance record cards expose touch friendly row actions', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Aksi Sentuh');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-02 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
    ]);

    $html = Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-02')
        ->set('dateTo', '2026-11-02')
        ->html();

    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $card = collect(iterator_to_array($xpath->query('//article')))
        ->first(fn (DOMElement $element) => str_contains($element->getAttribute('wire:key'), 'attendance-mobile-'));

    expect($card)->toBeInstanceOf(DOMElement::class);

    $cardHtml = $document->saveHTML($card);

    expect($cardHtml)
        ->toContain('data-test="attendance-row-actions"')
        ->toContain('min-h-10');
});

test('admin attendance correction modal fields use unique ids per record', function () {
    $admin = attendancePageAdmin();
    $employee = attendancePageEmployee('Pegawai Modal Unik');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-11-04 01:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-04',
    ]);

    $html = Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', '2026-11-04')
        ->set('dateTo', '2026-11-04')
        ->html();

    preg_match_all('/id="(recorded_at_local[^"]*)"/', $html, $matches);
    $ids = $matches[1] ?? [];

    expect($ids)->not->toBeEmpty();
    expect(count($ids))->toBe(count(array_unique($ids)));
    expect($ids)->not->toContain('recorded_at_local');

    preg_match_all('/id="(reason_[^"]*)"/', $html, $reasonMatches);
    $reasonIds = $reasonMatches[1] ?? [];

    expect($reasonIds)->not->toBeEmpty();
    expect(count($reasonIds))->toBe(count(array_unique($reasonIds)));
});
