<?php

use App\Enums\UserRole;
use App\Livewire\Employee\LeaveRequestsList;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function requestCenterUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return $user;
}

function requestCenterEmployee(User $user): Employee
{
    return Employee::create(['user_id' => $user->id]);
}

it('shows a unified request center with filters limited to the signed-in employee', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);
    $other = requestCenterEmployee(requestCenterUser(UserRole::Employee));
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'reason' => 'Keperluan keluarga.',
        'status' => 'pending',
    ]);
    $other->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'reason' => 'Rahasia pegawai lain.',
        'status' => 'pending',
    ]);

    $this->actingAs($user)->get(route('permohonan.index', [
        'q' => 'Keperluan keluarga',
        'type' => 'izin',
        'status' => 'pending',
        'from' => '2026-11-02',
        'to' => '2026-11-03',
    ]))
        ->assertOk()
        ->assertSee('Permohonan')
        ->assertSee('Keperluan keluarga.')
        ->assertDontSee('Rahasia pegawai lain.')
        ->assertSee('Terapkan filter')
        ->assertSee('name="q"', false)
        ->assertSee('value="Keperluan keluarga"', false)
        ->assertSee('name="type"', false)
        ->assertSee('name="status"', false)
        ->assertSee('name="from"', false)
        ->assertSee('value="2026-11-02"', false)
        ->assertSee('name="to"', false)
        ->assertSee('value="2026-11-03"', false);
});

it('exports filtered rows as a focused single-sheet XLSX without formulas', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'reason' => '=HYPERLINK("https://example.com","click")',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($user)->get(route('permohonan.export', ['status' => 'pending']));

    $xlsx = xlsxContents($response);

    expect($response->headers->get('content-disposition'))->toContain('.xlsx')
        ->and($xlsx['sheets'])->toBe(['PermohonanSaya'])
        ->and($xlsx['xml'])->not->toMatch('/<f[ >]/')
        ->and($xlsx['text'])->toContain("'=HYPERLINK");
});

it('paginates request center results without paginator contract errors', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);
    $type = LeaveType::create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    foreach (range(1, 31) as $number) {
        $request = $employee->leaveRequests()->create([
            'leave_type_id' => $type->id,
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-03',
            'reason' => 'Permohonan keluarga nomor '.$number,
            'status' => 'pending',
        ]);

        // Use distinct timestamps so the expected page is deterministic.
        $timestamp = now()->subSeconds(31 - $number);
        $request->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->saveQuietly();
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

    $component = Livewire::actingAs($user)
        ->test(LeaveRequestsList::class, ['filters' => $filters])
        ->call('setPage', 2);

    $requests = $component->requests;

    expect($requests->currentPage())->toBe(2)
        ->and($requests->lastPage())->toBe(2)
        ->and($requests->perPage())->toBe(30)
        ->and($requests->count())->toBe(1)
        ->and($requests->url(2))->toContain('page=2');

    $component->assertSee('Permohonan keluarga nomor 1')
        ->assertDontSee('Permohonan keluarga nomor 31');
});

it('validates an inverted date range on the request center', function () {
    $user = requestCenterUser(UserRole::Employee);
    requestCenterEmployee($user);

    $this->actingAs($user)->get(route('permohonan.index', [
        'from' => '2026-11-10',
        'to' => '2026-11-01',
    ]))->assertSessionHasErrors('to');
});

it('renders the request center UI foundation elements, filter disclosure, and status toolbar', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);
    $type = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti Tahunan', 'is_active' => true]);

    $startDate = now(config('sanmal.reporting_timezone'))->startOfMonth()->addDays(10);

    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => $startDate->toDateString(),
        'end_date' => $startDate->copy()->addDays(2)->toDateString(),
        'reason' => 'Liburan akhir tahun.',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($user)->get(route('permohonan.index', [
        'status' => 'pending',
    ]));

    $response->assertOk()
        ->assertSee('aria-controls="leave-request-filter-panel"', false)
        ->assertSee('id="leave-request-filter-panel"', false)
        ->assertSee('Filter permohonan')
        ->assertSee('bg-sanmal-surface-card', false)
        ->assertSee('Cuti Tahunan')
        ->assertSee('Liburan akhir tahun.')
        ->assertSee(route('permohonan.create'))
        ->assertSee('data-status-count="pending"', false)
        ->assertSee('aria-label="Ringkasan permohonan"', false)
        ->assertSee('id="employee-request-detail-dialog"', false)
        ->assertSee('id="employee-request-cancel-dialog"', false)
        ->assertDontSee('window.confirm')
        ->assertSee('Batalkan permohonan');
});

it('allows employees to download only their own leave request attachment', function () {
    Storage::fake('local');

    $owner = requestCenterUser(UserRole::Employee);
    $ownerEmp = requestCenterEmployee($owner);
    $other = requestCenterUser(UserRole::Employee);
    requestCenterEmployee($other);

    $type = LeaveType::create(['code' => 'sak', 'name' => 'Sakit', 'is_active' => true]);
    $path = 'leave-attachments/surat-dokter.pdf';
    Storage::disk('local')->put($path, 'pdf-content');

    $leaveRequest = $ownerEmp->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-15',
        'end_date' => '2026-11-16',
        'reason' => 'Sakit demam',
        'attachment_path' => $path,
        'status' => 'pending',
    ]);

    $this->actingAs($owner)
        ->get(route('permohonan.attachment', $leaveRequest))
        ->assertOk()
        ->assertHeader('content-disposition');

    $this->actingAs($other)
        ->get(route('permohonan.attachment', $leaveRequest))
        ->assertNotFound();
});

it('maps leave type codes like CTH and SAK to cuti and sakit categories when filtering', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);

    $cuti = LeaveType::create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    $sakit = LeaveType::create(['code' => 'SAK', 'name' => 'Sakit', 'is_active' => true]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $cuti->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-11',
        'reason' => 'Cuti keluarga',
        'status' => 'pending',
    ]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $sakit->id,
        'start_date' => '2026-11-12',
        'end_date' => '2026-11-12',
        'reason' => 'Istirahat sakit',
        'status' => 'pending',
    ]);

    $this->actingAs($user)
        ->get(route('permohonan.index', ['type' => 'cuti', 'from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->assertSee('Cuti keluarga')
        ->assertDontSee('Istirahat sakit');
});

it('redirects future-month leave submissions to their month range and shows end-of-month requests by default', function () {
    $user = requestCenterUser(UserRole::Employee);
    $employee = requestCenterEmployee($user);
    $type = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);

    $endOfMonth = now(config('sanmal.reporting_timezone'))->copy()->endOfMonth()->toDateString();
    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => $endOfMonth,
        'end_date' => $endOfMonth,
        'reason' => 'Cuti akhir bulan ini',
        'status' => 'pending',
    ]);

    $this->actingAs($user)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertSee('Cuti akhir bulan ini');

    $nextMonthStart = now(config('sanmal.reporting_timezone'))->copy()->addMonth()->startOfMonth()->addDays(2);
    $nextMonthEnd = $nextMonthStart->copy()->addDay();

    Storage::fake('local');

    $response = $this->actingAs($user)->post(route('permohonan.store'), [
        'leave_type_id' => $type->id,
        'start_date' => $nextMonthStart->toDateString(),
        'end_date' => $nextMonthEnd->toDateString(),
        'reason' => 'Cuti bulan depan',
        'attachment' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
    ]);

    $response->assertRedirect(route('permohonan.index', [
        'from' => $nextMonthStart->copy()->startOfMonth()->toDateString(),
        'to' => $nextMonthEnd->copy()->endOfMonth()->toDateString(),
    ]));
});
