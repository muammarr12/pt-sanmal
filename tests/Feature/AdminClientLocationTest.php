<?php

use App\Enums\AttendanceType;
use App\Enums\LocationType;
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
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function clientLocationAdminUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

it('keeps client as a persistent identity without an activation or coordinate columns and includes code on titles', function () {
    expect(Schema::hasColumn('clients', 'is_active'))->toBeFalse()
        ->and(Schema::hasColumns('clients', ['google_maps_url', 'latitude', 'longitude']))->toBeFalse()
        ->and(Schema::hasColumn('titles', 'code'))->toBeTrue();
});

it('allows administrators to manage client master data', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->get(route('admin.klien.index'))
        ->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.klien.store'), [
            'code' => 'CL-001',
            'name' => 'PT Contoh Client',
            'address' => 'Makassar',
            'phone' => '0411000000',
        ])
        ->assertRedirect(route('admin.klien.show', Client::query()->where('code', 'CL-001')->firstOrFail()));

    $client = Client::query()->where('code', 'CL-001')->firstOrFail();

    $this->assertDatabaseHas('clients', [
        'id' => $client->id,
        'name' => 'PT Contoh Client',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.klien.update', $client), [
            'code' => 'CL-001',
            'name' => 'PT Contoh Client Updated',
            'address' => 'Gowa',
            'phone' => '0411222222',
        ])
        ->assertRedirect(route('admin.klien.show', $client));

    $this->assertDatabaseHas('clients', [
        'id' => $client->id,
        'name' => 'PT Contoh Client Updated',
    ]);
});

it('allows administrators to manage client and internal locations with valid timezone coordinates', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-LOC',
        'name' => 'Client Lokasi',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.lokasi.store'), [
            'client_id' => $client->id,
            'name' => 'Site Makassar',
            'type' => 'site',
            'address' => 'Jl. Contoh No. 1',
            'latitude' => '-5.147665',
            'longitude' => '119.432732',
            'timezone' => 'Asia/Makassar',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.klien.show', $client));

    $this->assertDatabaseHas('locations', [
        'client_id' => $client->id,
        'name' => 'Site Makassar',
        'timezone' => 'Asia/Makassar',
        'latitude' => '-5.1476650',
        'longitude' => '119.4327320',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.lokasi.store'), [
            'client_id' => '',
            'name' => 'Kantor Internal',
            'type' => 'office',
            'address' => 'Kantor Sanmal',
            'latitude' => '',
            'longitude' => '',
            'timezone' => 'Asia/Jakarta',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.klien.index', ['tab' => 'office']));

    $this->assertDatabaseHas('locations', [
        'client_id' => null,
        'name' => 'Kantor Internal',
        'timezone' => 'Asia/Jakarta',
    ]);
});

it('shows client sites and opens a location form with its client preselected', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-MODULE',
        'name' => 'Client Modul Terpadu',
    ]);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Klien',
        'type' => 'site',
        'address' => 'Jalan AP Pettarani, Makassar',
        'latitude' => '-5.147665',
        'longitude' => '119.432732',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $office = Location::query()->create([
        'client_id' => null,
        'name' => 'Kantor Internal Modul',
        'type' => 'office',
        'address' => 'Jalan Urip Sumoharjo, Makassar',
        'latitude' => '-5.143100',
        'longitude' => '119.423400',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-CLIENT-SHOW',
        'name' => 'Project Site Klien',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);
    $secondSite = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Zulu',
        'type' => 'site',
        'latitude' => '0',
        'longitude' => '0',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Nonaktif',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => false,
    ]);
    $secondProject = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-CLIENT-SHOW-2',
        'name' => 'Project Site Zulu',
        'project_type' => ProjectType::Training,
        'location_id' => $secondSite->id,
        'status' => ProjectStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.klien.index'))
        ->assertOk()
        ->assertSee('Master Data Client')
        ->assertSee('id="client-directory"', false)
        ->assertSee('Daftar Client')
        ->assertSee('Office Internal')
        ->assertSee($client->name)
        ->assertSee('Site Klien:')
        ->assertSee('Jalan AP Pettarani, Makassar');

    $this->actingAs($admin)
        ->get(route('admin.klien.index', ['tab' => 'office']))
        ->assertOk()
        ->assertSee('id="office-internal"', false)
        ->assertSee('Office Internal SanMal')
        ->assertSee('Kantor Internal Modul')
        ->assertSee('Jalan Urip Sumoharjo, Makassar')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-5.143100%2C119.423400', false)
        ->assertDontSee('Site Klien');

    $this->actingAs($admin)
        ->get(route('admin.klien.show', $client))
        ->assertOk()
        ->assertSee($site->name)
        ->assertSee('Jalan AP Pettarani, Makassar')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-5.147665%2C119.432732', false)
        ->assertSeeInOrder(['Site Klien', 'Project Site Klien', 'Site Zulu', 'Project Site Zulu'])
        ->assertSee('Project di Site ini')
        ->assertSee('Total Site')
        ->assertSee('Site aktif')
        ->assertSee('Site nonaktif')
        ->assertSee('Total Project')
        ->assertSee(route('admin.proyek.edit', $project), false)
        ->assertSee(route('admin.proyek.edit', $secondProject), false)
        ->assertSee('Koordinat GPS siap')
        ->assertSee('Koordinat belum lengkap')
        ->assertSee('Tambah Site');

    $this->actingAs($admin)
        ->get(route('admin.lokasi.create', ['client_id' => $client->id]))
        ->assertOk()
        ->assertSee($client->name)
        ->assertSee('name="client_id" value="'.$client->id.'"', false)
        ->assertSee('name="type" value="site"', false)
        ->assertDontSee('name="client_id" :label=', false);

    $this->actingAs($admin)
        ->get(route('admin.lokasi.index'))
        ->assertRedirect(route('admin.klien.index'));
});

it('requires location coordinates to be provided as a pair and validates IANA timezones', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->from(route('admin.lokasi.create'))
        ->post(route('admin.lokasi.store'), [
            'client_id' => '',
            'name' => 'Lokasi Tidak Valid',
            'type' => 'site',
            'latitude' => '-5.1',
            'longitude' => '',
            'timezone' => 'Not/A_Timezone',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.lokasi.create'))
        ->assertSessionHasErrors(['client_id', 'longitude', 'timezone']);

    $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Tidak Valid']);
});

it('rejects location timezones outside the allowed WIB, WITA, and WIT list', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->from(route('admin.lokasi.create'))
        ->post(route('admin.lokasi.store'), [
            'client_id' => '',
            'name' => 'Lokasi Timezone Tokyo',
            'type' => 'site',
            'timezone' => 'Asia/Tokyo',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.lokasi.create'))
        ->assertSessionHasErrors('timezone');

    $this->assertDatabaseMissing('locations', ['name' => 'Lokasi Timezone Tokyo']);
});

it('denies employees access to client and location master data', function () {
    $employee = tap(User::factory()->create(), fn (User $user) => $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save());

    $this->actingAs($employee)
        ->get(route('admin.klien.index'))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.lokasi.index'))
        ->assertForbidden();
});

it('enforces location ownership and requires every project to have a location', function () {
    $client = Client::query()->create([
        'code' => 'CL-RULE',
        'name' => 'Client Aturan',
    ]);

    expect(fn () => Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Office dengan Client',
        'type' => 'office',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]))->toThrow(ValidationException::class);

    expect(fn () => Location::query()->create([
        'client_id' => null,
        'name' => 'Site tanpa Client',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]))->toThrow(ValidationException::class);

    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Valid',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    expect(fn () => DB::table('projects')->insert([
        'client_id' => $client->id,
        'code' => 'PRJ-NOLOC',
        'name' => 'Project tanpa Location',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    $office = Location::query()->create([
        'client_id' => null,
        'name' => 'Office Valid',
        'type' => 'office',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    expect(fn () => Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-OFFICE',
        'name' => 'Project dengan Office',
        'location_id' => $office->id,
    ]))->toThrow(ValidationException::class);

    $inactiveSite = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Nonaktif',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => false,
    ]);

    expect(fn () => Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-INACTIVE',
        'name' => 'Project dengan Site Nonaktif',
        'location_id' => $inactiveSite->id,
    ]))->toThrow(ValidationException::class);

    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-RULE',
        'name' => 'Project Valid',
        'location_id' => $site->id,
    ]);

    expect($project->fresh()->status)->toBe(ProjectStatus::Pending);

    $project->update(['status' => ProjectStatus::Active]);

    $site->update(['is_active' => false]);

    expect(app(AttendanceSessionQuery::class)->availableProjects()->whereKey($project->id)->exists())->toBeFalse();

    $site->update(['is_active' => true]);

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

    $otherSite = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Kedua',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $project->update(['location_id' => $otherSite->id]);

    $otherClient = Client::query()->create([
        'code' => 'CL-HISTORY-OWNER',
        'name' => 'Client untuk uji riwayat',
    ]);

    expect(fn () => $site->update(['client_id' => $otherClient->id]))
        ->toThrow(ValidationException::class);

    expect($project->fresh()->location_id)->toBe($otherSite->id)
        ->and($attendance->fresh()->location_id)->toBe($site->id);
});

it('enforces project client and site ownership at database level', function () {
    $client = Client::query()->create([
        'code' => 'CL-DB-OWNER-A',
        'name' => 'Client Database A',
    ]);
    $otherClient = Client::query()->create([
        'code' => 'CL-DB-OWNER-B',
        'name' => 'Client Database B',
    ]);
    $site = Location::query()->create([
        'client_id' => $otherClient->id,
        'name' => 'Site Database B',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    expect(fn () => DB::table('projects')->insert([
        'client_id' => $client->id,
        'code' => 'PRJ-DB-WRONG-OWNER',
        'name' => 'Project dengan Client tidak sesuai',
        'project_type' => 'service',
        'location_id' => $site->id,
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('enforces location ownership and project status constraints in the database', function () {
    if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) === false) {
        $this->markTestSkipped('Database CHECK constraints are verified on the production MySQL/MariaDB driver.');
    }

    $client = Client::query()->create([
        'code' => 'CL-DB-CHECK',
        'name' => 'Client Database Check',
    ]);

    expect(fn () => DB::table('locations')->insert([
        'client_id' => $client->id,
        'name' => 'Office with Client',
        'type' => 'office',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]))->toThrow(QueryException::class);

    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Valid Site for Project Check',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    expect(fn () => DB::table('projects')->insert([
        'client_id' => $client->id,
        'code' => 'PRJ-INVALID-STATUS',
        'name' => 'Project with invalid status',
        'location_id' => $site->id,
        'status' => 'archived',
    ]))->toThrow(QueryException::class);
});

it('renders office before the client directory with independent pagination and client site aggregates', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-AGGREGATE',
        'name' => 'Client Aggregate',
        'phone' => '0411000000',
        'address' => 'Makassar',
    ]);
    $activeSite = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Aggregate Aktif',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Aggregate Nonaktif',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => false,
    ]);
    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-AGGREGATE',
        'name' => 'Project Aggregate',
        'project_type' => ProjectType::Service,
        'location_id' => $activeSite->id,
        'status' => ProjectStatus::Pending,
    ]);

    foreach (range(1, 21) as $index) {
        Client::query()->create([
            'code' => 'CL-PAGE-'.$index,
            'name' => 'Client Pagination '.$index,
        ]);
    }

    foreach (range(1, 12) as $index) {
        Location::query()->create([
            'client_id' => null,
            'name' => 'Office Pagination '.$index,
            'type' => 'office',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);
    }

    $response = $this->actingAs($admin)
        ->get(route('admin.klien.index', ['page' => 2, 'office_page' => 2]))
        ->assertOk()
        ->assertSee('id="client-directory"', false)
        ->assertSee('Client Pagination 9');

    $this->actingAs($admin)
        ->get(route('admin.klien.index', ['tab' => 'office', 'page' => 2, 'office_page' => 2]))
        ->assertOk()
        ->assertSee('id="office-internal"', false)
        ->assertSee('Office Pagination 9');

    $officePaginator = $response->viewData('offices');
    $clientPaginator = $response->viewData('clients');

    parse_str(parse_url($officePaginator->url(1), PHP_URL_QUERY) ?? '', $officeQuery);
    parse_str(parse_url($clientPaginator->url(1), PHP_URL_QUERY) ?? '', $clientQuery);

    expect($officePaginator->getPageName())->toBe('office_page')
        ->and($officePaginator->currentPage())->toBe(2)
        ->and($officeQuery['office_page'])->toBe('1')
        ->and($officeQuery['page'])->toBe('2')
        ->and($clientPaginator->getPageName())->toBe('page')
        ->and($clientPaginator->currentPage())->toBe(2)
        ->and($clientQuery['page'])->toBe('1')
        ->and($clientQuery['office_page'])->toBe('2');

    $this->actingAs($admin)
        ->get(route('admin.klien.index', ['q' => 'Site Aggregate Aktif']))
        ->assertOk()
        ->assertSee('Client Aggregate')
        ->assertSee('1 aktif')
        ->assertSee('1 nonaktif')
        ->assertDontSee('Office Pagination 1');
});

it('locks location owner and type controls when project history exists', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create(['code' => 'CL-LOCK-PROJECT', 'name' => 'Client Lock Project']);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site With Project History',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-LOCK-PROJECT',
        'name' => 'Project History Lock',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $site))
        ->assertOk()
        ->assertSee('Pemilik dan jenis lokasi dikunci')
        ->assertSee('name="client_id" value="'.$client->id.'"', false)
        ->assertSee('name="type" value="site"', false);

    expect(substr_count($response->getContent(), 'name="type"'))->toBe(1);
});

it('locks location owner and type controls when attendance history exists without projects', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create(['code' => 'CL-LOCK-ATTENDANCE', 'name' => 'Client Lock Attendance']);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site With Attendance History',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $employee = Employee::query()->create(['user_id' => User::factory()->create()->id]);
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'location_id' => $site->id,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $site))
        ->assertOk()
        ->assertSee('Pemilik dan jenis lokasi dikunci')
        ->assertSee('name="client_id" value="'.$client->id.'"', false)
        ->assertSee('name="type" value="site"', false);

    expect(substr_count($response->getContent(), 'name="type"'))->toBe(1);
});

it('keeps client create streamlined without address fields while keeping simple address textarea on edit', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-MAPS-ADDRESS',
        'name' => 'Client Maps Address',
        'address' => 'Jl. Contoh, Makassar',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.klien.create'))
        ->assertOk()
        ->assertSee('name="code"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="phone"', false)
        ->assertDontSee('name="address"', false)
        ->assertDontSee('name="google_maps_url"', false)
        ->assertDontSee('name="latitude"', false)
        ->assertDontSee('name="longitude"', false)
        ->assertDontSee('locationAddressPicker', false);

    $this->actingAs($admin)
        ->get(route('admin.klien.edit', $client))
        ->assertOk()
        ->assertSee('name="address"', false)
        ->assertSee('Jl. Contoh, Makassar')
        ->assertDontSee('name="google_maps_url"', false)
        ->assertDontSee('name="latitude"', false)
        ->assertDontSee('name="longitude"', false)
        ->assertDontSee('locationAddressPicker', false);
});

it('prevents changing location owner or type after project history exists', function () {
    $client = Client::query()->create(['code' => 'CL-PROJECT-HISTORY', 'name' => 'Client Project History']);
    $otherClient = Client::query()->create(['code' => 'CL-PROJECT-HISTORY-OTHER', 'name' => 'Client Other']);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Project History',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-OWNER-LOCK',
        'name' => 'Project Owner Lock',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);

    expect(fn () => $site->update(['client_id' => $otherClient->id]))
        ->toThrow(ValidationException::class);
    expect(fn () => $site->update(['type' => 'office', 'client_id' => null]))
        ->toThrow(ValidationException::class);

    expect($site->fresh()->client_id)->toBe($client->id)
        ->and($site->fresh()->type)->toBe(LocationType::Site);
});

it('shows an actionable empty state for a client without sites', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create(['code' => 'CL-EMPTY-SITES', 'name' => 'Client Without Sites']);

    $this->actingAs($admin)
        ->get(route('admin.klien.show', $client))
        ->assertOk()
        ->assertSee('Client ini belum memiliki Site.')
        ->assertSee(route('admin.lokasi.create', ['client_id' => $client->id]), false)
        ->assertSee('Tambah Site');
});

it('limits client site project previews to three and links to the filtered project list', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create(['code' => 'CL-PROJECT-PREVIEW', 'name' => 'Client Project Preview']);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Project Preview',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    foreach (['A', 'B', 'C', 'D'] as $suffix) {
        Project::query()->create([
            'client_id' => $client->id,
            'code' => 'PRJ-PREVIEW-'.$suffix,
            'name' => 'Project Preview '.$suffix,
            'project_type' => ProjectType::Service,
            'location_id' => $site->id,
            'status' => ProjectStatus::Pending,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.klien.show', $client))
        ->assertOk()
        ->assertSee('Project Preview A')
        ->assertSee('Project Preview B')
        ->assertSee('Project Preview C')
        ->assertDontSee('Project Preview D')
        ->assertSee('Lihat semua Project')
        ->assertSee('client_id='.$client->id)
        ->assertSee('location_id='.$site->id);
});

it('renders the client search directly on the page as one responsive Admin filter form', function () {
    $admin = clientLocationAdminUser();
    Employee::query()->create(['user_id' => $admin->id]);

    $html = $this->actingAs($admin)
        ->get(route('admin.klien.index', ['q' => 'Client UI']))
        ->assertOk()
        ->assertDontSee('x-bind:aria-modal=', false)
        ->assertDontSee('x-trap.noscroll=', false)
        ->assertSee('data-test="employee-mobile-dock"', false)
        ->assertSee('pb-28 lg:pb-0', false)
        ->assertSee('pb-[env(safe-area-inset-bottom,0px)] lg:pb-0', false)
        ->assertSee('name="q"', false)
        ->assertSee('value="Client UI"', false)
        ->getContent();

    expect(substr_count($html, 'name="q"'))->toBe(1)
        ->and($html)->toContain('grid-cols-[minmax(0,1fr)_auto]');
});

it('renders the refined responsive office and client directory presentation', function () {
    $admin = clientLocationAdminUser();
    $longAddress = 'Jl. Poros Pattallassang - Pallantikang, Dusun Sangingang-Sangingang, No. 7, RT.02/RW.01, Pattallassang, Kecamatan Pattallassang, Kabupaten Gowa, Sulawesi Selatan 92172';
    $office = Location::query()->create([
        'client_id' => null,
        'name' => 'Kantor Internal Refinement',
        'type' => 'office',
        'address' => $longAddress,
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $client = Client::query()->create([
        'code' => 'CL-REFINE',
        'name' => 'Client Refinement',
        'phone' => '087842136202',
        'address' => 'Alamat Client Refinement',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.klien.index'))
        ->assertOk()
        ->assertSee('table-fixed', false)
        ->assertSee('line-clamp-2', false)
        ->assertSee('Client Refinement')
        ->assertSee('Site')
        ->assertSee('Project')
        ->assertSee(route('admin.klien.edit', $client), false)
        ->assertSee(route('admin.klien.show', $client), false)
        ->assertDontSee('aria-label="Navigasi halaman"', false)
        ->assertSee('min-w-0 shrink-0', false);

    $this->actingAs($admin)
        ->get(route('admin.klien.index', ['tab' => 'office']))
        ->assertOk()
        ->assertSee('table-fixed', false)
        ->assertSee('line-clamp-2', false)
        ->assertSee('line-clamp-3', false)
        ->assertSee($longAddress)
        ->assertSee('Kantor Internal Refinement')
        ->assertSee(route('admin.lokasi.edit', $office), false)
        ->assertDontSee('aria-label="Navigasi halaman"', false)
        ->assertSee('min-w-0 shrink-0', false);
});

it('renders office and client pagination only when each directory spans multiple pages', function () {
    $admin = clientLocationAdminUser();

    foreach (range(1, 21) as $index) {
        Location::query()->create([
            'client_id' => null,
            'name' => "Office Pagination Visibility {$index}",
            'type' => 'office',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);

        Client::query()->create([
            'code' => "CL-PAGE-{$index}",
            'name' => "Client Pagination Visibility {$index}",
        ]);
    }

    $clientResponse = $this->actingAs($admin)
        ->get(route('admin.klien.index'))
        ->assertOk()
        ->assertSee('Client Pagination Visibility 1')
        ->assertSee('aria-label="Navigasi halaman"', false);

    expect($clientResponse->getContent())
        ->toContain('page=');

    $officeResponse = $this->actingAs($admin)
        ->get(route('admin.klien.index', ['tab' => 'office']))
        ->assertOk()
        ->assertSee('Office Pagination Visibility 1')
        ->assertSee('aria-label="Navigasi halaman"', false);

    expect($officeResponse->getContent())
        ->toContain('office_page=');
});

it('renders client create and edit forms with clear layout and edit summary context', function () {
    $admin = clientLocationAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-FORM-CTX',
        'name' => 'Client Konteks Form',
        'phone' => '0411-555123',
        'address' => 'Jl. Jenderal Sudirman No. 1, Makassar',
    ]);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Konteks Form',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-FORM-CTX',
        'name' => 'Project Konteks Form',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.klien.create'))
        ->assertOk()
        ->assertSee('sm:grid-cols-3', false)
        ->assertSee('type="tel"', false)
        ->assertSee('pb-[env(safe-area-inset-bottom,0px)] lg:pb-0', false)
        ->assertSee('Simpan Client')
        ->assertSee('Nomor telepon (opsional)');

    $this->actingAs($admin)
        ->get(route('admin.klien.edit', $client))
        ->assertOk()
        ->assertSee('Client yang sedang diubah')
        ->assertSee('CL-FORM-CTX')
        ->assertSee('1 Site')
        ->assertSee('1 Project')
        ->assertSee('Perubahan kode atau nama otomatis berlaku pada Site dan Project yang terhubung.')
        ->assertSee('Simpan Perubahan');
});

it('normalizes client payload and enforces Indonesian validation messages', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->post(route('admin.klien.store'), [
            'code' => '  cl-norm-01  ',
            'name' => "  PT   Sanmal   Normalisasi \n",
            'phone' => '   ',
            'address' => '   ',
        ])
        ->assertRedirect();

    $client = Client::query()->where('code', 'CL-NORM-01')->firstOrFail();

    expect($client->code)->toBe('CL-NORM-01')
        ->and($client->name)->toBe('PT Sanmal Normalisasi')
        ->and($client->phone)->toBeNull()
        ->and($client->address)->toBeNull();

    $this->actingAs($admin)
        ->from(route('admin.klien.create'))
        ->post(route('admin.klien.store'), [
            'code' => 'cl-norm-01',
            'name' => 'Duplikat Beda Huruf',
            'phone' => 'invalid-abc',
        ])
        ->assertRedirect(route('admin.klien.create'))
        ->assertSessionHasErrors([
            'code' => 'Kode client sudah digunakan oleh client lain.',
            'phone' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, tanda kurung, atau tanda hubung.',
        ]);

    $this->actingAs($admin)
        ->from(route('admin.klien.edit', $client))
        ->put(route('admin.klien.update', $client), [
            'code' => '',
            'name' => '',
        ])
        ->assertRedirect(route('admin.klien.edit', $client))
        ->assertSessionHasErrors([
            'code' => 'Kode client wajib diisi.',
            'name' => 'Nama client wajib diisi.',
        ]);

    $this->actingAs($admin)
        ->put(route('admin.klien.update', $client), [
            'code' => ' cl-norm-01 ',
            'name' => '  PT Sanmal Diperbarui  ',
            'phone' => ' +62 411-555-0100 ',
            'address' => ' Makassar ',
        ])
        ->assertRedirect(route('admin.klien.show', $client));

    expect($client->fresh()->name)->toBe('PT Sanmal Diperbarui')
        ->and($client->fresh()->phone)->toBe('+62 411-555-0100')
        ->and($client->fresh()->address)->toBe('Makassar');
});

it('shows empty state action on client detail when no site exists and displays primary site maps link on client index', function () {
    $admin = clientLocationAdminUser();

    $this->actingAs($admin)
        ->post(route('admin.klien.store'), [
            'code' => 'CL-SITE-LINK',
            'name' => 'Client Site Link',
            'phone' => '0411-5550100',
        ])
        ->assertRedirect();

    $client = Client::query()->where('code', 'CL-SITE-LINK')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.klien.show', $client))
        ->assertOk()
        ->assertSee('Client ini belum memiliki Site.')
        ->assertSee(route('admin.lokasi.create', ['client_id' => $client->id]), false);

    Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Utama Makassar',
        'type' => 'site',
        'address' => 'Jl. Perintis Kemerdekaan, Makassar',
        'latitude' => '-5.1476650',
        'longitude' => '119.4327320',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.klien.index'))
        ->assertOk()
        ->assertSee('Site Utama Makassar:')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-5.147665%2C119.432732', false);

    $this->actingAs($admin)
        ->get(route('admin.klien.show', $client))
        ->assertOk()
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-5.147665%2C119.432732', false)
        ->assertSee('Salin Link')
        ->assertSee('data-copy-maps-url=', false);
});
