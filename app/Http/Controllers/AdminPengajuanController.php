<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Support\Reporting\ExportRangeOptions;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPengajuanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAdmin();

        $tab = $request->string('tab')->toString() ?? 'permohonan';
        $validTabs = ['permohonan', 'lembur', 'koreksi-absensi', 'reset-password'];
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'permohonan';
        }

        $status = $request->string('status')->toString();
        $from = $request->string('from')->toString();
        $to = $request->string('to')->toString();
        $leaveTypeId = $request->filled('leave_type_id') ? $request->integer('leave_type_id') : null;

        $metrics = [];
        $items = null;

        match ($tab) {
            'permohonan' => $this->loadPermohonan($status, $from, $to, $leaveTypeId, $metrics, $items),
            'lembur' => $this->loadLembur($status, $from, $to, $metrics, $items),
            'koreksi-absensi' => $this->loadKoreksiAbsensi($status, $metrics, $items),
            'reset-password' => $this->loadResetPassword($metrics, $items),
        };

        $leaveTypes = LeaveType::query()->where('is_active', true)->orderBy('name')->get();

        return view('pages::admin.pengajuan.index', [
            'tab' => $tab,
            'status' => $status,
            'from' => $from,
            'to' => $to,
            'leave_type_id' => $leaveTypeId,
            'leaveTypes' => $leaveTypes,
            'metrics' => $metrics,
            'items' => $items,
            'exportOptions' => ExportRangeOptions::make('admin.pengajuan.export', [
                'type' => $tab,
                'status' => $status,
                'from' => $from,
                'to' => $to,
                'leave_type_id' => $leaveTypeId,
            ]),
        ]);
    }

    private function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user?->isAdmin() || $user?->isSuperadmin(), 403);
    }

    private function loadPermohonan(string $status, string $from, string $to, ?int $leaveTypeId, array &$metrics, &$items): void
    {
        $query = LeaveRequest::query()->latest();
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }
        if ($leaveTypeId !== null) {
            $query->where('leave_type_id', $leaveTypeId);
        }
        $items = $query->paginate(20);
        $metrics = [
            'total' => $items->total(),
            'pending_global' => LeaveRequest::query()->where('status', 'pending')->count(),
            'pending' => (int) LeaveRequest::query()->where('status', 'pending')->count(),
            'approved' => (int) LeaveRequest::query()->where('status', 'approved')->count(),
            'rejected' => (int) LeaveRequest::query()->where('status', 'rejected')->count(),
        ];
    }

    private function loadLembur(string $status, string $from, string $to, array &$metrics, &$items): void
    {
        $query = OvertimeRequest::query()->latest();
        if ($status !== '') {
            $query->where('approval_status', $status);
        }
        if ($from !== '') {
            $query->whereDate('start_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('end_date', '<=', $to);
        }
        $items = $query->paginate(20);
        $metrics = [
            'total' => $items->total(),
            'pending_global' => OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'pending' => (int) OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'approved' => (int) OvertimeRequest::query()->where('approval_status', 'approved')->count(),
            'rejected' => (int) OvertimeRequest::query()->where('approval_status', 'rejected')->count(),
        ];
    }

    private function loadKoreksiAbsensi(string $status, array &$metrics, &$items): void
    {
        $query = AttendanceCorrection::query()->latest();
        if ($status !== '') {
            $query->where('status', $status);
        }
        $items = $query->paginate(20);
        $metrics = [
            'total' => $items->total(),
            'pending_global' => AttendanceCorrection::query()->where('status', 'pending')->count(),
            'pending' => (int) AttendanceCorrection::query()->where('status', 'pending')->count(),
            'approved' => (int) AttendanceCorrection::query()->where('status', 'approved')->count(),
            'rejected' => (int) AttendanceCorrection::query()->where('status', 'rejected')->count(),
        ];
    }

    private function loadResetPassword(array &$metrics, &$items): void
    {
        $actor = auth()->user();
        $query = PasswordResetRequest::query()->latest()
            ->when($actor?->isAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', UserRole::Employee->value)));
        $items = $query->paginate(20);
        $metrics = [
            'total' => $items->total(),
            'pending_global' => PasswordResetRequest::query()->where('status', 'pending')->count(),
            'pending' => (int) PasswordResetRequest::query()->where('status', 'pending')->count(),
            'approved' => (int) PasswordResetRequest::query()->where('status', 'approved')->count(),
            'rejected' => (int) PasswordResetRequest::query()->where('status', 'rejected')->count(),
        ];
    }
}
