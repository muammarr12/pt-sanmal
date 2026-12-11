@php
    use App\Enums\AppTimezone;
    use App\Enums\WorkType;
@endphp

<div x-show="activeTab === 'forgot_full_day'" class="space-y-3 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5">
    <p class="text-xs text-sanmal-text-secondary">
        {{ __('Wajib mengisi pasangan Clock In dan Clock Out agar durasi kerja tercatat valid di rekap payroll.') }}
    </p>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
        <flux:field class="min-w-0 sm:col-span-6">
            <flux:label>{{ __('Clock In') }}</flux:label>
            <input
                type="datetime-local"
                name="clock_in_local"
                x-model="forgot.clockInLocal"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 font-mono text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                required
            />
        </flux:field>
        <flux:field class="min-w-0 sm:col-span-3">
            <flux:label>{{ __('Zona Waktu') }}</flux:label>
            <select
                name="clock_in_timezone"
                x-model="forgot.clockInTz"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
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
                name="clock_in_work_type"
                x-model="forgot.clockInWork"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
            >
                <option value="{{ WorkType::Office->value }}">{{ WorkType::Office->label() }}</option>
                <option value="{{ WorkType::Onsite->value }}">{{ WorkType::Onsite->label() }}</option>
            </select>
        </flux:field>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
        <flux:field class="min-w-0 sm:col-span-6">
            <flux:label>{{ __('Clock Out') }}</flux:label>
            <input
                type="datetime-local"
                name="clock_out_local"
                x-model="forgot.clockOutLocal"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 font-mono text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                required
            />
        </flux:field>
        <flux:field class="min-w-0 sm:col-span-3">
            <flux:label>{{ __('Zona Waktu') }}</flux:label>
            <select
                name="clock_out_timezone"
                x-model="forgot.clockOutTz"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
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
                x-model="forgot.clockOutWork"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
            >
                <option value="{{ WorkType::Office->value }}">{{ WorkType::Office->label() }}</option>
                <option value="{{ WorkType::Onsite->value }}">{{ WorkType::Onsite->label() }}</option>
            </select>
        </flux:field>
    </div>

    <div class="space-y-2.5 border-t border-sanmal-border pt-2.5">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-sanmal-text-primary">
            <input
                type="checkbox"
                name="include_overtime"
                value="1"
                x-model="forgot.includeOvertime"
                x-bind:disabled="activeTab !== 'forgot_full_day'"
                class="rounded border-sanmal-border"
            />
            <span>{{ __('Tambahkan Lembur (opsional — otomatis Disetujui)') }}</span>
        </label>

        <div x-show="forgot.includeOvertime" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            <flux:field class="min-w-0 sm:col-span-6">
                <flux:label>{{ __('Mulai Lembur') }}</flux:label>
                <input
                    type="datetime-local"
                    name="overtime_start_local"
                    x-model="forgot.overtimeStartLocal"
                    x-bind:disabled="activeTab !== 'forgot_full_day' || !forgot.includeOvertime"
                    x-bind:required="activeTab === 'forgot_full_day' && forgot.includeOvertime"
                    class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 font-mono text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                />
            </flux:field>
            <flux:field class="min-w-0 sm:col-span-3">
                <flux:label>{{ __('Zona Waktu') }}</flux:label>
                <select
                    name="overtime_start_timezone"
                    x-model="forgot.overtimeStartTz"
                    x-bind:disabled="activeTab !== 'forgot_full_day' || !forgot.includeOvertime"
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
                    name="overtime_start_work_type"
                    x-model="forgot.overtimeStartWork"
                    x-bind:disabled="activeTab !== 'forgot_full_day' || !forgot.includeOvertime"
                    class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                >
                    <option value="{{ WorkType::Office->value }}">{{ WorkType::Office->label() }}</option>
                    <option value="{{ WorkType::Onsite->value }}">{{ WorkType::Onsite->label() }}</option>
                </select>
            </flux:field>
        </div>
    </div>
</div>
