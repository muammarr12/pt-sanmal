<?php

use App\Enums\AttendanceType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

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

it('renders project monitoring cards with summary visible and period in expandable details', function () {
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

    $this->actingAs(projectAdminUser())
        ->get(route('admin.proyek.index'))
        ->assertOk()
        ->assertSee('<details class="group">', false)
        ->assertSee('lg:grid-cols-3', false)
        ->assertSee('bg-sanmal-surface-card', false)
        ->assertSee('Proyek Pemantauan Card')
        ->assertSee('PRJ-CARD-001')
        ->assertSee('Kalibrasi')
        ->assertSee('Client CL-CARD')
        ->assertSee('Site Card Test')
        ->assertSee('0 record absensi')
        ->assertSee('Periode mulai')
        ->assertSee('Edit proyek')
        ->assertSee('mb-3 flex min-w-0 items-center justify-end gap-2 md:hidden', false)
        ->assertSee('ml-auto flex min-w-0 items-center justify-end gap-2', false)
        ->assertSee('min-h-8 items-center gap-1', false)
        ->assertSee('flex items-start gap-3', false)
        ->assertSee('w-24 shrink-0', false)
        ->assertSee('min-w-0 flex-1 break-words font-medium', false)
        ->assertSee('flex flex-wrap items-start justify-between gap-2', false)
        ->assertSee('basis-32', false)
        ->assertSee('space-y-2.5', false)
        ->assertSee('grid grid-cols-1 items-start gap-3 md:grid-cols-2 lg:grid-cols-3', false)
        ->assertDontSee('class="h-full space-y-2.5"', false)
        ->assertDontSee('mt-3 flex justify-end border-t border-sanmal-border pt-2', false)
        ->assertSee('!px-3', false)
        ->assertDontSee('!min-h-11 !px-3 md:!min-h-6', false)
        ->assertSee(route('admin.proyek.edit', $project), false);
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
