<?php

use App\Actions\Attendance\RecordAttendance;
use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Employee\AttendancePage;
use App\Models\Employee;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Support\Attendance\AttendanceSelfie;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function masterRemovalUser(UserRole $role, bool $withEmployee = true): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    if ($withEmployee) {
        Employee::query()->create([
            'user_id' => $user->id,
            'joined_at' => now()->toDateString(),
        ]);
    }

    return $user->fresh();
}

test('client, location, and project routes return 404 and are absent from sidebar', function () {
    $admin = masterRemovalUser(UserRole::Admin, withEmployee: false);

    $this->actingAs($admin)->get('/admin/klien')->assertNotFound();
    $this->actingAs($admin)->get('/admin/lokasi')->assertNotFound();
    $this->actingAs($admin)->get('/admin/proyek')->assertNotFound();
    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Klien & Lokasi')
        ->assertDontSee('Klien')
        ->assertDontSee('Proyek');
});

test('employee can clock in for office or onsite without location or project', function () {
    Storage::fake(AttendanceSelfie::DISK);

    expect(WorkType::Office->label())->toBe('Kantor')
        ->and(WorkType::Onsite->label())->toBe('Onsite')
        ->and(Schema::hasTable('clients'))->toBeFalse()
        ->and(Schema::hasTable('locations'))->toBeFalse()
        ->and(Schema::hasTable('projects'))->toBeFalse()
        ->and(method_exists(AttendanceSessionQuery::class, 'availableProjects'))->toBeFalse()
        ->and(method_exists(AttendanceSessionQuery::class, 'officeLocations'))->toBeFalse();

    foreach (['location_id', 'project_id', 'client_code_snapshot', 'client_name_snapshot', 'project_code_snapshot', 'project_name_snapshot', 'location_name_snapshot', 'snapshot_source'] as $column) {
        expect(Schema::hasColumn('attendance_records', $column))->toBeFalse();
    }

    foreach (['location_id', 'project_id', 'attachment_path', 'decision_seen_at'] as $column) {
        expect(Schema::hasColumn('attendance_corrections', $column))->toBeFalse();
    }

    $officeEmployee = masterRemovalUser(UserRole::Employee);
    $onsiteEmployee = masterRemovalUser(UserRole::Employee);

    $officeRecord = app(RecordAttendance::class)->handle(
        employee: $officeEmployee->employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 10.0,
        selfie: UploadedFile::fake()->image('office.jpg'),
        addressSnapshot: 'Jl. Kantor Pusat',
    );

    expect($officeRecord->work_type)->toBe(WorkType::Office);

    Livewire::actingAs($onsiteEmployee)
        ->test(AttendancePage::class)
        ->set('workType', 'onsite')
        ->set('latitude', -5.2000)
        ->set('longitude', 119.4500)
        ->set('accuracy', 12.0)
        ->set('addressSnapshot', 'Lokasi Onsite Klien')
        ->set('selfie', UploadedFile::fake()->image('onsite.jpg'))
        ->call('submit', 'clock_in')
        ->assertHasNoErrors();

    $onsiteRecord = $onsiteEmployee->employee->attendanceRecords()->first();
    expect($onsiteRecord)->not->toBeNull()
        ->and($onsiteRecord->work_type)->toBe(WorkType::Onsite);

    $filterData = new AttendanceFilterData(
        from: '2026-11-01',
        to: '2026-11-30',
        employeeId: 1,
        search: 'Budi',
        attendanceType: 'clock_in',
        workType: 'onsite',
    );
    expect($filterData->workType)->toBe('onsite');
});
