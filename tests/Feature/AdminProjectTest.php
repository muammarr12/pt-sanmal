<?php

use App\Enums\AttendanceType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Admin\ProjectDirectory;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function projectAdminUser(UserRole $role = UserRole::Admin): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return $user;
}

function projectClient(string $code): Client
{
    return Client::query()->create([
        'code' => $code,
        'name' => 'Client '.$code,
    ]);
}

function projectSite(Client $client, string $name): Location
{
    return Location::query()->create([
        'client_id' => $client->id,
        'name' => $name,
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
}

function projectProject(Client $client, Location $site, string $code, string $name): Project
{
    return Project::query()->create([
        'client_id' => $client->id,
        'code' => $code,
        'name' => $name,
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Active,
    ]);
}

it('registers a project show route for CRUD lengkap', function () {
    expect(Route::has('admin.proyek.show'))->toBeTrue();
});

it('allows admins and superadmins to manage project master data', function () {
    $client = projectClient('CL-PROJECT');
    $site = projectSite($client, 'Site Kalibrasi');

    foreach ([UserRole::Admin, UserRole::Superadmin] as $role) {
        $user = projectAdminUser($role);

        $this->actingAs($user)
            ->get(route('admin.proyek.index'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('admin.proyek.store'), [
                'client_id' => $client->id,
                'code' => 'PRJ-'.$role->value,
                'name' => 'Kalibrasi Timbangan',
                'project_type' => ProjectType::Service->value,
                'location_id' => $site->id,
                'description' => 'Jasa kalibrasi tahunan.',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'status' => ProjectStatus::Active->value,
            ])
            ->assertRedirect(route('admin.proyek.index'));

        $this->assertDatabaseHas('projects', [
            'code' => 'PRJ-'.$role->value,
            'client_id' => $client->id,
            'location_id' => $site->id,
            'project_type' => ProjectType::Service->value,
        ]);

        $project = Project::query()->where('code', 'PRJ-'.$role->value)->firstOrFail();

        $this->actingAs($user)
            ->get(route('admin.proyek.edit', $project))
            ->assertOk();

        $this->actingAs($user)
            ->put(route('admin.proyek.update', $project), [
                'client_id' => $client->id,
                'code' => $project->code,
                'name' => 'Layanan Pelatihan Kalibrasi',
                'project_type' => ProjectType::Training->value,
                'location_id' => $site->id,
                'description' => 'Pembaruan layanan.',
                'start_date' => '2026-11-01',
                'end_date' => '2026-12-01',
                'status' => ProjectStatus::Active->value,
            ])
            ->assertRedirect(route('admin.proyek.index'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Layanan Pelatihan Kalibrasi',
            'project_type' => ProjectType::Training->value,
        ]);
    }
});

it('renders project table with columns, table padding, no desktop horizontal scroll, ghost detail button with trailing chevron, edit button inside modal, and compact livewire status dropdown without submit button', function () {
    $client = projectClient('CL-CARD');
    $site = projectSite($client, 'Site Card Test');
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-CARD-001',
        'name' => 'Proyek Pemantauan Card',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
        'status' => ProjectStatus::Active,
    ]);

    $html = $this->actingAs(projectAdminUser())
        ->get(route('admin.proyek.index'))
        ->assertOk()
        ->assertSee('Proyek Pemantauan Card')
        ->assertSee('PRJ-CARD-001')
        ->assertSee('Kalibrasi')
        ->assertSee('Client CL-CARD')
        ->assertSee('Site Card Test')
        ->assertSee('01 Nov 2026')
        ->assertSee('30 Nov 2026')
        ->assertSee('Edit proyek')
        ->assertSee('Detail')
        ->assertSee('Sedang Dikerjakan')
        ->assertDontSee('>Simpan<', false)
        ->assertDontSee('min-w-[1120px]')
        ->assertSee('grid grid-cols-1 gap-3 md:grid-cols-2 lg:hidden', false)
        ->assertSee('hidden overflow-hidden lg:block', false)
        ->assertSee('p-4 sm:p-6')
        ->assertSee('wire:model.live="projectStatuses.'.$project->id.'"', false)
        ->assertSee('w-[calc(100%-2rem)] max-w-md sm:w-full sm:max-w-lg', false)
        ->assertDontSee('>Tutup<', false)
        ->assertSee('Lihat Detail Penuh')
        ->assertDontSee('xl:grid-cols-4')
        ->assertDontSee('grid grid-cols-1 items-start gap-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4')
        ->assertDontSee('<details class="group">')
        ->assertSee(route('admin.proyek.edit', $project), false)
        ->getContent();

    preg_match('/<tbody\b[^>]*>.*?<\/tbody>/s', $html, $tbodyMatch);
    $tbody = $tbodyMatch[0] ?? '';

    expect($tbody)
        ->not->toBeEmpty()
        ->not->toContain('Edit proyek')
        ->not->toContain(route('admin.proyek.edit', $project))
        ->not->toContain('sanmal-button-secondary')
        ->toContain('sanmal-button-ghost')
        ->toContain('max-w-[162px]')
        ->toContain('h-8 py-1.5')
        ->toContain('<span class="whitespace-nowrap">01 Nov 2026 -</span>')
        ->toContain('<span class="whitespace-nowrap">30 Nov 2026</span>')
        ->toContain('Detail');

    preg_match('/<button[^>]*sanmal-button-ghost[^>]*>.*?<\/button>/s', $tbody, $detailButtonMatch);
    $detailButton = $detailButtonMatch[0] ?? '';

    expect($detailButton)
        ->not->toBeEmpty()
        ->toContain('Detail')
        ->toContain('<svg');

    expect(strpos($detailButton, 'Detail'))
        ->toBeLessThan(strpos($detailButton, '<svg'));
});

it('updates project status immediately via livewire without a submit button and updates metrics', function () {
    $admin = projectAdminUser();
    $client = projectClient('CL-LW-STATUS');
    $site = projectSite($client, 'Site LW Status');
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-LW-001',
        'name' => 'Proyek Livewire Status',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-15',
        'status' => ProjectStatus::Active,
    ]);

    Livewire::actingAs($admin)
        ->test(ProjectDirectory::class)
        ->assertSet("projectStatuses.{$project->id}", ProjectStatus::Active->value)
        ->assertSee('Terlambat')
        ->set("projectStatuses.{$project->id}", ProjectStatus::Completed->value)
        ->assertHasNoErrors()
        ->assertSet("projectStatuses.{$project->id}", ProjectStatus::Completed->value)
        ->assertDontSee('Terlambat');

    expect($project->fresh()->status)->toBe(ProjectStatus::Completed);
});

it('prevents activating a project with an inactive site via livewire and reverts the selected status', function () {
    $admin = projectAdminUser();
    $client = projectClient('CL-LW-INACTIVE');
    $site = projectSite($client, 'Site LW Inactive');
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-LW-INACTIVE',
        'name' => 'Proyek Site Nonaktif',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);

    $site->update(['is_active' => false]);

    Livewire::actingAs($admin)
        ->test(ProjectDirectory::class)
        ->assertSet("projectStatuses.{$project->id}", ProjectStatus::Pending->value)
        ->set("projectStatuses.{$project->id}", ProjectStatus::Active->value)
        ->assertHasErrors(["projectStatuses.{$project->id}"])
        ->assertSet("projectStatuses.{$project->id}", ProjectStatus::Pending->value);

    expect($project->fresh()->status)->toBe(ProjectStatus::Pending);
});

it('denies non-admin access to the project directory livewire component', function () {
    $employee = projectAdminUser(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(ProjectDirectory::class)
        ->assertForbidden();
});

it('sorts project directory by name, client, location, period, and status while keeping aksi non-sortable', function () {
    $admin = projectAdminUser();
    $clientA = projectClient('CL-SORT-A');
    $clientB = projectClient('CL-SORT-B');
    $siteA = projectSite($clientA, 'Alpha Site');
    $siteB = projectSite($clientB, 'Zulu Site');

    Project::query()->create([
        'client_id' => $clientB->id,
        'code' => 'PRJ-SORT-2',
        'name' => 'Beta Project',
        'project_type' => ProjectType::Service,
        'location_id' => $siteB->id,
        'start_date' => '2026-12-01',
        'status' => ProjectStatus::Pending,
    ]);

    Project::query()->create([
        'client_id' => $clientA->id,
        'code' => 'PRJ-SORT-1',
        'name' => 'Alpha Project',
        'project_type' => ProjectType::Training,
        'location_id' => $siteA->id,
        'start_date' => '2026-10-01',
        'status' => ProjectStatus::Completed,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProjectDirectory::class);

    $html = $component->html();
    preg_match('/<thead\b[^>]*>.*?<\/thead>/s', $html, $theadMatch);
    $thead = $theadMatch[0] ?? '';

    $sortableButtonsCount = preg_match_all('/<button\b[^>]*data-flux-table-sortable/', $thead);

    expect($sortableButtonsCount)->toBe(5)
        ->and($thead)->not->toContain("sortBy('aksi')");

    $component
        ->call('sortBy', 'name')
        ->assertSet('sortBy', 'name')
        ->assertSet('sortDirection', 'asc')
        ->assertSeeInOrder(['Alpha Project', 'Beta Project'])
        ->call('sortBy', 'name')
        ->assertSet('sortDirection', 'desc')
        ->assertSeeInOrder(['Beta Project', 'Alpha Project'])
        ->call('sortBy', 'client')
        ->assertSet('sortBy', 'client')
        ->assertSet('sortDirection', 'asc')
        ->assertSeeInOrder(['Client CL-SORT-A', 'Client CL-SORT-B'])
        ->call('sortBy', 'location')
        ->assertSet('sortBy', 'location')
        ->assertSet('sortDirection', 'asc')
        ->assertSeeInOrder(['Alpha Site', 'Zulu Site'])
        ->call('sortBy', 'start_date')
        ->assertSet('sortBy', 'start_date')
        ->assertSet('sortDirection', 'asc')
        ->assertSeeInOrder(['01 Oct 2026', '01 Dec 2026'])
        ->call('sortBy', 'status')
        ->assertSet('sortBy', 'status')
        ->assertSet('sortDirection', 'asc')
        ->assertSeeInOrder(['PRJ-SORT-1', 'PRJ-SORT-2'])
        ->call('sortBy', 'aksi')
        ->assertSet('sortBy', 'status');
});

it('renders mobile card overdue badge beside project type badge below the header row', function () {
    $admin = projectAdminUser();
    $client = projectClient('CL-CARD-BADGE');
    $site = projectSite($client, 'Site Card Badge');

    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-OVERDUE-CARD',
        'name' => 'Kalibrasi Instrumen PLTG Gowa',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-11-25',
        'status' => ProjectStatus::Active,
    ]);

    $html = $this->actingAs($admin)
        ->get(route('admin.proyek.index'))
        ->assertOk()
        ->getContent();

    preg_match('/<article\b[^>]*>.*?<\/article>/s', $html, $articleMatch);
    $article = $articleMatch[0] ?? '';

    expect($article)
        ->not->toBeEmpty()
        ->toContain('PRJ-OVERDUE-CARD')
        ->toContain('Kalibrasi')
        ->toContain('Terlambat');

    preg_match('/<div class="flex flex-wrap items-center gap-1\.5">.*?<\/div>\s*<\/div>\s*<dl/s', $article, $badgesRowMatch);
    $badgesRow = $badgesRowMatch[0] ?? '';

    expect($badgesRow)
        ->toContain('PRJ-OVERDUE-CARD')
        ->toContain('Kalibrasi')
        ->toContain('Terlambat');
});

it('cascades client to site options, filters overdue projects, and resets reactive livewire filters', function () {
    $admin = projectAdminUser();
    $clientA = projectClient('CL-CASC-A');
    $clientB = projectClient('CL-CASC-B');
    $siteA = projectSite($clientA, 'Site Casc A');
    $siteB = projectSite($clientB, 'Site Casc B');

    Project::query()->create([
        'client_id' => $clientA->id,
        'code' => 'PRJ-CASC-1',
        'name' => 'Proyek Terlambat A',
        'project_type' => ProjectType::Service,
        'location_id' => $siteA->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-11-01',
        'status' => ProjectStatus::Active,
    ]);

    Project::query()->create([
        'client_id' => $clientB->id,
        'code' => 'PRJ-CASC-2',
        'name' => 'Proyek Aman B',
        'project_type' => ProjectType::Training,
        'location_id' => $siteB->id,
        'start_date' => '2026-11-01',
        'end_date' => now('Asia/Makassar')->addDays(10)->toDateString(),
        'status' => ProjectStatus::Pending,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(ProjectDirectory::class)
        ->set('location_id', $siteB->id)
        ->set('client_id', $clientA->id)
        ->assertSet('location_id', null)
        ->assertSee('Proyek Terlambat A')
        ->assertDontSee('Proyek Aman B');

    expect($component->instance()->locations->pluck('id')->all())->toBe([$siteA->id]);

    $component
        ->call('resetFilters')
        ->assertSet('client_id', null)
        ->assertSet('location_id', null)
        ->assertSee('Proyek Aman B')
        ->call('toggleOverdue')
        ->assertSet('overdue', true)
        ->assertSee('Proyek Terlambat A')
        ->assertDontSee('Proyek Aman B')
        ->call('setSortOption', 'name:desc')
        ->assertSet('sortBy', 'name')
        ->assertSet('sortDirection', 'desc')
        ->set('q', 'Tidak Ada Proyek Sama Sekali')
        ->assertSee('Tidak ada proyek yang sesuai filter.')
        ->assertSee('Reset filter')
        ->assertDontSee('Tidak ada data');
});

it('places compact mobile filter trigger beside sort control and replaces funnel icon with count only when active', function () {
    $admin = projectAdminUser();

    $idleHtml = $this->actingAs($admin)
        ->get(route('admin.proyek.index'))
        ->assertOk()
        ->getContent();

    preg_match('/<button[^>]*data-test="project-mobile-filter-trigger"[^>]*>.*?<\/button>/s', $idleHtml, $idleBtnMatch);
    $idleButton = $idleBtnMatch[0] ?? '';

    expect($idleButton)
        ->not->toBeEmpty()
        ->toContain('<svg')
        ->toContain('Filter')
        ->not->toContain('aktif</span');

    expect(strpos($idleHtml, 'id="project-mobile-sort"'))
        ->toBeLessThan(strpos($idleHtml, 'data-test="project-mobile-filter-trigger"'));

    $activeHtml = $this->actingAs($admin)
        ->get(route('admin.proyek.index', ['status' => ProjectStatus::Cancelled->value]))
        ->assertOk()
        ->getContent();

    preg_match('/<button[^>]*data-test="project-mobile-filter-trigger"[^>]*>.*?<\/button>/s', $activeHtml, $activeBtnMatch);
    $activeButton = $activeBtnMatch[0] ?? '';

    $normalizedActiveButton = preg_replace('/\s+/', ' ', $activeButton);

    expect($normalizedActiveButton)
        ->not->toBeEmpty()
        ->not->toContain('<svg')
        ->toContain('> 1 <')
        ->toContain('<span>Filter</span>')
        ->not->toContain('1 aktif<');
});

it('requires a project site to belong to its selected client', function () {
    $client = projectClient('CL-OWNER-A');
    $otherClient = projectClient('CL-OWNER-B');
    $otherSite = projectSite($otherClient, 'Site Client B');

    expect(fn () => Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-WRONG-OWNER',
        'name' => 'Project salah pemilik',
        'project_type' => ProjectType::Training,
        'location_id' => $otherSite->id,
        'status' => ProjectStatus::Pending,
    ]))->toThrow(ValidationException::class);
});

it('keeps project client ownership fixed but allows site changes without rewriting attendance history', function () {
    $client = projectClient('CL-MOVE-A');
    $otherClient = projectClient('CL-MOVE-B');
    $site = projectSite($client, 'Site Asal');
    $otherSite = projectSite($client, 'Site Tujuan');
    $foreignSite = projectSite($otherClient, 'Site Client Lain');

    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-MOVE',
        'name' => 'Project Pindah Lokasi',
        'project_type' => ProjectType::Training,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);

    $employee = Employee::query()->create([
        'user_id' => User::factory()->create()->id,
    ]);

    $attendance = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'location_id' => $site->id,
        'project_id' => $project->id,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);

    $project->update(['location_id' => $otherSite->id]);

    expect($project->fresh()->location_id)->toBe($otherSite->id)
        ->and($attendance->fresh()->location_id)->toBe($site->id);

    expect(fn () => $project->update([
        'client_id' => $otherClient->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => $project->update([
        'location_id' => $foreignSite->id,
    ]))->toThrow(ValidationException::class);
});

it('keeps completed projects in history but excludes them from attendance choices', function () {
    $client = projectClient('CL-STATUS');
    $site = projectSite($client, 'Site Status');
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-COMPLETE',
        'name' => 'Project Selesai',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Active,
    ]);

    expect(app(AttendanceSessionQuery::class)->availableProjects()->whereKey($project->id)->exists())->toBeTrue();

    $project->update(['status' => ProjectStatus::Completed]);

    expect(app(AttendanceSessionQuery::class)->availableProjects()->whereKey($project->id)->exists())->toBeFalse()
        ->and($project->fresh()->attendanceRecords)->toBeEmpty();
});

it('denies employees access to project management pages', function () {
    $employee = projectAdminUser(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('admin.proyek.index'))
        ->assertForbidden();
});

it('filters the project directory by a selected site', function () {
    $client = projectClient('CL-SITE-FILTER');
    $firstSite = projectSite($client, 'Site Filter A');
    $secondSite = projectSite($client, 'Site Filter B');
    $firstProject = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-SITE-FILTER-A',
        'name' => 'Project Filter A',
        'project_type' => ProjectType::Service,
        'location_id' => $firstSite->id,
        'status' => ProjectStatus::Pending,
    ]);
    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-SITE-FILTER-B',
        'name' => 'Project Filter B',
        'project_type' => ProjectType::Training,
        'location_id' => $secondSite->id,
        'status' => ProjectStatus::Pending,
    ]);

    $this->actingAs(projectAdminUser())
        ->get(route('admin.proyek.index', [
            'client_id' => $client->id,
            'location_id' => $firstSite->id,
        ]))
        ->assertOk()
        ->assertSee($firstProject->name)
        ->assertDontSee('Project Filter B')
        ->assertSee('Site Filter A')
        ->assertSee('Site Filter B');
});

it('renders project filters in one responsive Admin panel with the existing GET fields', function () {
    $client = projectClient('CL-RESPONSIVE-FILTER');
    $site = projectSite($client, 'Site Responsive Filter');

    $html = $this->actingAs(projectAdminUser())
        ->get(route('admin.proyek.index', [
            'q' => 'Proyek',
            'client_id' => $client->id,
            'location_id' => $site->id,
            'project_type' => ProjectType::Service->value,
            'status' => ProjectStatus::Active->value,
        ]))
        ->assertOk()
        ->assertSee('x-bind:role=', false)
        ->assertSee('x-bind:aria-modal=', false)
        ->assertSee('x-trap.noscroll=', false)
        ->assertSee('name="q"', false)
        ->assertSee('name="client_id"', false)
        ->assertSee('name="location_id"', false)
        ->assertSee('name="project_type"', false)
        ->assertSee('name="status"', false)
        ->assertSee('md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5', false)
        ->getContent();

    foreach (['q', 'client_id', 'location_id', 'project_type', 'status'] as $field) {
        expect(substr_count($html, 'name="'.$field.'"'))->toBe(1);
    }

    preg_match_all('/<option\b[^>]*>/', $html, $optionMatches);

    $selectedValues = collect($optionMatches[0])
        ->filter(fn (string $option): bool => str_contains($option, 'selected'))
        ->map(function (string $option): ?string {
            preg_match('/value="([^"]*)"/', $option, $matches);

            return $matches[1] ?? null;
        })
        ->filter()
        ->values()
        ->all();

    expect($html)
        ->toContain('value="Proyek"')
        ->and($selectedValues)
        ->toContain((string) $client->id)
        ->toContain((string) $site->id)
        ->toContain(ProjectType::Service->value)
        ->toContain(ProjectStatus::Active->value);

    preg_match_all('/<form\b[^>]*>.*?<\/form>/s', $html, $formMatches);

    $form = collect($formMatches[0] ?? [])
        ->first(fn (string $form): bool => str_contains($form, 'name="q"'));

    expect($form)->not->toBeNull();

    $normalizedForm = preg_replace('/\s+/', ' ', $form);

    expect($form)
        ->toContain('col-span-full flex justify-end gap-2')
        ->toContain('href="'.route('admin.proyek.index').'"')
        ->toContain('type="submit"');

    expect(strpos($normalizedForm, '> Reset <'))
        ->toBeLessThan(strpos($normalizedForm, '> Filter <'));
});

it('renders project show page with client, site, and attendance summary', function () {
    $client = projectClient('CL-PROJECT-SHOW');
    $site = projectSite($client, 'Site Show Test');
    $project = projectProject($client, $site, 'PRJ-SHOW-001', 'Proyek Show Test');

    $superadmin = projectAdminUser(UserRole::Superadmin);

    $this->actingAs($superadmin)
        ->get(route('admin.proyek.show', $project))
        ->assertOk()
        ->assertSee('Proyek Show Test')
        ->assertSee('PRJ-SHOW-001')
        ->assertSee('Kalibrasi')
        ->assertSee('Client CL-PROJECT-SHOW')
        ->assertSee('Site Show Test')
        ->assertSee('Kembali ke Daftar Proyek')
        ->assertSee('Edit Proyek')
        ->assertSee(route('admin.proyek.edit', $project), false);
});

it('allows admin to view project show page', function () {
    $client = projectClient('CL-PROJECT-ADMIN');
    $site = projectSite($client, 'Site Admin View');
    $project = projectProject($client, $site, 'PRJ-ADMIN-VIEW', 'Proyek Admin View');

    $admin = projectAdminUser(UserRole::Admin);

    $this->actingAs($admin)
        ->get(route('admin.proyek.show', $project))
        ->assertOk()
        ->assertSee('Proyek Admin View')
        ->assertSee('PRJ-ADMIN-VIEW');
});

it('denies non-admin access to project show page', function () {
    $client = projectClient('CL-PROJECT-DENIED');
    $site = projectSite($client, 'Site Denied');
    $project = projectProject($client, $site, 'PRJ-DENIED', 'Proyek Ditolak');

    $pegawai = User::factory()->create();
    $pegawai->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $this->actingAs($pegawai)
        ->get(route('admin.proyek.show', $project))
        ->assertStatus(403);
});

it('supports cascading client-site options and derives client automatically from selected site on create', function () {
    $admin = projectAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-AUTO-PROJ',
        'name' => 'Client Auto Proyek',
    ]);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Auto Proyek',
        'type' => 'site',
        'address' => 'Jl. Site Lapangan, Makassar',
        'google_maps_url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.proyek.create', ['location_id' => $site->id]))
        ->assertOk()
        ->assertSee('filteredSites()', false)
        ->assertSee('onClientChange()', false)
        ->assertSee('onLocationChange()', false)
        ->assertSee('5hBQQPrUEbqBeLgRA', false);

    $this->actingAs($admin)
        ->post(route('admin.proyek.store'), [
            'client_id' => '',
            'code' => ' PRJ-AUTO-01 ',
            'name' => '  Proyek Derivasi Client  ',
            'project_type' => ProjectType::Service->value,
            'location_id' => $site->id,
            'status' => ProjectStatus::Active->value,
        ])
        ->assertRedirect(route('admin.proyek.index'));

    $project = Project::query()->where('code', 'PRJ-AUTO-01')->firstOrFail();

    expect($project->client_id)->toBe($client->id)
        ->and($project->name)->toBe('Proyek Derivasi Client');

    $employee = Employee::query()->create(['user_id' => User::factory()->create()->id]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'location_id' => $site->id,
        'project_id' => $project->id,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.proyek.show', $project))
        ->assertOk()
        ->assertSee('Alamat &amp; Navigasi Lokasi', false)
        ->assertSee('Jl. Site Lapangan, Makassar')
        ->assertSee('https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA', false)
        ->assertSee('Salin Link')
        ->assertSee('1');
});
