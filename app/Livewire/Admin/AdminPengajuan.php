<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Forms\PengajuanFilterForm;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Services\Admin\PengajuanListingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminPengajuan extends Component
{
    use WithPagination;

    public PengajuanFilterForm $filterForm;

    private PengajuanListingService $listing;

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

    public function __construct(?PengajuanListingService $listing = null)
    {
        $this->listing = $listing ?? app(PengajuanListingService::class);
    }

    public function render(): View
    {
        return view('livewire.admin.pengajuan.index');
    }

    public function mount(): void
    {
        $this->authorizeAdmin();

        if (! in_array($this->tab, $this->listing::VALID_TABS, true)) {
            $this->tab = 'permohonan';
        }

        if (! in_array($this->sort_by, $this->listing::TAB_SORTABLE_COLUMNS[$this->tab] ?? ['created_at'], true) || ! $this->isColumnSortable($this->sort_by)) {
            $this->sort_by = 'created_at';
        }

        if (! in_array($this->sort_direction, ['asc', 'desc'], true)) {
            $this->sort_direction = 'desc';
        }

        $this->syncDraftFromApplied();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, $this->listing::VALID_TABS, true) ? $tab : 'permohonan';

        if (! $this->isColumnSortable($this->sort_by)) {
            $this->sort_by = 'created_at';
            $this->sort_direction = 'desc';
        }

        $this->resetPage();
        $this->syncDraftFromApplied();
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, $this->listing::VALID_TABS, true)) {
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
        // $this->search is already live-bound via wire:model.debounce; keep as-is.

        $this->filterForm->syncDraftFromApplied(
            $this->draftStatus,
            $this->draftFrom,
            $this->draftTo,
            $this->draftLeaveTypeId,
            $this->search,
        );

        $this->filterForm->apply($this->tab);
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

        $this->filterForm->resetDraft();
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

        $this->filterForm->syncDraftFromApplied(
            $this->draftStatus,
            $this->draftFrom,
            $this->draftTo,
            $this->draftLeaveTypeId,
            $this->search,
        );
    }

    public function isColumnSortable(string $column): bool
    {
        return $this->listing->isColumnSortable($this->tab, $column);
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

    /**
     * @return LengthAwarePaginator<int, LeaveRequest>|LengthAwarePaginator<int, OvertimeRequest>|LengthAwarePaginator<int, PasswordResetRequest>|LengthAwarePaginator<int, Model>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        return $this->listing->items(
            $this->tab,
            $this->status,
            $this->from,
            $this->to,
            $this->leave_type_id,
            $this->search,
            $this->sort_by,
            $this->sort_direction,
        );
    }

    /**
     * @return array{total: int, pending_global: int, pending: int, approved: int, rejected: int}
     */
    #[Computed]
    public function metrics(): array
    {
        return $this->listing->metrics(
            $this->tab,
            $this->status,
            $this->from,
            $this->to,
            $this->leave_type_id,
            $this->search,
        );
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function tabCounts(): array
    {
        return $this->listing->tabCounts();
    }

    /**
     * @return Collection<int, LeaveType>
     */
    #[Computed]
    public function leaveTypes(): Collection
    {
        return $this->listing->leaveTypes();
    }

    /**
     * @return list<array{label: string, period: string, href: string, description: string, icon: string, divider_before?: bool}>
     */
    public function exportOptions(): array
    {
        return $this->listing->exportOptions(
            $this->tab,
            $this->status,
            $this->from,
            $this->to,
            $this->leave_type_id,
            $this->search,
        );
    }

    public function hasActiveFilters(): bool
    {
        return $this->listing->hasActiveFilters(
            $this->status,
            $this->from,
            $this->to,
            $this->search,
            $this->tab,
            $this->leave_type_id,
        );
    }

    /**
     * @return list<string>
     */
    public function exportSheets(): array
    {
        return $this->listing->exportSheets($this->tab);
    }

    public function activeFilterSummary(): string
    {
        return $this->listing->activeFilterSummary(
            $this->status,
            $this->from,
            $this->to,
            $this->search,
            $this->tab,
            $this->leave_type_id,
        );
    }
}
