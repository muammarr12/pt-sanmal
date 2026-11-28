<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Support\Reporting\ExportRangeOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminPengajuan extends Component
{
    use WithPagination;

    private const VALID_TABS = ['permohonan', 'lembur', 'koreksi-absensi', 'reset-password'];

    private const SORTABLE_COLUMNS = ['employee_name', 'leave_type_id', 'start_date', 'created_at', 'status'];

    /** @var array<string, list<string>> */
    private const TAB_SORTABLE_COLUMNS = [
        'permohonan' => ['employee_name', 'leave_type_id', 'start_date', 'created_at', 'status'],
        'lembur' => ['employee_name', 'start_date', 'created_at', 'status'],
        'koreksi-absensi' => ['employee_name', 'leave_type_id', 'start_date', 'created_at', 'status'],
        'reset-password' => ['employee_name', 'created_at', 'status'],
    ];

    #[Url]
    public string $tab = 'permohonan';

    #[Url]
    public string $status = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public ?int $leave_type_id = null;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort_by = 'created_at';

    #[Url]
    public string $sort_direction = 'desc';

    // Draft filters (not URL-synced until applied)
    public string $draftStatus = '';

    public string $draftFrom = '';

    public string $draftTo = '';

    public ?int $draftLeaveTypeId = null;

    public function render(): View
    {
        return view('livewire.admin.pengajuan.index');
    }

    public function mount(): void
    {
        $this->authorizeAdmin();

        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'permohonan';
        }

        if (! in_array($this->sort_by, self::SORTABLE_COLUMNS, true) || ! $this->isColumnSortable($this->sort_by)) {
            $this->sort_by = 'created_at';
        }

        if (! in_array($this->sort_direction, ['asc', 'desc'], true)) {
            $this->sort_direction = 'desc';
        }

        $this->syncDraftFromApplied();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, self::VALID_TABS, true) ? $tab : 'permohonan';

        if (! $this->isColumnSortable($this->sort_by)) {
            $this->sort_by = 'created_at';
            $this->sort_direction = 'desc';
        }

        $this->resetPage();
        $this->syncDraftFromApplied();
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::VALID_TABS, true)) {
            $this->tab = 'permohonan';
        }

        if (! $this->isColumnSortable($this->sort_by)) {
            $this->sort_by = 'created_at';
            $this->sort_direction = 'desc';
        }

        $this->resetPage();
        $this->syncDraftFromApplied();
    }

    public function updatedStatus(): void
    {
        $this->draftStatus = $this->status;
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function updatedLeaveTypeId(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDraftStatus(): void
    {
        // Draft changes don't reset page until applied
    }

    public function updatedDraftFrom(): void {}

    public function updatedDraftTo(): void {}

    public function updatedDraftLeaveTypeId(): void {}

    public function applyFilters(): void
    {
        $this->status = $this->draftStatus;
        $this->from = $this->draftFrom;
        $this->to = $this->draftTo;
        $this->leave_type_id = $this->draftLeaveTypeId;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->status = '';
        $this->from = '';
        $this->to = '';
        $this->leave_type_id = null;
        $this->search = '';
        $this->draftStatus = '';
        $this->draftFrom = '';
        $this->draftTo = '';
        $this->draftLeaveTypeId = null;
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->draftStatus = $status;
        $this->resetPage();
    }

    private function syncDraftFromApplied(): void
    {
        $this->draftStatus = $this->status;
        $this->draftFrom = $this->from;
        $this->draftTo = $this->to;
        $this->draftLeaveTypeId = $this->leave_type_id;
    }

    public function isColumnSortable(string $column): bool
    {
        return in_array($column, self::TAB_SORTABLE_COLUMNS[$this->tab] ?? [], true);
    }

    public function sortBy(string $column): void
    {
        if (! $this->isColumnSortable($column)) {
            return;
        }

        if ($this->sort_by === $column) {
            $this->sort_direction = $this->sort_direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort_by = $column;
            $this->sort_direction = 'asc';
        }

        $this->resetPage();
    }

    private function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() || $user?->isSuperadmin(), 403);
    }

    #[Computed]
    public function items()
    {
        return match ($this->tab) {
            'permohonan' => $this->applySorting($this->permohonanQuery()->with(['employee.user', 'leaveType']), 'leave_requests')->paginate(20),
            'lembur' => $this->applySorting($this->lemburQuery()->with(['employee.user']), 'overtime_requests')->paginate(20),
            'koreksi-absensi' => $this->applySorting($this->koreksiAbsensiQuery()->with(['employee.user']), 'attendance_corrections')->paginate(20),
            'reset-password' => $this->applySorting($this->resetPasswordQuery()->with(['user']), 'password_reset_requests')->paginate(20),
        };
    }

    #[Computed]
    public function metrics(): array
    {
        $actor = Auth::user();

        return match ($this->tab) {
            'permohonan' => $this->computeStatusMetrics(
                $this->permohonanQuery(),
                LeaveRequest::query(),
                'status',
            ),
            'lembur' => $this->computeStatusMetrics(
                $this->lemburQuery(),
                OvertimeRequest::query(),
                'approval_status',
            ),
            'koreksi-absensi' => $this->computeStatusMetrics(
                $this->koreksiAbsensiQuery(),
                AttendanceCorrection::query(),
                'status',
            ),
            'reset-password' => $this->computeStatusMetrics(
                $this->resetPasswordQuery(),
                PasswordResetRequest::query()
                    ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value))),
                'status',
            ),
        };
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function tabCounts(): array
    {
        $actor = Auth::user();

        return [
            'permohonan' => LeaveRequest::query()->where('status', 'pending')->count(),
            'lembur' => OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'koreksi-absensi' => AttendanceCorrection::query()->where('status', 'pending')->count(),
            'reset-password' => PasswordResetRequest::query()
                ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value)))
                ->where('status', 'pending')
                ->count(),
        ];
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function exportOptions(): array
    {
        [$subject, $relation] = match ($this->tab) {
            'permohonan' => ['permohonan cuti/izin/sakit', 'yang periodenya beririsan dengan'],
            'lembur' => ['pengajuan lembur', 'pada'],
            'koreksi-absensi' => ['koreksi absensi', 'pada'],
            'reset-password' => ['permintaan reset password', 'pada'],
        };

        return ExportRangeOptions::make(
            route: 'admin.pengajuan.export',
            params: [
                'type' => $this->tab,
                'status' => $this->status,
                'leave_type_id' => $this->tab === 'permohonan' ? $this->leave_type_id : null,
                'search' => trim($this->search) !== '' ? trim($this->search) : null,
            ],
            subject: $subject,
            relation: $relation,
            customFrom: $this->from !== '' ? $this->from : null,
            customTo: $this->to !== '' ? $this->to : null,
            customFallback: __('Ekspor seluruh data sesuai filter aktif tanpa batasan rentang tanggal.'),
        );
    }

    public function hasActiveFilters(): bool
    {
        return filled($this->status)
            || filled($this->from)
            || filled($this->to)
            || filled(trim($this->search))
            || ($this->tab === 'permohonan' && $this->leave_type_id !== null);
    }

    /**
     * @return list<string>
     */
    public function exportSheets(): array
    {
        return match ($this->tab) {
            'permohonan' => ['Permohonan'],
            'lembur' => ['Lembur'],
            'koreksi-absensi' => ['KoreksiAbsensi'],
            'reset-password' => ['ResetPassword'],
        };
    }

    public function activeFilterSummary(): string
    {
        $parts = [];
        if (filled($this->status)) {
            $parts[] = __('Status').': '.$this->status;
        }
        if (filled($this->from) || filled($this->to)) {
            $parts[] = __('Tanggal').': '.($this->from !== '' ? $this->from : '…').' – '.($this->to !== '' ? $this->to : '…');
        }
        if ($this->tab === 'permohonan' && $this->leave_type_id !== null) {
            $parts[] = __('Jenis izin dipilih');
        }
        if (filled(trim($this->search))) {
            $parts[] = __('Pencarian').': '.trim($this->search);
        }

        return $parts !== []
            ? implode(' · ', $parts)
            : __('Tidak ada filter tambahan (seluruh status pada tab aktif).');
    }

    private function permohonanQuery(): Builder
    {
        $query = LeaveRequest::query();

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->from !== '') {
            $query->whereDate('end_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('start_date', '<=', $this->to);
        }
        if ($this->leave_type_id !== null) {
            $query->where('leave_type_id', $this->leave_type_id);
        }

        return $this->applyEmployeeSearch($query);
    }

    private function lemburQuery(): Builder
    {
        $query = OvertimeRequest::query();

        if ($this->status !== '') {
            $query->where('approval_status', $this->status);
        }
        if ($this->from !== '') {
            $query->whereDate('session_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('session_date', '<=', $this->to);
        }

        return $this->applyEmployeeSearch($query);
    }

    private function koreksiAbsensiQuery(): Builder
    {
        $query = AttendanceCorrection::query();

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        if ($this->from !== '') {
            $query->whereDate('attendance_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('attendance_date', '<=', $this->to);
        }

        return $this->applyEmployeeSearch($query);
    }

    private function resetPasswordQuery(): Builder
    {
        $actor = Auth::user();
        $search = trim($this->search);

        $query = PasswordResetRequest::query()
            ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value)))
            ->when($this->status !== '', fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->from !== '', fn (Builder $q) => $q->whereDate('password_reset_requests.created_at', '>=', $this->from))
            ->when($this->to !== '', fn (Builder $q) => $q->whereDate('password_reset_requests.created_at', '<=', $this->to));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->whereHas('user', fn (Builder $u) => $u
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
            );
        }

        return $query;
    }

    private function applyEmployeeSearch(Builder $query): Builder
    {
        $search = trim($this->search);
        if ($search === '') {
            return $query;
        }

        $like = '%'.$search.'%';

        return $query->whereHas('employee', fn (Builder $e) => $e
            ->where('employee_number', 'like', $like)
            ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like))
        );
    }

    /**
     * Urutkan daftar berdasarkan kolom yang dipilih secara aman per tab.
     *
     * @param  'leave_requests'|'overtime_requests'|'attendance_corrections'|'password_reset_requests'  $table
     */
    private function applySorting(Builder $query, string $table): Builder
    {
        $direction = $this->sort_direction === 'asc' ? 'asc' : 'desc';
        $sortBy = $this->isColumnSortable($this->sort_by) ? $this->sort_by : 'created_at';

        if ($sortBy === 'employee_name') {
            $query->select($table.'.*');

            if ($table === 'password_reset_requests') {
                $query->join('users', 'users.id', '=', $table.'.user_id');
            } else {
                $query->join('employees', 'employees.id', '=', $table.'.employee_id')
                    ->join('users', 'users.id', '=', 'employees.user_id');
            }

            return $query
                ->orderBy('users.name', $direction)
                ->orderByDesc($table.'.created_at')
                ->orderByDesc($table.'.id');
        }

        if ($sortBy === 'leave_type_id') {
            if ($table === 'leave_requests') {
                return $query
                    ->select('leave_requests.*')
                    ->leftJoin('leave_types', 'leave_types.id', '=', 'leave_requests.leave_type_id')
                    ->orderBy('leave_types.name', $direction)
                    ->orderByDesc('leave_requests.created_at')
                    ->orderByDesc('leave_requests.id');
            }

            if ($table === 'attendance_corrections') {
                return $query
                    ->orderBy('attendance_corrections.requested_type', $direction)
                    ->orderByDesc('attendance_corrections.created_at')
                    ->orderByDesc('attendance_corrections.id');
            }
        }

        if ($sortBy === 'start_date') {
            $periodColumn = match ($table) {
                'leave_requests' => 'leave_requests.start_date',
                'overtime_requests' => 'overtime_requests.session_date',
                'attendance_corrections' => 'attendance_corrections.attendance_date',
                default => $table.'.created_at',
            };

            return $query
                ->orderBy($periodColumn, $direction)
                ->orderByDesc($table.'.created_at')
                ->orderByDesc($table.'.id');
        }

        if ($sortBy === 'status') {
            $statusColumn = $table === 'overtime_requests'
                ? 'overtime_requests.approval_status'
                : $table.'.status';

            return $query
                ->orderBy($statusColumn, $direction)
                ->orderByDesc($table.'.created_at')
                ->orderByDesc($table.'.id');
        }

        return $query
            ->orderBy($table.'.created_at', $direction)
            ->orderByDesc($table.'.id');
    }

    /**
     * Hitung metrik ringkasan tanpa memutasi query dasar.
     *
     * @return array{total: int, pending_global: int, pending: int, approved: int, rejected: int}
     */
    private function computeStatusMetrics(Builder $filteredBase, Builder $globalPendingQuery, string $statusColumn): array
    {
        $counts = (clone $filteredBase)
            ->selectRaw("{$statusColumn} as status_value, COUNT(*) as aggregate")
            ->groupBy($statusColumn)
            ->pluck('aggregate', 'status_value');

        return [
            'total' => (int) $counts->sum(),
            'pending_global' => $globalPendingQuery->where($statusColumn, 'pending')->count(),
            'pending' => (int) ($counts['pending'] ?? 0),
            'approved' => (int) ($counts['approved'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
        ];
    }
}
