@props([
    'employee',
    'daily',
    'date',
    'variant' => 'desktop',
])

@php
    $status = \App\Enums\DailyAttendanceStatus::tryFrom($daily['status']);
    $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
    $modalName = 'daily-correction-'.$variant.'-'.$employee->id;
    $reopenModal = (string) old('employee_id') === (string) $employee->id
        && $errors->hasAny(['status', 'reason']);
@endphp

<flux:modal.trigger :name="$modalName">
    <x-ui.button
        type="button"
        variant="ghost"
        size="sm"
        square
        icon="pencil-square"
        :aria-label="__('Koreksi status harian :name', ['name' => $employeeName])"
    />
</flux:modal.trigger>

<flux:modal :name="$modalName" class="max-w-md">
    <form method="POST" action="{{ route('admin.rekap-harian.correct') }}" class="grid gap-4">
        @csrf

        <input type="hidden" name="employee_id" value="{{ $employee->id }}">
        <input type="hidden" name="attendance_date" value="{{ $date }}">

        <div>
            <flux:heading size="lg">{{ __('Koreksi status harian') }}</flux:heading>
            <flux:text class="mt-1 text-sm">
                {{ $employeeName }} · {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('j F Y') }}
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2.5 text-sm">
            <span class="text-xs text-sanmal-text-muted">{{ __('Status saat ini') }}</span>
            <x-ui.status-badge :status="$status" :fallback-label="$daily['label']" />
        </div>

        <flux:field>
            <flux:label>{{ __('Status final') }}</flux:label>
            <flux:select name="status" required>
                @foreach (\App\Enums\DailyAttendanceStatus::correctionOptions() as $option)
                    <flux:select.option
                        value="{{ $option->value }}"
                        :selected="$daily['status'] === $option->value"
                    >
                        {{ $option->label() }}
                    </flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="status" />
        </flux:field>

        <flux:field>
            <flux:label>{{ __('Alasan wajib') }}</flux:label>
            <flux:input
                name="reason"
                required
                minlength="5"
                maxlength="2000"
                value="{{ old('reason', $daily['correction']?->reason) }}"
                placeholder="{{ __('Jelaskan alasan koreksi...') }}"
            />
            <flux:error name="reason" />
        </flux:field>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <flux:modal.close>
                <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
            </flux:modal.close>
            <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Simpan koreksi') }}</x-ui.button>
        </div>
    </form>
</flux:modal>

@if ($reopenModal)
    <div x-data x-init="$nextTick(() => $dispatch('modal-show', { name: @js($modalName) }))"></div>
@endif
