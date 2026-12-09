<?php
use App\Actions\Overtime\CreateOvertimeRequest;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Notifications\OvertimeScheduleNotification;
use App\Support\Reporting\ExportRangeOptions;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pengajuan Lembur')] class extends Component {
    use WithPagination;

    // Form fields (modal)
    public string $overtimeStartAt = '';
    public string $overtimeReason = '';

    // Filters
    #[Url(as: 'status')]
    public string $status = '';
    #[Url(as: 'from')]
    public string $from = '';
    #[Url(as: 'to')]
    public string $to = '';
    #[Url(as: 'sort')]
    public string $sortBy = 'scheduled_start_at';
    #[Url(as: 'direction')]
    public string $sortDirection = 'desc';

    public function boot(): void
    {
        $user = Auth::user();
        abort_unless($user?->is_active && $user->employee, 403,
            'Akun ini belum terhubung dengan data pegawai aktif.');
    }

    public function requestOvertime(): void
    {
        $validated = $this->validate([
            'overtimeReason' => ['nullable', 'string', 'max:2000'],
            'overtimeStartAt' => ['required', 'date_format:Y-m-d\\TH:i'],
        ]);

        try {
            app(CreateOvertimeRequest::class)->handle(
                employee: Auth::user()->employee,
                reason: $validated['overtimeReason'] ?: null,
                scheduledStartLocal: $validated['overtimeStartAt'],
            );
        } catch (\Illuminate\Validation\ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $componentField = $field === 'scheduled_start_at'
                    ? 'overtimeStartAt' : $field;
                foreach ($messages as $message) {
                    $this->addError($componentField, $message);
                }
            }
            return;
        }

        $this->reset('overtimeReason', 'overtimeStartAt');
        unset($this->requests);
        Flux::modal('request-overtime')->close();
        Flux::toast(variant: 'success', text: 'Pengajuan lembur berhasil disimpan.');
    }

    public function cancel(int $overtimeId): void
    {
        $employee = Auth::user()->employee;
        $overtimeRequest = OvertimeRequest::findOrFail($overtimeId);
        abort_unless($employee && $overtimeRequest->employee_id === $employee->id, 404);

        DB::transaction(function () use ($overtimeRequest): void {
            $locked = OvertimeRequest::query()
                ->whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                || $locked->start_record_id !== null) {
                abort(422, 'Lembur yang sudah dikonfirmasi atau selesai tidak dapat dibatalkan.');
            }

            $old = ['state' => $locked->state->value];
            $locked->update([
                'state' => OvertimeState::Cancelled,
                'cancelled_at' => now(),
            ]);

            $user = $locked->employee?->user;
            if ($user) {
                $user->notifications()
                    ->where('data->overtime_request_id', $locked->id)
                    ->get()
                    ->each(function ($notification): void {
                        $data = $notification->data;
                        $data['title'] = 'Jadwal lembur dibatalkan';
                        $data['message'] = 'Pengajuan lembur ini telah dibatalkan.';
                        $data['event_status'] = 'cancelled';
                        $data['resolved_at'] = now()->toISOString();
                        $data['url'] = route('lembur.index');
                        $notification->forceFill([
                            'data' => $data,
                            'read_at' => $notification->read_at ?? now(),
                        ])->save();
                    });

                $user->notify(new OvertimeScheduleNotification($locked->fresh(), 'cancelled'));
            }

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.cancelled',
                oldValues: $old,
                newValues: ['state' => $locked->state->value],
            );
        });

        unset($this->requests);
        Flux::modal('cancel-overtime-'.$overtimeId)->close();
        Flux::toast(variant: 'success', text: 'Pengajuan lembur dibatalkan.');
    }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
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

    public function resetFilters(): void
    {
        $this->status = '';
        $this->from = '';
        $this->to = '';
        $this->resetPage();
    }

    #[Computed]
    public function requests()
    {
        $employee = Auth::user()->employee;
        $query = $employee->overtimeRequests()
            ->with(['clockInRecord', 'startRecord', 'clockOutRecord', 'decidedBy']);

        if ($this->status !== '') {
            $query->where('approval_status', $this->status);
        }

        if ($this->from !== '') {
            $query->whereDate('scheduled_start_at', '>=', $this->from);
        }

        if ($this->to !== '') {
            $query->whereDate('scheduled_start_at', '<=', $this->to);
        }

        $query->orderBy($this->sortBy, $this->sortDirection);

        return $query->paginate(15);
    }

    #[Computed]
    public function metrics(): array
    {
        $employee = Auth::user()->employee;
        $base = $employee->overtimeRequests();

        return [
            'pending' => (clone $base)->where('approval_status', OvertimeApprovalStatus::Pending)->count(),
            'approved' => (clone $base)->where('approval_status', OvertimeApprovalStatus::Approved)->count(),
            'rejected' => (clone $base)->where('approval_status', OvertimeApprovalStatus::Rejected)->count(),
            'total' => (clone $base)->count(),
        ];
    }

    #[Computed]
    public function exportOptions(): array
    {
        $employee = Auth::user()?->employee;
        $status = $this->status;

        return ExportRangeOptions::make(
            'lembur.export',
            ['status' => $this->status],
            subject: 'pengajuan lembur Anda',
            customFrom: $this->from !== '' ? $this->from : null,
            customTo: $this->to !== '' ? $this->to : null,
            customFallback: __('Export seluruh riwayat pengajuan lembur sesuai filter status aktif.'),
        );
    }
}; ?>

<x-ui.page max-width="5xl" gap="6">
    <x-ui.page-header
        :title="__('Pengajuan lembur')"
        :description="__('Ajukan waktu mulai lembur. Waktu selesai mengikuti clock-out aktual dan dicatat terpisah.')"
    >
        <x-ui.button href="{{ route('absensi') }}" variant="ghost" icon="arrow-left">{{ __('Absensi') }}</x-ui.button>
        <x-ui.export-button
            :options="$this->exportOptions"
            :summary="$this->status !== '' ? __('Status').': '.$this->status : __('Tidak ada filter status tambahan.')"
            :label="__('Export')"
            :confirm-title="__('Konfirmasi export lembur')"
            :sheets="['LemburSaya']"
            :sheet-note="__('Memuat pengajuan lembur Anda beserta total jam lembur final yang disetujui.')"
            modal-id="employee-overtime-export-dialog"
        />
        <flux:modal.trigger name="request-overtime">
            <x-ui.button variant="primary" icon="plus">{{ __('Ajukan lembur') }}</x-ui.button>
        </flux:modal.trigger>
    </x-ui.page-header>

    <x-ui.flash-message />

    {{-- Metrics strip --}}
    <section aria-label="{{ __('Ringkasan pengajuan lembur') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
        <x-ui.metric :label="__('Total pengajuan')" icon="document-text" tone="brand" :value="number_format($this->metrics['total'])" />
        <x-ui.metric :label="__('Menunggu')" icon="clock" tone="pending" :value="number_format($this->metrics['pending'])" />
        <x-ui.metric :label="__('Disetujui')" icon="check-circle" tone="success" :value="number_format($this->metrics['approved'])" />
        <x-ui.metric :label="__('Ditolak')" icon="x-circle" tone="danger" :value="number_format($this->metrics['rejected'])" />
    </section>

    {{-- Filter panel --}}
    <x-ui.card padding="p-4" class="space-y-3">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <x-ui.select name="status" wire:model.live="status" :label="__('Status persetujuan')">
                    <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                    <flux:select.option value="pending">{{ __('Menunggu') }}</flux:select.option>
                    <flux:select.option value="approved">{{ __('Disetujui') }}</flux:select.option>
                    <flux:select.option value="rejected">{{ __('Ditolak') }}</flux:select.option>
                </x-ui.select>
            </div>
            <div class="min-w-0 flex-1">
                <x-ui.date-picker
                    mode="single"
                    name="from"
                    start-model="from"
                    :value="$from"
                    :label="__('Dari tanggal')"
                    class="w-full"
                />
            </div>
            <div class="min-w-0 flex-1">
                <x-ui.date-picker
                    mode="single"
                    name="to"
                    start-model="to"
                    :value="$to"
                    :label="__('Sampai tanggal')"
                    class="w-full"
                />
            </div>
            <div class="shrink-0">
                <x-ui.button variant="ghost" wire:click="resetFilters" icon="x-mark">{{ __('Reset') }}</x-ui.button>
            </div>
        </div>
    </x-ui.card>

    {{-- History section --}}
    <x-ui.section id="riwayat-lembur" class="scroll-mt-6">
        <flux:heading size="lg">{{ __('Riwayat pengajuan lembur') }}</flux:heading>

        @if ($this->requests->isEmpty())
            <x-ui.empty-state
                icon="clock"
                :title="__('Belum ada pengajuan lembur')"
                :message="__('Pengajuan yang Anda buat akan muncul di sini.')"
                class="mt-2"
            >
                <x-slot:action>
                    <flux:modal.trigger name="request-overtime">
                        <x-ui.button variant="primary" icon="plus">{{ __('Ajukan lembur') }}</x-ui.button>
                    </flux:modal.trigger>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            {{-- Mobile: Cards --}}
            <div class="min-w-0 space-y-2.5 md:hidden">
                @foreach ($this->requests as $request)
                    <x-ui.card padding="p-3.5 sm:p-4">
                        <article class="min-w-0 space-y-3">
                            <header class="flex min-w-0 items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-medium text-[var(--sanmal-text-primary)]">
                                        {{ \App\Support\DisplayDateTime::format($request->scheduledStartLocal(), 'D, d M Y · H:i', $request->timezone) }}
                                    </p>
                                    <p class="mt-1 text-xs sanmal-numeric text-sanmal-text-muted">
                                        {{ __('Diajukan') }} {{ \App\Support\DisplayDateTime::numeric($request->created_at) }}
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <x-ui.status-badge size="sm" :status="$request->approval_status" />
                                    <x-ui.status-badge size="sm" :status="$request->state" />
                                </div>
                            </header>

                            @if ($request->reason)
                                <p class="whitespace-pre-line break-words text-sm text-[var(--sanmal-text-secondary)]">{{ $request->reason }}</p>
                            @endif

                            @if ($request->decision_note)
                                <div class="rounded-lg bg-sanmal-surface-secondary/70 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                                    <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Catatan admin:') }}</span>
                                    <span class="text-[var(--sanmal-text-secondary)]">{{ $request->decision_note }}</span>
                                </div>
                            @endif

                            @if ($request->finalized_at)
                                <div class="rounded-lg bg-sanmal-success-surface/50 p-3 text-xs dark:bg-sanmal-success-surface/20">
                                    <p class="font-medium text-sanmal-success-text">{{ __('Rentang final') }}</p>
                                    <p class="mt-0.5 sanmal-numeric text-[var(--sanmal-text-primary)]">
                                        {{ \App\Support\DisplayDateTime::dateTime($request->final_start_at, $request->timezone) }}
                                        –
                                        {{ \App\Support\DisplayDateTime::dateTime($request->final_end_at, $request->timezone) }}
                                    </p>
                                </div>
                            @endif

                            @if (in_array($request->state->value, ['scheduled', 'awaiting_photo'], true) && $request->start_record_id === null)
                                <div class="pt-1">
                                    <flux:modal.trigger :name="'cancel-overtime-'.$request->id">
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            color="red"
                                            size="sm"
                                            icon="x-circle"
                                        >{{ __('Batalkan Lembur') }}</x-ui.button>
                                    </flux:modal.trigger>
                                </div>
                            @endif
                        </article>
                    </x-ui.card>
                @endforeach

                <div class="pt-2">
                    {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'phone']) }}
                </div>
            </div>

            {{-- Desktop: Table --}}
            <x-ui.card padding="p-0" class="hidden min-w-0 overflow-hidden md:block">
                <div class="min-w-0 overflow-x-auto" role="region" aria-label="{{ __('Tabel pengajuan lembur') }}" tabindex="0">
                    <flux:table class="w-full table-fixed text-sm">
                        <flux:table.columns>
                            @php
                                $colHeaderClass = 'bg-sanmal-surface-secondary/50 dark:bg-sanmal-surface-secondary-dark/50 px-4 first:!ps-6 last:!pe-6 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
                            @endphp
                            <flux:table.column sortable :sorted="$sortBy === 'scheduled_start_at'" :direction="$sortDirection" wire:click="sort('scheduled_start_at')" align="start" class="w-[24%] {{ $colHeaderClass }}">
                                {{ __('Waktu mulai') }}
                            </flux:table.column>
                            <flux:table.column sortable :sorted="$sortBy === 'approval_status'" :direction="$sortDirection" wire:click="sort('approval_status')" align="start" class="w-[20%] {{ $colHeaderClass }}">
                                {{ __('Persetujuan') }}
                            </flux:table.column>
                            <flux:table.column align="start" class="w-[22%] {{ $colHeaderClass }}">
                                {{ __('Operasional') }}
                            </flux:table.column>
                            <flux:table.column align="start" class="w-[21%] {{ $colHeaderClass }}">
                                {{ __('Catatan admin') }}
                            </flux:table.column>
                            <flux:table.column align="end" class="w-[13%] {{ $colHeaderClass }}">
                                {{ __('Aksi') }}
                            </flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($this->requests as $request)
                                <flux:table.row
                                    :key="$request->id"
                                    class="group/row border-b border-sanmal-border/60 align-top transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:border-sanmal-border-dark/40 dark:hover:bg-sanmal-surface-elevated-dark/60 last:border-b-0"
                                >
                                    <flux:table.cell class="whitespace-normal px-4 first:!ps-6 py-4">
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium sanmal-numeric text-sanmal-text-primary">
                                                {{ \App\Support\DisplayDateTime::date($request->scheduledStartLocal()) }}
                                            </p>
                                            <p class="mt-0.5 text-xs sanmal-numeric text-sanmal-text-muted">
                                                {{ \App\Support\DisplayDateTime::timeOnly($request->scheduledStartLocal(), $request->timezone) }}
                                            </p>
                                            @if ($request->finalized_at)
                                                <p class="mt-1 text-xs text-sanmal-success-text">
                                                    {{ __('Final') }}: {{ \App\Support\DisplayDateTime::format($request->final_start_at, 'H:i', $request->timezone, withZone: false) ?? '—' }}–{{ \App\Support\DisplayDateTime::timeOnly($request->final_end_at, $request->timezone) }}
                                                </p>
                                            @endif
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="px-4 py-4">
                                        <div class="inline-block max-w-full">
                                            <x-ui.status-badge size="sm" :status="$request->approval_status" />
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="px-4 py-4">
                                        <div class="inline-block max-w-full">
                                            <x-ui.status-badge size="sm" :status="$request->state" />
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="whitespace-normal px-4 py-4">
                                        <p class="line-clamp-2 text-xs text-sanmal-text-secondary">
                                            {{ $request->decision_note ?? '—' }}
                                        </p>
                                        @if ($request->reason)
                                            <p class="mt-0.5 line-clamp-1 text-xs text-sanmal-text-muted">{{ $request->reason }}</p>
                                        @endif
                                    </flux:table.cell>

                                    <flux:table.cell align="end" class="whitespace-nowrap px-4 last:!pe-6 py-4">
                                        @if (in_array($request->state->value, ['scheduled', 'awaiting_photo'], true) && $request->start_record_id === null)
                                            <flux:modal.trigger :name="'cancel-overtime-'.$request->id">
                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    color="red"
                                                    size="sm"
                                                >
                                                    {{ __('Batalkan') }}
                                                </x-ui.button>
                                            </flux:modal.trigger>
                                        @else
                                            <span class="text-sm text-sanmal-text-muted">—</span>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>

                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-6 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'integrated']) }}
                </div>
            </x-ui.card>
        @endif
    </x-ui.section>

    {{-- Modal konfirmasi pembatalan lembur --}}
    @foreach ($this->requests as $request)
        @if (in_array($request->state->value, ['scheduled', 'awaiting_photo'], true) && $request->start_record_id === null)
            <flux:modal :name="'cancel-overtime-'.$request->id" class="max-w-md">
                <div class="space-y-4">
                    <flux:heading size="lg">{{ __('Batalkan pengajuan lembur?') }}</flux:heading>
                    <flux:text>{{ __('Jadwal lembur ini akan dibatalkan dan tidak dapat dikembalikan. Lanjutkan?') }}</flux:text>
                    <div class="flex flex-col-reverse justify-end gap-2 pt-2 sm:flex-row">
                        <flux:modal.close>
                            <x-ui.button variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button variant="danger" class="w-full sm:w-auto" wire:click="cancel({{ $request->id }})">
                            {{ __('Ya, batalkan') }}
                        </x-ui.button>
                    </div>
                </div>
            </flux:modal>
        @endif
    @endforeach

    {{-- Modal: Ajukan Lembur (identik dengan absensi) --}}
    <flux:modal name="request-overtime" class="max-w-lg">
        <form wire:submit="requestOvertime" class="flex flex-col gap-5">
            <div>
                <flux:heading size="lg">{{ __('Ajukan lembur') }}</flux:heading>
                <flux:subheading>{{ __('Pengajuan dapat dibuat sebelum clock-in. Tentukan waktu mulai; alasan bersifat opsional. Waktu selesai dicatat dari clock-out aktual. Jika jadwal tiba sebelum admin menyetujui, Anda tetap harus mengambil foto konfirmasi lembur.') }}</flux:subheading>
            </div>
            <x-ui.date-picker
                mode="datetime"
                name="overtimeStartAt"
                start-model="overtimeStartAt"
                :value="$overtimeStartAt"
                :label="__('Waktu mulai lembur')"
                :description="__('Gunakan waktu lokal sesuai zona waktu pegawai.')"
                required
            />
            <x-ui.textarea
                name="overtimeReason"
                wire:model="overtimeReason"
                :label="__('Alasan lembur (opsional)')"
                rows="3"
                maxlength="2000"
                :placeholder="__('Jika diperlukan, jelaskan pekerjaan yang perlu diselesaikan...')"
            />
            @error('form') <flux:text class="text-sm text-sanmal-danger-text">{{ $message }}</flux:text> @enderror
            <div class="flex justify-end gap-2">
                <flux:modal.close><x-ui.button variant="ghost">{{ __('Batal') }}</x-ui.button></flux:modal.close>
                <x-ui.button type="submit" variant="primary" class="min-h-12" wire:loading.attr="disabled" wire:target="requestOvertime">{{ __('Kirim pengajuan') }}</x-ui.button>
            </div>
        </form>
    </flux:modal>
</x-ui.page>
