<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Support\Reporting\ExportRangeOptions;
use App\Support\SqlLike;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Logika list dan metrik untuk halaman pengajuan admin (permohonan, lembur,
 * dan reset password).
 *
 * Kelas ini sengaja stateless: setiap metode menerima parameter filter
 * secara eksplisit sehingga mudah diuji terpisah dari komponen Livewire.
 */
class PengajuanListingService
{
    public const VALID_TABS = ['permohonan', 'lembur', 'reset-password'];

    /** @var array<string, list<string>> */
    public const TAB_SORTABLE_COLUMNS = [
        'permohonan' => ['employee_name', 'leave_type_id', 'start_date', 'created_at', 'status'],
        'lembur' => ['employee_name', 'start_date', 'created_at', 'status'],
        'reset-password' => ['employee_name', 'created_at', 'status'],
    ];

    /**
     * @return array{total: int, pending_global: int, pending: int, approved: int, rejected: int}
     */
    public function metrics(
        string $tab,
        string $status,
        string $from,
        string $to,
        ?int $leave_type_id,
        string $search,
    ): array {
        return match ($tab) {
            'permohonan' => $this->computeStatusMetrics(
                $this->permohonanQuery($status, $from, $to, $leave_type_id, $search),
                LeaveRequest::query(),
                'status',
            ),
            'lembur' => $this->computeStatusMetrics(
                $this->lemburQuery($status, $from, $to, $search),
                OvertimeRequest::query(),
                'approval_status',
            ),
            'reset-password' => $this->computeStatusMetrics(
                $this->resetPasswordQuery($status, $from, $to, $search),
                PasswordResetRequest::query()
                    ->when(Auth::user()?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value))),
                'status',
            ),
            default => ['total' => 0, 'pending_global' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0],
        };
    }

    /** @return array<string, int> */
    public function tabCounts(): array
    {
        $actor = Auth::user();

        return [
            'permohonan' => LeaveRequest::query()->where('status', 'pending')->count(),
            'lembur' => OvertimeRequest::query()->where('approval_status', 'pending')->count(),
            'reset-password' => PasswordResetRequest::query()
                ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value)))
                ->where('status', 'pending')
                ->count(),
        ];
    }

    /**
     * Daftar jenis cuti yang aktif, digunakan untuk opsi filter pada tab permohonan.
     *
     * @return Collection<int, LeaveType>
     */
    public function leaveTypes(): Collection
    {
        return LeaveType::query()->where('is_active', true)->orderBy('name')->get();
    }

    /**
     * Item yang dipaginasi untuk tab yang aktif, sudah diurutkan dan difilter.
     *
     * @return LengthAwarePaginator<int, LeaveRequest>|LengthAwarePaginator<int, OvertimeRequest>|LengthAwarePaginator<int, PasswordResetRequest>|LengthAwarePaginator<int, Model>
     */
    public function items(
        string $tab,
        string $status,
        string $from,
        string $to,
        ?int $leave_type_id,
        string $search,
        string $sort_by,
        string $sort_direction,
    ): LengthAwarePaginator {
        return match ($tab) {
            'permohonan' => $this->applySorting(
                $this->permohonanQuery($status, $from, $to, $leave_type_id, $search)->with(['employee.user', 'leaveType']),
                'leave_requests',
                $sort_by,
                $sort_direction,
                $tab,
            )->paginate(20),
            'lembur' => $this->applySorting(
                $this->lemburQuery($status, $from, $to, $search)->with(['employee.user']),
                'overtime_requests',
                $sort_by,
                $sort_direction,
                $tab,
            )->paginate(20),
            'reset-password' => $this->applySorting(
                $this->resetPasswordQuery($status, $from, $to, $search)->with(['user']),
                'password_reset_requests',
                $sort_by,
                $sort_direction,
                $tab,
            )->paginate(20),
            default => new ConcreteLengthAwarePaginator([], 0, 20),
        };
    }

    /**
     * Opsi tombol Ekspor untuk tab aktif, termasuk opsi rentang tanggal kustom
     * jika filter aktif menyertakan rentang.
     *
     * @return list<array{label: string, period: string, href: string, description: string, icon: string, divider_before?: bool}>
     */
    public function exportOptions(
        string $tab,
        string $status,
        string $from,
        string $to,
        ?int $leave_type_id,
        string $search,
    ): array {
        [$subject, $relation] = match ($tab) {
            'permohonan' => ['permohonan cuti/izin/sakit', 'yang periodenya beririsan dengan'],
            'lembur' => ['pengajuan lembur', 'pada'],
            'reset-password' => ['permintaan reset password', 'pada'],
            default => ['pengajuan', 'pada'],
        };

        return ExportRangeOptions::make(
            route: 'admin.pengajuan.export',
            params: [
                'type' => $tab,
                'status' => $status,
                'leave_type_id' => $tab === 'permohonan' ? $leave_type_id : null,
                'search' => trim($search) !== '' ? trim($search) : null,
            ],
            subject: $subject,
            relation: $relation,
            customFrom: $from !== '' ? $from : null,
            customTo: $to !== '' ? $to : null,
            customFallback: __('Export seluruh data sesuai filter aktif tanpa batasan rentang tanggal.'),
        );
    }

    /** @return list<string> */
    public function exportSheets(string $tab): array
    {
        return match ($tab) {
            'permohonan' => ['Permohonan'],
            'lembur' => ['Lembur'],
            'reset-password' => ['ResetPassword'],
            default => [],
        };
    }

    public function hasActiveFilters(
        string $status,
        string $from,
        string $to,
        string $search,
        string $tab,
        ?int $leave_type_id,
    ): bool {
        return filled($status)
            || filled($from)
            || filled($to)
            || filled(trim($search))
            || ($tab === 'permohonan' && $leave_type_id !== null);
    }

    public function activeFilterSummary(
        string $status,
        string $from,
        string $to,
        string $search,
        string $tab,
        ?int $leave_type_id,
    ): string {
        $parts = [];
        if (filled($status)) {
            $parts[] = __('Status').': '.$status;
        }
        if (filled($from) || filled($to)) {
            $parts[] = __('Tanggal').': '.($from !== '' ? $from : '…').' – '.($to !== '' ? $to : '…');
        }
        if ($tab === 'permohonan' && $leave_type_id !== null) {
            $parts[] = __('Jenis izin dipilih');
        }
        if (filled(trim($search))) {
            $parts[] = __('Pencarian').': '.trim($search);
        }

        return $parts !== []
            ? implode(' · ', $parts)
            : __('Tidak ada filter tambahan (seluruh status pada tab aktif).');
    }

    public function isColumnSortable(string $tab, string $column): bool
    {
        return in_array($column, self::TAB_SORTABLE_COLUMNS[$tab] ?? [], true);
    }

    /** @return Builder<LeaveRequest> */
    private function permohonanQuery(
        string $status,
        string $from,
        string $to,
        ?int $leave_type_id,
        string $search,
    ): Builder {
        $query = LeaveRequest::query();

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($from !== '') {
            $query->whereDate('end_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('start_date', '<=', $to);
        }
        if ($leave_type_id !== null) {
            $query->where('leave_type_id', $leave_type_id);
        }

        return $this->applyEmployeeSearch($query, $search);
    }

    /** @return Builder<OvertimeRequest> */
    private function lemburQuery(string $status, string $from, string $to, string $search): Builder
    {
        $query = OvertimeRequest::query();

        if ($status !== '') {
            $query->where('approval_status', $status);
        }
        if ($from !== '') {
            $query->whereDate('session_date', '>=', $from);
        }
        if ($to !== '') {
            $query->whereDate('session_date', '<=', $to);
        }

        return $this->applyEmployeeSearch($query, $search);
    }

    /** @return Builder<PasswordResetRequest> */
    private function resetPasswordQuery(string $status, string $from, string $to, string $search): Builder
    {
        $actor = Auth::user();
        $search = trim($search);

        $query = PasswordResetRequest::query()
            ->when($actor?->isAdmin(), fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u->where('role', UserRole::Employee->value)))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($from !== '', fn (Builder $q) => $q->whereDate('password_reset_requests.created_at', '>=', $from))
            ->when($to !== '', fn (Builder $q) => $q->whereDate('password_reset_requests.created_at', '<=', $to));

        if ($search !== '') {
            $like = SqlLike::contains($search);
            $query->whereHas('user', fn (Builder $u) => $u
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        return $query;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function applyEmployeeSearch(Builder $query, string $search): Builder
    {
        $search = trim($search);
        if ($search === '') {
            return $query;
        }

        $like = SqlLike::contains($search);

        return $query->whereHas('employee', fn (Builder $e) => $e
            ->where('employee_number', 'like', $like)
            ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like)));
    }

    /**
     * Urutkan daftar berdasarkan kolom yang dipilih secara aman per tab.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  'leave_requests'|'overtime_requests'|'password_reset_requests'  $table
     * @return Builder<TModel>
     */
    private function applySorting(
        Builder $query,
        string $table,
        string $sort_by,
        string $sort_direction,
        string $tab,
    ): Builder {
        $direction = $sort_direction === 'asc' ? 'asc' : 'desc';
        $sortBy = $this->isColumnSortable($tab, $sort_by) ? $sort_by : 'created_at';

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

        if ($sortBy === 'leave_type_id' && $table === 'leave_requests') {
            return $query
                ->select('leave_requests.*')
                ->leftJoin('leave_types', 'leave_types.id', '=', 'leave_requests.leave_type_id')
                ->orderBy('leave_types.name', $direction)
                ->orderByDesc('leave_requests.created_at')
                ->orderByDesc('leave_requests.id');
        }

        if ($sortBy === 'start_date') {
            $periodColumn = match ($table) {
                'leave_requests' => 'leave_requests.start_date',
                'overtime_requests' => 'overtime_requests.session_date',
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
     * @template TFiltered of Model
     * @template TPending of Model
     *
     * @param  Builder<TFiltered>  $filteredBase
     * @param  Builder<TPending>  $globalPendingQuery
     * @return array{total: int, pending_global: int, pending: int, approved: int, rejected: int}
     */
    private function computeStatusMetrics(Builder $filteredBase, Builder $globalPendingQuery, string $statusColumn): array
    {
        $counts = (clone $filteredBase)
            ->select($statusColumn)
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy($statusColumn)
            ->pluck('aggregate', $statusColumn);

        return [
            'total' => (int) $counts->sum(),
            'pending_global' => $globalPendingQuery->where($statusColumn, 'pending')->count(),
            'pending' => (int) ($counts['pending'] ?? 0),
            'approved' => (int) ($counts['approved'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
        ];
    }
}
