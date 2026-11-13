<?php

use App\Actions\RecordAttendance;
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

it('does not register an unused project show route', function () {
    expect(Route::has('admin.projects.show'))->toBeFalse();
});

it('allows admins and superadmins to manage project master data', function () {
    $client = projectClient('CL-PROJECT');
    $site = projectSite($client, 'Site Kalibrasi');

    foreach ([UserRole::Admin, UserRole::Superadmin] as $role) {
        $user = projectAdminUser($role);

        $this->actingAs($user)
            ->get(route('admin.projects.index'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('admin.projects.store'), [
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
            ->assertRedirect(route('admin.projects.index'));

        $this->assertDatabaseHas('projects', [
            'code' => 'PRJ-'.$role->value,
            'client_id' => $client->id,
            'location_id' => $site->id,
            'project_type' => ProjectType::Service->value,
        ]);

        $project = Project::query()->where('code', 'PRJ-'.$role->value)->firstOrFail();

        $this->actingAs($user)
            ->get(route('admin.projects.edit', $project))
            ->assertOk();

        $this->actingAs($user)
            ->put(route('admin.projects.update', $project), [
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
            ->assertRedirect(route('admin.projects.index'));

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
        ->get(route('admin.projects.index'))
        ->assertOk()
        ->assertSee('<article class="min-w-0 self-start">', false)
        ->assertSee('<details class="group mt-auto min-w-0', false)
        ->assertDontSee('flex h-full flex-col', false)
        ->assertSee('col-span-full flex items-center justify-end gap-2', false)
        ->assertSee('type="submit"', false)
        ->assertSee('sanmal-button-primary', false)
        ->assertSee('xl:grid-cols-3', false)
        ->assertSee('bg-sanmal-surface-card', false)
        ->assertSee('Proyek Pemantauan Card')
        ->assertSee('PRJ-CARD-001')
        ->assertSee('Jasa')
        ->assertSee('Client CL-CARD')
        ->assertSee('Site Card Test')
        ->assertSee('0 record absensi')
        ->assertSee('Periode mulai')
        ->assertSee('Edit proyek')
        ->assertSee(route('admin.projects.edit', $project), false);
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

    expect(RecordAttendance::availableForAttendance()->whereKey($project->id)->exists())->toBeTrue();

    $project->update(['status' => ProjectStatus::Completed]);

    expect(RecordAttendance::availableForAttendance()->whereKey($project->id)->exists())->toBeFalse()
        ->and($project->fresh()->attendanceRecords)->toBeEmpty();
});

it('denies employees access to project management pages', function () {
    $employee = projectAdminUser(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('admin.projects.index'))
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
        ->get(route('admin.projects.index', [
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
        ->get(route('admin.projects.index', [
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
        ->assertSee('x-model="query"', false)
        ->assertSee('aria-label="Hapus pencarian"', false)
        ->assertSee('md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5', false)
        ->getContent();

    foreach (['q', 'client_id', 'location_id', 'project_type', 'status'] as $field) {
        expect(substr_count($html, 'name="'.$field.'"'))->toBe(1);
    }
});

it('shows a reset action only when project filters are active', function () {
    $user = projectAdminUser();

    $this->actingAs($user)
        ->get(route('admin.projects.index', ['q' => 'Kalibrasi']))
        ->assertOk()
        ->assertSee('1 aktif')
        ->assertSee('Hapus filter')
        ->assertSee('href="'.route('admin.projects.index').'"', false);

    $this->actingAs($user)
        ->get(route('admin.projects.index'))
        ->assertOk()
        ->assertDontSee('Hapus filter');
});

it('distinguishes an empty project directory from a filtered no-results state', function () {
    $user = projectAdminUser();

    $this->actingAs($user)
        ->get(route('admin.projects.index'))
        ->assertOk()
        ->assertSee('Belum ada data proyek.');

    $client = projectClient('CL-NO-RESULT');
    $site = projectSite($client, 'Site No Result');

    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-NO-RESULT',
        'name' => 'Proyek Yang Tersedia',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Active,
    ]);

    $this->actingAs($user)
        ->get(route('admin.projects.index', ['q' => 'tidak-ditemukan']))
        ->assertOk()
        ->assertSee('Tidak ada proyek yang sesuai dengan filter.')
        ->assertSee('Hapus filter')
        ->assertDontSee('Belum ada data proyek.');
});
