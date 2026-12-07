<?php

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Livewire\Employee\AttendancePage;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use Livewire\Livewire;

test('attendance page renders native livewire week calendar without flatpickr prototype', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    $response = $this->get(route('absensi'));
    $response->assertOk();
    $response->assertDontSee('attendance-date-picker__prototype', false);
    $response->assertDontSee('useFlatpickrPrototype', false);
    $response->assertSee('data-calendar-month-trigger', false);
});

test('employee attendance page shows project and office Google Maps links for directions', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    Employee::create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    $office = Location::query()->create([
        'client_id' => null,
        'name' => 'Kantor Pusat SanMal',
        'type' => 'office',
        'address' => 'Jl. Urip Sumoharjo, Makassar',
        'latitude' => '-5.143100',
        'longitude' => '119.423400',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $client = Client::query()->create([
        'code' => 'CL-EMP-MAPS',
        'name' => 'Client Lapangan Maps',
    ]);
    $site = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Dengan Maps',
        'type' => 'site',
        'address' => 'Jl. Ahmad Yani, Makassar',
        'google_maps_url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);
    $project = Project::query()->create([
        'client_id' => $client->id,
        'code' => 'PRJ-EMP-MAPS',
        'name' => 'Proyek Lapangan Maps',
        'project_type' => ProjectType::Service,
        'location_id' => $site->id,
        'status' => ProjectStatus::Active,
    ]);

    Livewire::actingAs($user)
        ->test(AttendancePage::class)
        ->assertSee($office->name)
        ->assertSee('Jl. Urip Sumoharjo, Makassar')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=-5.143100%2C119.423400', false)
        ->set('workType', 'onsite')
        ->set('projectId', $project->id)
        ->assertSee('Site Dengan Maps')
        ->assertSee('Jl. Ahmad Yani, Makassar')
        ->assertSee('https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA', false);
});
