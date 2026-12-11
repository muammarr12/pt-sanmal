@php
    use App\Enums\AppTimezone;
    use App\Enums\WorkType;
@endphp

<div x-show="activeTab === 'complete_clock_out'" class="space-y-3 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5">
    <input
        type="hidden"
        name="session_anchor_id"
        value="{{ $presentation->clockIn->id }}"
        x-bind:disabled="activeTab !== 'complete_clock_out'"
    />
    <p class="text-xs text-sanmal-text-secondary">
        {{ __('Clock In tercatat pukul') }}
        <strong class="font-mono text-sanmal-text-primary">{{ $presentation->beforeSummary['clockIn'] }}</strong>.
        {{ __('Lengkapi jam pulang untuk menutup sesi kerja.') }}
    </p>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
        <flux:field class="min-w-0 sm:col-span-6">
            <flux:label>{{ __('Jam Clock Out') }}</flux:label>
            <input
                type="datetime-local"
                name="clock_out_local"
                x-model="completeOut.clockOutLocal"
                x-bind:disabled="activeTab !== 'complete_clock_out'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 font-mono text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                required
            />
        </flux:field>
        <flux:field class="min-w-0 sm:col-span-3">
            <flux:label>{{ __('Zona Waktu') }}</flux:label>
            <select
                name="clock_out_timezone"
                x-model="completeOut.clockOutTz"
                x-bind:disabled="activeTab !== 'complete_clock_out'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
            >
                @foreach (AppTimezone::indonesian() as $tz)
                    <option value="{{ $tz->value }}">{{ AppTimezone::abbreviationFor($tz->value) }}</option>
                @endforeach
            </select>
        </flux:field>
        <flux:field class="min-w-0 sm:col-span-3">
            <flux:label>{{ __('Jenis Kerja') }}</flux:label>
            <select
                name="clock_out_work_type"
                x-model="completeOut.clockOutWork"
                x-bind:disabled="activeTab !== 'complete_clock_out'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
            >
                <option value="{{ WorkType::Office->value }}">{{ WorkType::Office->label() }}</option>
                <option value="{{ WorkType::Onsite->value }}">{{ WorkType::Onsite->label() }}</option>
            </select>
        </flux:field>
    </div>
</div>
