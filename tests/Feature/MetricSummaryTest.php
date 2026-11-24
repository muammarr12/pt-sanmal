<?php

use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;

function metricSummaryUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();
    Employee::query()->create(['user_id' => $user->id]);

    return $user;
}

/**
 * Membaca kartu metrik dalam satu section ringkasan menjadi peta label => nilai.
 *
 * @return array<string, string>
 */
function metricSummaryValues(string $html, string $sectionLabel): array
{
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    $cards = $xpath->query(
        '//section[@aria-label="'.addslashes($sectionLabel).'"]'.
        '//*[contains(concat(" ", normalize-space(@class), " "), " sanmal-metric ")]'
    );

    expect($cards)->not->toBeFalse();

    $values = [];

    foreach ($cards as $card) {
        $labelNode = $xpath->query(
            './/*[contains(concat(" ", normalize-space(@class), " "), " sanmal-metric-label ")]',
            $card
        )->item(0);
        $valueNode = $xpath->query(
            './/*[contains(concat(" ", normalize-space(@class), " "), " sanmal-metric-value ")]',
            $card
        )->item(0);

        if (! $labelNode instanceof DOMElement || ! $valueNode instanceof DOMElement) {
            continue;
        }

        $values[trim($labelNode->textContent)] = trim($valueNode->textContent);
    }

    return $values;
}

it('defaults the admin leave summary to the current month while keeping the pending card global', function () {
    $admin = metricSummaryUser(UserRole::Admin);
    $type = LeaveType::query()->create(['code' => 'cuti-metrik', 'name' => 'Cuti', 'is_active' => true]);
    $today = Carbon::now('Asia/Makassar')->toDateString();
    $nextMonth = Carbon::now('Asia/Makassar')->addMonth()->toDateString();

    LeaveRequest::query()->create([
        'employee_id' => $admin->employee->id,
        'leave_type_id' => $type->id,
        'start_date' => $today,
        'end_date' => $today,
        'reason' => 'Cuti bulan berjalan.',
        'status' => LeaveRequestStatus::Pending,
    ]);
    LeaveRequest::query()->create([
        'employee_id' => $admin->employee->id,
        'leave_type_id' => $type->id,
        'start_date' => $nextMonth,
        'end_date' => $nextMonth,
        'reason' => 'Cuti bulan berikutnya.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', ['tab' => 'permohonan']));

    $response->assertOk();

    $values = metricSummaryValues($response->getContent(), 'Ringkasan permohonan');

    expect($values['Total permohonan'])->toBe('1')
        ->and($values['Menunggu'])->toBe('2');

    $response->assertSee('Mengikuti filter dan periode yang dipilih')
        ->assertSee('Semua antrean, di luar filter dan periode')
        ->assertSee('Jumlah sesuai filter dan periode')
        ->assertSee('text-[11px] leading-4 text-sanmal-text-muted sm:text-xs', false);

    $filtered = $this->actingAs($admin)->get(route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'approved']));

    $filteredValues = metricSummaryValues($filtered->getContent(), 'Ringkasan permohonan');

    expect($filteredValues['Total permohonan'])->toBe('0')
        ->and($filteredValues['Menunggu'])->toBe('2');
});

it('applies the session date range to the admin overtime summary and pending card stays global', function () {
    $admin = metricSummaryUser(UserRole::Admin);
    $employee = $admin->employee;
    $today = Carbon::now('Asia/Makassar')->toDateString();
    $lastMonth = Carbon::now('Asia/Makassar')->subMonth()->toDateString();

    foreach ([[$today, 'Lembur minggu ini.'], [$lastMonth, 'Lembur bulan lalu.']] as [$sessionDate, $reason]) {
        OvertimeRequest::query()->create([
            'employee_id' => $employee->id,
            'session_date' => $sessionDate,
            'scheduled_start_at' => Carbon::parse($sessionDate),
            'reason' => $reason,
            'timezone' => 'Asia/Makassar',
            'state' => OvertimeState::Scheduled,
            'approval_status' => OvertimeApprovalStatus::Pending,
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', ['tab' => 'lembur']));

    $response->assertOk();

    $values = metricSummaryValues($response->getContent(), 'Ringkasan lembur');

    expect($values['Total lembur'])->toBe('1')
        ->and($values['Menunggu'])->toBe('2');

    $response->assertSee('Mengikuti filter dan periode yang dipilih')
        ->assertSee('Semua antrean, di luar filter dan periode')
        ->assertSee('Jumlah sesuai filter dan periode')
        ->assertSee('text-[11px] leading-4 text-sanmal-text-muted sm:text-xs', false);

    $explicitRange = $this->actingAs($admin)->get(route('admin.pengajuan', array_merge(['tab' => 'lembur'], [
        'from' => Carbon::now('Asia/Makassar')->startOfMonth()->subMonth()->toDateString(),
        'to' => Carbon::now('Asia/Makassar')->endOfMonth()->subMonth()->toDateString(),
    ])));

    $rangeValues = metricSummaryValues($explicitRange->getContent(), 'Ringkasan lembur');

    expect($rangeValues['Total lembur'])->toBe('1')
        ->and($rangeValues['Menunggu'])->toBe('2');
});

it('limits the employee request summary to the current month by default', function () {
    $user = metricSummaryUser(UserRole::Employee);
    $type = LeaveType::query()->create(['code' => 'izin-metrik', 'name' => 'Izin', 'is_active' => true]);
    $today = Carbon::now('Asia/Makassar')->toDateString();
    $nextMonth = Carbon::now('Asia/Makassar')->addMonth()->toDateString();

    foreach ([[$today, 'Izin bulan berjalan.'], [$nextMonth, 'Izin bulan berikutnya.']] as [$date, $reason]) {
        LeaveRequest::query()->create([
            'employee_id' => $user->employee->id,
            'leave_type_id' => $type->id,
            'start_date' => $date,
            'end_date' => $date,
            'reason' => $reason,
            'status' => LeaveRequestStatus::Pending,
        ]);
    }

    $this->actingAs($user)
        ->get(route('permohonan.index'))
        ->assertOk()
        ->assertSee('data-status-count="total">1', false)
        ->assertSee('data-status-count="pending">1', false);
});
