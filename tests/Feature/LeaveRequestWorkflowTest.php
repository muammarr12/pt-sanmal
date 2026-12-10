<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Livewire\Employee\LeaveRequestsList;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function createUserWithRole(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return $user;
}

function createEmployeeFor(User $user): Employee
{
    return Employee::create(['user_id' => $user->id]);
}

afterEach(function (): void {
    Carbon::setTestNow();
});

it('renders responsive admin leave-request cards and status quick filters', function () {
    $admin = createUserWithRole(UserRole::Admin);
    createEmployeeFor($admin);

    $employeeUser = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($employeeUser);
    $type = LeaveType::create(['code' => 'izin-ui', 'name' => 'Izin', 'is_active' => true]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-06',
        'end_date' => '2026-11-07',
        'reason' => 'Keperluan keluarga.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'permohonan']))
        ->assertOk()
        ->assertSee('Filter cepat status')
        ->assertSee('md:hidden', false)
        ->assertSee('hidden overflow-hidden md:block', false)
        ->assertSee('aria-labelledby="admin-pengajuan-table-caption"', false)
        ->assertSee('Daftar pengajuan')
        ->assertSee('Buka detail')
        ->assertSee('Menunggu');
});

it('shows accurate employee request status summaries for the complete filtered collection', function () {
    $user = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-ringkasan', 'name' => 'Izin', 'is_active' => true]);

    $statuses = [
        LeaveRequestStatus::Pending,
        LeaveRequestStatus::Approved,
        LeaveRequestStatus::Rejected,
        LeaveRequestStatus::Cancelled,
    ];

    for ($index = 0; $index < 32; $index++) {
        $employee->leaveRequests()->create([
            'leave_type_id' => $type->id,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'reason' => 'Permohonan untuk menguji ringkasan.',
            'status' => $statuses[$index % count($statuses)],
        ]);
    }

    $response = $this->actingAs($user)->get(route('permohonan.index', [
        'from' => '2026-11-01',
        'to' => '2026-11-30',
    ]));

    $response->assertOk()
        ->assertSee('data-status-count="total">32', false)
        ->assertSee('data-status-count="pending">8', false)
        ->assertSee('data-status-count="approved">8', false)
        ->assertSee('data-status-count="rejected">8', false)
        ->assertSee('md:block lg:hidden', false)
        ->assertDontSee('Filter cepat status');

    $filteredResponse = $this->actingAs($user)->get(route('permohonan.index', [
        'status' => 'pending',
        'from' => '2026-11-01',
        'to' => '2026-11-30',
    ]));

    $filteredResponse->assertOk()
        ->assertSee('data-status-count="total">8', false)
        ->assertSee('data-status-count="pending">8', false)
        ->assertSee('data-status-count="approved">0', false)
        ->assertSee('data-status-count="rejected">0', false);
});

it('sorts the employee request list through a Flux Livewire table and resets pagination', function () {
    $user = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-livewire-sort', 'name' => 'Izin', 'is_active' => true]);

    foreach (range(1, 31) as $number) {
        $employee->leaveRequests()->create([
            'leave_type_id' => $type->id,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'reason' => sprintf('Permohonan urutan %02d.', $number),
            'status' => LeaveRequestStatus::Pending,
        ]);
    }

    $filters = [
        'type' => '',
        'status' => '',
        'from' => '',
        'to' => '',
        'q' => '',
        'sort' => 'submitted',
        'direction' => 'desc',
    ];

    Livewire::actingAs($user)
        ->test(LeaveRequestsList::class, ['filters' => $filters])
        ->assertSee('Permohonan')
        ->assertSee('Tanggal pengajuan')
        ->assertSee('overflow-x-auto', false)
        ->assertDontSee('min-w-[76rem]', false)
        ->assertSee('wire:click="sort(\'reference\')"', false)
        ->call('setPage', 2)
        ->assertSet('paginators.page', 2)
        ->call('sort', 'reference')
        ->assertSet('sortBy', 'reference')
        ->assertSet('sortDirection', 'asc')
        ->assertSet('paginators.page', 1)
        ->assertSeeInOrder(['IZ-00001', 'IZ-00002']);
});

it('rejects invalid sort columns on the employee request Livewire table', function () {
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);

    Livewire::actingAs($user)
        ->test(LeaveRequestsList::class, ['filters' => [
            'type' => '',
            'status' => '',
            'from' => '',
            'to' => '',
            'q' => '',
            'sort' => 'submitted',
            'direction' => 'desc',
        ]])
        ->call('sort', 'employee_id')
        ->assertSet('sortBy', 'submitted')
        ->assertSet('sortDirection', 'desc');
});

it('limits leave request dates to thirty days, seven days back, and one year ahead', function () {
    Storage::fake('local');
    Carbon::setTestNow(Carbon::parse('2026-12-10 04:00:00', 'UTC'));
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-bounds', 'name' => 'Izin', 'is_active' => true]);
    $attachment = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');

    foreach ([
        ['2026-12-01', '2026-12-01'],
        ['2026-12-10', '2027-01-09'],
        ['2027-12-11', '2027-12-11'],
        ['2027-12-10', '2028-01-08'],
    ] as [$startDate, $endDate]) {
        $this->actingAs($user)->post(route('permohonan.store'), [
            'leave_type_id' => $type->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'reason' => 'Permohonan dengan periode yang perlu divalidasi.',
            'attachment' => $attachment,
        ])->assertSessionHasErrors();
    }

    expect($user->employee->leaveRequests()->count())->toBe(0);

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '2026-12-03',
        'end_date' => '2027-01-01',
        'reason' => 'Permohonan tepat pada rentang maksimum tiga puluh hari.',
        'attachment' => UploadedFile::fake()->create('batas.pdf', 100, 'application/pdf'),
    ])->assertRedirect(route('permohonan.index'));

    expect($user->employee->leaveRequests()->count())->toBe(1);
});

it('rejects leave request dates that are not in Y-m-d format', function () {
    Storage::fake('local');
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-format', 'name' => 'Izin', 'is_active' => true]);

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '10/12/2026',
        'end_date' => '2026-12-10',
        'reason' => 'Permohonan dengan format tanggal mulai tidak sesuai.',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('start_date');

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '2026-12-10',
        'end_date' => '10-12-2026',
        'reason' => 'Permohonan dengan format tanggal selesai tidak sesuai.',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('end_date');

    expect($user->employee->leaveRequests()->count())->toBe(0);
});

it('lets an employee submit a leave request for their own profile', function () {
    Storage::fake('local');
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);
    $today = now(config('sanmal.reporting_timezone'))->startOfDay();

    $response = $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => $today->toDateString(),
        'end_date' => $today->copy()->addDay()->toDateString(),
        'reason' => 'Keperluan keluarga.',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ]);

    $response->assertRedirect(route('permohonan.index'));
    $this->assertDatabaseHas('leave_requests', [
        'employee_id' => $user->employee->id,
        'leave_type_id' => $type->id,
        'status' => LeaveRequestStatus::Pending,
    ]);
});

it('turns an approved request into a daily status without creating clock events', function () {
    $employeeUser = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($employeeUser);
    $admin = createUserWithRole(UserRole::Admin);
    $type = LeaveType::create(['code' => 'sakit', 'name' => 'Sakit', 'is_active' => true]);

    $leaveRequest = $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-04',
        'end_date' => '2026-11-05',
        'reason' => 'Sedang sakit.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $this->actingAs($admin)->post(route('admin.permohonan.decide', $leaveRequest), [
        'decision' => 'approved',
        'decision_note' => 'Disetujui.',
    ])->assertRedirect(route('admin.permohonan.show', $leaveRequest));

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-11-04');

    expect($daily['status'])->toBe('sick')
        ->and($daily['needs_review'])->toBeFalse()
        ->and($daily['events'])->toBeEmpty();

    $this->assertDatabaseMissing('attendance_records', ['employee_id' => $employee->id]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'leave.approved',
        'auditable_type' => LeaveRequest::class,
        'auditable_id' => $leaveRequest->id,
    ]);
});

it('allows an administrator to correct a daily status when no attendance record exists and audits it', function () {
    $employeeUser = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($employeeUser);
    $admin = createUserWithRole(UserRole::Superadmin);

    $leaveType = LeaveType::create([
        'code' => 'sakit-koreksi',
        'name' => 'Sakit',
        'daily_status' => DailyAttendanceStatus::Sick,
        'is_active' => true,
    ]);
    $employee->leaveRequests()->create([
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-06',
        'end_date' => '2026-11-06',
        'reason' => 'Izin sakit dengan bukti dokter.',
        'attachment_path' => 'leave-attachments/sakit-2026-11-06.pdf',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-06',
        'status' => 'sick',
        'reason' => 'Admin mengonfirmasi pegawai sakit.',
    ])->assertRedirect(route('admin.rekap-harian', ['date' => '2026-11-06']));

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-11-06');

    expect($daily['status'])->toBe('sick')
        ->and($daily['needs_review'])->toBeFalse()
        ->and($daily['events'])->toBeEmpty();

    $this->assertDatabaseHas('daily_status_corrections', [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-06 00:00:00',
        'status' => 'sick',
        'created_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'attendance.daily_status_created',
        'auditable_type' => DailyStatusCorrection::class,
    ]);
});

it('rejects a second decision for a request that is no longer pending', function () {
    $employeeUser = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($employeeUser);
    $admin = createUserWithRole(UserRole::Admin);
    $type = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);
    $leaveRequest = $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-07',
        'end_date' => '2026-11-07',
        'reason' => 'Keperluan pribadi.',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $this->actingAs($admin)->post(route('admin.permohonan.decide', $leaveRequest), [
        'decision' => 'rejected',
    ])->assertStatus(422);
});

it('flags different approved leave types that overlap on the same day', function () {
    $employeeUser = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($employeeUser);
    $permission = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);
    $sick = LeaveType::create(['code' => 'sakit', 'name' => 'Sakit', 'is_active' => true]);

    foreach ([$permission, $sick] as $type) {
        $employee->leaveRequests()->create([
            'leave_type_id' => $type->id,
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-10',
            'reason' => 'Permohonan yang disetujui.',
            'status' => LeaveRequestStatus::Approved,
        ]);
    }

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-11-10');

    expect($daily['status'])->toBe('needs_review')
        ->and($daily['needs_review'])->toBeTrue()
        ->and($daily['reason'])->toContain('jenis status berbeda');
});

it('batches daily attendance status for multiple employees and date range efficiently', function () {
    $emp1 = createEmployeeFor(createUserWithRole(UserRole::Employee));
    $emp2 = createEmployeeFor(createUserWithRole(UserRole::Employee));
    $type = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);

    $emp1->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-15',
        'end_date' => '2026-11-16',
        'reason' => 'Cuti tahunan.',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $service = app(DailyAttendanceStatusService::class);
    $batch = $service->forEmployeesDateRange(collect([$emp1, $emp2]), '2026-11-15', '2026-11-16');

    expect($batch)->toHaveKeys([$emp1->id, $emp2->id])
        ->and($batch[$emp1->id]['2026-11-15']['status'])->toBe('leave')
        ->and($batch[$emp1->id]['2026-11-16']['status'])->toBe('leave')
        ->and($batch[$emp2->id]['2026-11-15']['status'])->toBe('no_record');
});

it('counts approved leave requests under leave status rather than no_record on admin rekap harian page', function () {
    $empUser = createUserWithRole(UserRole::Employee);
    $emp = createEmployeeFor($empUser);
    $admin = createUserWithRole(UserRole::Admin);
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    $today = now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString();
    $emp->update(['joined_at' => $today]);
    EmploymentPeriod::create([
        'employee_id' => $emp->id,
        'started_at' => $today,
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $emp->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => $today,
        'end_date' => $today,
        'reason' => 'Izin keperluan resmi.',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $component = Livewire::actingAs($admin)
        ->test('pages::admin.rekap-harian', ['date' => $today])
        ->assertOk()
        ->assertSee('Izin');

    expect($component->instance()->report['metrics']['no_record'])->toBe(0);
});

it('rejects overlapping leave requests while a previous request is pending or approved', function () {
    Storage::fake('local');
    $user = createUserWithRole(UserRole::Employee);
    $employee = createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    $pending = $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-12',
        'end_date' => '2026-11-14',
        'reason' => 'Permohonan pertama yang menunggu.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-14',
        'end_date' => '2026-11-15',
        'reason' => 'Permohonan yang bertumpang tindih.',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('start_date');

    $pending->update(['status' => LeaveRequestStatus::Cancelled]);
    $approved = $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-12',
        'end_date' => '2026-11-14',
        'reason' => 'Permohonan yang sudah disetujui.',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-13',
        'end_date' => '2026-11-15',
        'reason' => 'Permohonan setelah persetujuan sebelumnya.',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('start_date');

    expect($approved->fresh()->status)->toBe(LeaveRequestStatus::Approved);
});

it('accepts a leave attachment up to 1 MB and stores it on the local disk', function () {
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-bukti', 'name' => 'Izin', 'is_active' => true]);

    Storage::fake('local');
    Storage::fake('s3');
    config(['filesystems.default' => 's3']);

    $requestDate = now(config('sanmal.reporting_timezone'))->startOfMonth()->addDays(10)->toDateString();

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => $requestDate,
        'end_date' => $requestDate,
        'reason' => 'Keperluan keluarga dengan bukti pendukung.',
        'attachment' => UploadedFile::fake()->create('bukti.pdf', 1024, 'application/pdf'),
    ])->assertRedirect(route('permohonan.index'));

    $leaveRequest = LeaveRequest::query()->firstOrFail();

    expect($leaveRequest->attachment_path)->not->toBeNull();
    Storage::disk('local')->assertExists($leaveRequest->attachment_path);
    Storage::disk('s3')->assertMissing($leaveRequest->attachment_path);
});

it('rejects leave attachments larger than 1 MB', function () {
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => 'izin-besar', 'name' => 'Izin', 'is_active' => true]);

    Storage::fake('local');

    $this->actingAs($user)->from(route('permohonan.create'))->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-21',
        'end_date' => '2026-11-21',
        'reason' => 'Keperluan keluarga dengan bukti pendukung.',
        'attachment' => UploadedFile::fake()->create('bukti.pdf', 1025, 'application/pdf'),
    ])->assertRedirect(route('permohonan.create'))
        ->assertSessionHasErrors('attachment');

    expect(LeaveRequest::query()->count())->toBe(0);
});

it('requires an attachment for izin, sakit, and cuti leave requests', function (string $code, string $name, string $fileName, string $mimeType) {
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);
    $type = LeaveType::create(['code' => $code, 'name' => $name, 'is_active' => true]);

    Storage::fake('local');

    $requestDate = now(config('sanmal.reporting_timezone'))->startOfMonth()->addDays(12)->toDateString();

    $this->actingAs($user)->from(route('permohonan.create'))->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => $requestDate,
        'end_date' => $requestDate,
        'reason' => "Permohonan {$name} tanpa lampiran.",
    ])->assertRedirect(route('permohonan.create'))
        ->assertSessionHasErrors([
            'attachment' => 'Lampiran wajib diunggah.',
        ]);

    expect(LeaveRequest::query()->count())->toBe(0);

    $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => $requestDate,
        'end_date' => $requestDate,
        'reason' => "Permohonan {$name} dengan lampiran sah.",
        'attachment' => UploadedFile::fake()->create($fileName, 256, $mimeType),
    ])->assertRedirect(route('permohonan.index'));

    $leaveRequest = LeaveRequest::query()->firstOrFail();
    expect($leaveRequest->attachment_path)->not->toBeNull();
    Storage::disk('local')->assertExists($leaveRequest->attachment_path);
})->with([
    'izin with pdf' => ['izin', 'Izin', 'surat-izin.pdf', 'application/pdf'],
    'sakit with jpg' => ['sakit', 'Sakit', 'surat-sakit.jpg', 'image/jpeg'],
    'cuti with png' => ['cuti', 'Cuti', 'formulir-cuti.png', 'image/png'],
]);

it('renders the leave request attachment input as required on the create page', function () {
    $user = createUserWithRole(UserRole::Employee);
    createEmployeeFor($user);

    $response = $this->actingAs($user)
        ->get(route('permohonan.create'))
        ->assertOk()
        ->assertSee('Lampiran (wajib)')
        ->assertSee('Wajib untuk semua permohonan Izin, Sakit, atau Cuti. Format JPG, PNG, atau PDF. Ukuran maksimal 1 MB.');

    expect($response->getContent())->toMatch('/<input\b(?=[^>]*\bname="attachment")(?=[^>]*\brequired\b)[^>]*>/i');
});
