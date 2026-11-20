<?php

namespace App\Livewire\Employee;

use App\Models\Employee;
use App\Services\Employee\EmployeeLeaveRequestListingService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveRequestsList extends Component
{
    use WithPagination;

    private const SORT_COLUMNS = ['reference', 'type', 'period', 'status', 'submitted'];

    #[Locked]
    public array $filters = [];

    #[Url(as: 'sort', except: 'submitted')]
    public string $sortBy = 'submitted';

    #[Url(as: 'direction', except: 'desc')]
    public string $sortDirection = 'desc';

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless($user?->is_active && $user->employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');
    }

    public function mount(array $filters = []): void
    {
        $this->filters = array_merge([
            'type' => '',
            'status' => '',
            'from' => '',
            'to' => '',
            'q' => '',
            'sort' => 'submitted',
            'direction' => 'desc',
        ], $filters);
        $this->sortBy = $this->filters['sort'];
        $this->sortDirection = $this->filters['direction'];

        $this->normalizeSortState();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORT_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function updating(string $property, mixed $value): void
    {
        if ($property === 'sortBy' && ! in_array($value, self::SORT_COLUMNS, true)) {
            $this->sortBy = 'submitted';
        }

        if ($property === 'sortDirection' && ! in_array($value, ['asc', 'desc'], true)) {
            $this->sortDirection = 'desc';
        }
    }

    #[Computed]
    public function rows(): Collection
    {
        /** @var Employee $employee */
        $employee = Auth::user()->employee;

        return app(EmployeeLeaveRequestListingService::class)->filteredRows($employee, $this->filters);
    }

    #[Computed]
    public function sortedRows(): Collection
    {
        return app(EmployeeLeaveRequestListingService::class)->sortedRows(
            $this->rows,
            $this->sortBy,
            $this->sortDirection,
        );
    }

    #[Computed]
    public function requests(): LengthAwarePaginator
    {
        $rows = $this->sortedRows;
        $perPage = 30;
        $page = max(1, $this->getPage());

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
                'pageName' => 'page',
            ],
        );
    }

    public function render()
    {
        return view('livewire.employee.leave-requests-list');
    }

    private function normalizeSortState(): void
    {
        if (! in_array($this->sortBy, self::SORT_COLUMNS, true)) {
            $this->sortBy = 'submitted';
        }

        if (! in_array($this->sortDirection, ['asc', 'desc'], true)) {
            $this->sortDirection = 'desc';
        }
    }
}
