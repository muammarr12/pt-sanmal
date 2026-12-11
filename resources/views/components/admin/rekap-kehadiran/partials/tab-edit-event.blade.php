@php
    use App\Enums\AppTimezone;
    use App\Enums\WorkType;
@endphp

<div x-show="activeTab === 'edit_event'" class="space-y-3 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5">
    <flux:field>
        <flux:label>{{ __('Pilih Event yang Dikoreksi') }}</flux:label>
        <select
            name="edit_record_id"
            x-model="edit.recordId"
            x-on:change="syncSelectedEvent($event.target.value)"
            x-bind:disabled="activeTab !== 'edit_event'"
            class="w-full rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs font-medium text-sanmal-text-primary"
        >
            @foreach ($presentation->editableEvents as $evId => $evMeta)
                <option value="{{ $evId }}" data-action-url="{{ $evMeta['actionUrl'] }}">{{ $evMeta['label'] }}</option>
            @endforeach
        </select>
    </flux:field>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
        <flux:field class="min-w-0 sm:col-span-6">
            <flux:label>{{ __('Waktu Efektif Baru') }}</flux:label>
            <input
                type="datetime-local"
                name="recorded_at_local"
                x-model="edit.recordedAtLocal"
                x-bind:disabled="activeTab !== 'edit_event'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 font-mono text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                required
            />
        </flux:field>
        <flux:field class="min-w-0 sm:col-span-3">
            <flux:label>{{ __('Zona Waktu') }}</flux:label>
            <select
                name="timezone"
                x-model="edit.timezone"
                x-bind:disabled="activeTab !== 'edit_event'"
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
                name="work_type"
                x-model="edit.workType"
                x-bind:disabled="activeTab !== 'edit_event'"
                class="min-h-10 w-full min-w-0 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-2.5 py-2 text-xs text-sanmal-text-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
            >
                <option value="{{ WorkType::Office->value }}">{{ WorkType::Office->label() }}</option>
                <option value="{{ WorkType::Onsite->value }}">{{ WorkType::Onsite->label() }}</option>
            </select>
        </flux:field>
    </div>
    <p class="text-xs text-sanmal-text-muted">
        {{ __('Bukti waktu, zona waktu, dan lokasi asli tidak akan ditimpa.') }}
    </p>
</div>
