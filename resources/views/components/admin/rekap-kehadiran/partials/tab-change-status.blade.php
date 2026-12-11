@php
    use App\Enums\DailyAttendanceStatus;
@endphp

<div x-show="activeTab === 'change_status'" class="space-y-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5">
    <flux:field>
        <flux:label>{{ __('Status Non-Kehadiran') }}</flux:label>
        <select
            name="status"
            x-model="newStatus"
            x-bind:disabled="activeTab !== 'change_status'"
            class="w-full rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs font-medium text-sanmal-text-primary"
        >
            @foreach (DailyAttendanceStatus::correctionOptions() as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </select>
    </flux:field>
    <p class="text-xs text-sanmal-text-muted">
        {{ __('Status Hadir wajib memiliki pasangan Clock In dan Clock Out yang valid.') }}
    </p>
</div>
