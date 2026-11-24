<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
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

        $status = $request->string('status')->toString() ?? null;
        $from = $request->string('from')->toString() ?? null;
        $to = $request->string('to')->toString() ?? null;
        $leaveTypeId = $request->integer('leave_type_id');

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
        ]);
    }

    private function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user?->isAdmin() || $user?->isSuperadmin(), 403);
    }

    private function loadPermohonan(?string $status, ?string $from, ?string $to, ?int $leaveTypeId, array &$metrics, &$items): void
    {
        $query = LeaveRequest::query()->with(['employee.user', 'leaveType', 'decidedBy']);

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($from !== null && $from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }

        if ($to !== null && $to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }

        if ($leaveTypeId !== null) {
            $query->where('leave_type_id', $leaveTypeId);
        }

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending_global' => LeaveRequest::query()->where('status', 'pending')->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $items = $query->latest()->paginate(20)->withQueryString();
    }

    private function loadLembur(?string $status, ?string $from, ?string $to, array &$metrics, &$items): void
    {
        $query = OvertimeRequest::query()->with(['employee.user', 'decidedBy']);

        if ($status !== null) {
            $query->where('approval_status', $status);
        }

        if ($from !== null && $from !== '') {
            $query->whereDate('start_date', '>=', $from);
        }

        if ($to !== null && $to !== '') {
            $query->whereDate('end_date', '<=', $to);
        }

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('approval_status, count(*) as aggregate')
            ->groupBy('approval_status')
            ->pluck('aggregate', 'approval_status');

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending_global' => OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $items = $query->latest()->paginate(20)->withQueryString();
    }

    private function loadKoreksiAbsensi(?string $status, array &$metrics, &$items): void
    {
        $query = AttendanceCorrection::query()->with(['employee.user', 'reviewedBy']);

        if ($status !== null) {
            $query->where('status', $status);
        }

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending_global' => AttendanceCorrection::query()->where('status', 'pending')->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $items = $query->latest()->paginate(20)->withQueryString();
    }

    private function loadResetPassword(array &$metrics, &$items): void
    {
        $actor = auth()->user();
        $query = PasswordResetRequest::query()
            ->when($actor?->isAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', UserRole::Employee->value)))
            ->with(['user.employee', 'reviewer']);

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending_global' => PasswordResetRequest::query()->where('status', 'pending')->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        $items = $query->latest()->paginate(20);
    }
}
