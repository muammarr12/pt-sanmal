<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Support\Reporting\ExportRangeOptions;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminPengajuan extends Component
{
    use WithPagination;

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
    public string $sort_by = 'created_at';

    #[Url]
    public string $sort_direction = 'desc';

    // Draft filters (not URL-synced until applied)
    public string $draftStatus = '';

    public string $draftFrom = '';

    public string $draftTo = '';

    public ?int $draftLeaveTypeId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();

        $validTabs = ['permohonan', 'lembur', 'koreksi-absensi', 'reset-password'];
        if (! in_array($this->tab, $validTabs, true)) {
            $this->tab = 'permohonan';
        }

        $this->syncDraftFromApplied();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->syncDraftFromApplied();
    }

    public function updatedStatus(): void
    {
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
        $this->draftStatus = '';
        $this->draftFrom = '';
        $this->draftTo = '';
        $this->draftLeaveTypeId = null;
        $this->resetPage();
    }

    private function syncDraftFromApplied(): void
    {
        $this->draftStatus = $this->status;
        $this->draftFrom = $this->from;
        $this->draftTo = $this->to;
        $this->draftLeaveTypeId = $this->leave_type_id;
    }

    public function sortBy(string $column): void
    {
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
            'permohonan' => $this->loadPermohonan(),
            'lembur' => $this->loadLembur(),
            'koreksi-absensi' => $this->loadKoreksiAbsensi(),
            'reset-password' => $this->loadResetPassword(),
        };
    }

    #[Computed]
    public function metrics(): array
    {
        return match ($this->tab) {
            'permohonan' => $this->metricsPermohonan(),
            'lembur' => $this->metricsLembur(),
            'koreksi-absensi' => $this->metricsKoreksiAbsensi(),
            'reset-password' => $this->metricsResetPassword(),
        };
    }

    #[Computed]
    public function leaveTypes()
    {
        return LeaveType::query()->where('is_active', true)->orderBy('name')->get();
    }

    public function exportOptions(): array
    {
        return ExportRangeOptions::make(
            'admin.pengajuan.export',
            [
                'type' => $this->tab,
                'status' => $this->status,
                'from' => $this->from,
                'to' => $this->to,
                'leave_type_id' => $this->leave_type_id,
            ]
        );
    }

    public function activeFilterSummary(): ?string
    {
        $count = 0;
        if (filled($this->status)) {
            $count++;
        }
        if (filled($this->from)) {
            $count++;
        }
        if (filled($this->to)) {
            $count++;
        }
        if ($this->leave_type_id !== null) {
            $count++;
        }

        return $count > 0 ? "$count ".__('filter aktif') : null;
    }

    private function loadPermohonan()
    {
        $query = LeaveRequest::query()->latest();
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
        $query->orderBy($this->sort_by, $this->sort_direction);

        return $query->paginate(20);
    }

    private function loadLembur()
    {
        $query = OvertimeRequest::query()->latest();
        if ($this->status !== '') {
            $query->where('approval_status', $this->status);
        }
        if ($this->from !== '') {
            $query->whereDate('start_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $query->whereDate('end_date', '<=', $this->to);
        }
        $query->orderBy($this->sort_by, $this->sort_direction);

        return $query->paginate(20);
    }

    private function loadKoreksiAbsensi()
    {
        $query = AttendanceCorrection::query()->latest();
        if ($this->status !== '') {
            $query->where('status', $this->status);
        }
        $query->orderBy($this->sort_by, $this->sort_direction);

        return $query->paginate(20);
    }

    private function loadResetPassword()
    {
        $actor = Auth::user();
        $query = PasswordResetRequest::query()->latest()
            ->when($actor?->isAdmin(), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', UserRole::Employee->value)));
        $query->orderBy($this->sort_by, $this->sort_direction);

        return $query->paginate(20);
    }

    private function metricsPermohonan(): array
    {
        $base = LeaveRequest::query();
        if ($this->status !== '') {
            $base->where('status', $this->status);
        }
        if ($this->from !== '') {
            $base->whereDate('end_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $base->whereDate('start_date', '<=', $this->to);
        }
        if ($this->leave_type_id !== null) {
            $base->where('leave_type_id', $this->leave_type_id);
        }

        return [
            'total' => $base->count(),
            'pending_global' => LeaveRequest::query()->where('status', 'pending')->count(),
            'pending' => $base->where('status', 'pending')->count(),
            'approved' => $base->where('status', 'approved')->count(),
            'rejected' => $base->where('status', 'rejected')->count(),
        ];
    }

    private function metricsLembur(): array
    {
        $base = OvertimeRequest::query();
        if ($this->status !== '') {
            $base->where('approval_status', $this->status);
        }
        if ($this->from !== '') {
            $base->whereDate('start_date', '>=', $this->from);
        }
        if ($this->to !== '') {
            $base->whereDate('end_date', '<=', $this->to);
        }

        return [
            'total' => $base->count(),
            'pending_global' => OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'pending' => $base->where('approval_status', 'pending')->count(),
            'approved' => $base->where('approval_status', 'approved')->count(),
            'rejected' => $base->where('approval_status', 'rejected')->count(),
        ];
    }

    private function metricsKoreksiAbsensi(): array
    {
        $base = AttendanceCorrection::query();
        if ($this->status !== '') {
            $base->where('status', $this->status);
        }

        return [
            'total' => $base->count(),
            'pending_global' => AttendanceCorrection::query()->where('status', 'pending')->count(),
            'pending' => $base->where('status', 'pending')->count(),
            'approved' => $base->where('status', 'approved')->count(),
            'rejected' => $base->where('status', 'rejected')->count(),
        ];
    }

    private function metricsResetPassword(): array
    {
        $base = PasswordResetRequest::query();

        return [
            'total' => $base->count(),
            'pending_global' => PasswordResetRequest::query()->where('status', 'pending')->count(),
            'pending' => $base->where('status', 'pending')->count(),
            'approved' => $base->where('status', 'approved')->count(),
            'rejected' => $base->where('status', 'rejected')->count(),
        ];
    }
}
