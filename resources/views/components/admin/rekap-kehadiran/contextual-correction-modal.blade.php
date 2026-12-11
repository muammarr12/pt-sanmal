@props([
    'employee',
    'daily',
    'date',
    'variant' => 'desktop',
    'rowKey' => null,
    'redirectMode' => 'daily',
    'redirectMonth' => null,
    'redirectEmployeeId' => null,
])

@php
    $presentation = \App\Presentation\AttendanceCorrectionModalPresentation::for($employee, $daily, $date, $variant, $rowKey);
@endphp

<flux:modal.trigger :name="$presentation->modalName">
    <x-ui.button
        type="button"
        variant="outline"
        size="sm"
        icon="pencil-square"
        :aria-label="__('Koreksi status harian :name', ['name' => $presentation->employeeName])"
    >
        {{ __('Koreksi') }}
    </x-ui.button>
</flux:modal.trigger>

<flux:modal :name="$presentation->modalName" class="w-full max-w-2xl text-left">
    <div
        x-data="attendanceCorrectionModal(@js($presentation->alpineConfig))"
        x-on:open-contextual-correction.window="handleExternalOpen($event.detail)"
        x-on:modal-show.document="if ($event.detail?.name === modalName) { step = 1; clientError = ''; }"
        class="space-y-4 text-left"
    >
        {{-- Header --}}
        <div class="pr-8 text-left">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge size="sm" color="info">
                    <span x-text="step === 1 ? 'Langkah 1 dari 2' : 'Langkah 2 dari 2'">Langkah 1 dari 2</span>
                </x-ui.badge>
                <x-ui.status-badge size="sm" :status="$presentation->statusEnum" :fallback-label="$daily['label']" />
            </div>
            <flux:heading size="lg" class="mt-2 text-left">{{ __('Koreksi Kehadiran') }} — {{ $presentation->employeeName }}</flux:heading>
            <flux:text class="mt-0.5 text-left text-xs text-sanmal-text-muted">
                {{ \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('d M Y') }}
                <span aria-hidden="true">·</span>
                {{ __('ID Pegawai:') }} <span class="sanmal-numeric">{{ $employee->employee_number ?? $employee->id }}</span>
            </flux:text>
        </div>

        <form x-ref="correctionForm" method="POST" action="{{ $presentation->initialFormAction }}" x-bind:action="formAction()" x-on:submit.prevent="submitCorrection()" class="space-y-4">
            @csrf
            <input type="hidden" name="correction_modal" value="{{ $presentation->modalName }}">
            <input type="hidden" name="correction_tab" x-bind:value="activeTab">
            <input type="hidden" name="employee_id" value="{{ $employee->id }}">
            <input type="hidden" name="attendance_date" value="{{ $date }}">
            <input type="hidden" name="redirect_mode" value="{{ $redirectMode }}">
            <input type="hidden" name="redirect_date" value="{{ $date }}">
            @if ($redirectMonth)
                <input type="hidden" name="redirect_month" value="{{ $redirectMonth }}">
            @endif
            @if ($redirectEmployeeId)
                <input type="hidden" name="redirect_employee_id" value="{{ $redirectEmployeeId }}">
            @endif

            {{-- LANGKAH 1: PILIH TAB KONTEKSTUAL + INPUT --}}
            <div x-show="step === 1" class="space-y-4">
                <div class="space-y-1.5">
                    <p class="text-xs font-medium text-sanmal-text-secondary">{{ __('Pilih jenis koreksi untuk kondisi hari ini:') }}</p>
                    <div class="flex flex-wrap gap-1.5" role="tablist">
                        @foreach ($presentation->tabs as $tabKey => $tabLabel)
                            <button
                                type="button"
                                role="tab"
                                data-action-url="{{ $presentation->tabActionUrls[$tabKey] ?? '' }}"
                                x-on:click="activeTab = @js($tabKey); clientError = ''"
                                x-bind:aria-selected="activeTab === @js($tabKey)"
                                x-bind:class="activeTab === @js($tabKey)
                                    ? 'bg-sanmal-brand-blue text-sanmal-brand-blue-foreground border-sanmal-brand-blue'
                                    : 'bg-sanmal-surface-secondary text-sanmal-text-secondary border-sanmal-border hover:text-sanmal-text-primary'"
                                class="cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                            >
                                {{ $tabLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($presentation->reopenModal)
                    <div class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-danger-border bg-sanmal-danger-bg px-3 py-2 text-xs text-sanmal-danger-text" role="alert">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- TAB: INPUT LUPA ABSEN (1 HARI) --}}
                @if (array_key_exists('forgot_full_day', $presentation->tabs))
                    @include('components.admin.rekap-kehadiran.partials.tab-forgot')
                @endif

                {{-- TAB: LENGKAPI CLOCK OUT --}}
                @if (array_key_exists('complete_clock_out', $presentation->tabs) && $presentation->clockIn !== null)
                    @include('components.admin.rekap-kehadiran.partials.tab-complete-clock-out')
                @endif

                {{-- TAB: EDIT EVENT --}}
                @if (array_key_exists('edit_event', $presentation->tabs) && count($presentation->editableEvents) > 0)
                    @include('components.admin.rekap-kehadiran.partials.tab-edit-event')
                @endif

                {{-- TAB: KONFIRMASI HADIR --}}
                @if (array_key_exists('confirm_present', $presentation->tabs))
                    @include('components.admin.rekap-kehadiran.partials.tab-confirm-present')
                @endif

                {{-- TAB: UBAH STATUS NON-KEHADIRAN --}}
                @if (array_key_exists('change_status', $presentation->tabs))
                    @include('components.admin.rekap-kehadiran.partials.tab-change-status')
                @endif

                {{-- ALASAN WAJIB --}}
                <flux:field>
                    <flux:label>{{ __('Alasan Koreksi (wajib)') }}</flux:label>
                    <textarea
                        name="reason"
                        x-model="reason"
                        rows="2"
                        required
                        minlength="5"
                        maxlength="2000"
                        placeholder="{{ __('Jelaskan alasan koreksi (minimal 5 karakter)...') }}"
                        class="w-full rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 text-sm text-sanmal-text-primary placeholder:text-sanmal-text-muted"
                    ></textarea>
                    <p x-show="clientError !== ''" x-cloak x-text="clientError" class="mt-1 text-xs font-medium text-sanmal-danger-text" role="alert"></p>
                </flux:field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:modal.close>
                        <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                    </flux:modal.close>
                    <x-ui.button type="button" variant="primary" class="w-full sm:w-auto" x-on:click="proceedToStep2()">
                        {{ __('Lanjut ke Konfirmasi') }} &rarr;
                    </x-ui.button>
                </div>
            </div>

            {{-- LANGKAH 2: KONFIRMASI SEBELUM -> SESUDAH --}}
            <div x-show="step === 2" x-cloak class="space-y-4">
                <div class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-warning-border bg-sanmal-warning-bg px-3.5 py-2.5 text-xs">
                    <p class="font-semibold text-sanmal-warning-text">{{ __('Konfirmasi Perubahan Data') }}</p>
                    <p class="mt-0.5 text-sanmal-text-secondary">
                        {{ __('Periksa ringkasan perubahan di bawah ini. Perubahan akan langsung memengaruhi rekap payroll dan dicatat permanen dalam Audit Log.') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                    <div class="space-y-1 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3">
                        <p class="font-semibold uppercase tracking-wide text-sanmal-text-muted">{{ __('Sebelum') }}</p>
                        <p>{{ __('Status:') }} <strong x-text="before.status"></strong></p>
                        <p>{{ __('Masuk:') }} <span class="font-mono" x-text="before.clockIn"></span></p>
                        <p>{{ __('Pulang:') }} <span class="font-mono" x-text="before.clockOut"></span></p>
                    </div>
                    <div class="space-y-1 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-brand-blue/40 bg-sanmal-surface-secondary/40 p-3">
                        <p class="font-semibold uppercase tracking-wide text-sanmal-brand-blue">{{ __('Sesudah') }}</p>
                        <template x-for="(line, idx) in afterSummaryLines()" :key="idx">
                            <p class="font-medium text-sanmal-text-primary" x-text="line"></p>
                        </template>
                    </div>
                </div>

                <div class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3 text-xs">
                    <p class="font-semibold text-sanmal-text-muted">{{ __('Alasan yang dicatat:') }}</p>
                    <p class="mt-1 text-sanmal-text-primary" x-text="reason"></p>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                    <x-ui.button type="button" variant="outline" class="w-full sm:w-auto" x-on:click="step = 1">
                        &larr; {{ __('Ubah Isian') }}
                    </x-ui.button>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <flux:modal.close>
                            <x-ui.button type="button" variant="ghost" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto" x-bind:disabled="submitting">
                            <span x-show="!submitting">{{ __('Ya, Simpan Koreksi') }}</span>
                            <span x-cloak x-show="submitting">{{ __('Menyimpan...') }}</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</flux:modal>

@if ($presentation->reopenModal)
    <div x-data x-init="$nextTick(() => $dispatch('modal-show', { name: @js($presentation->modalName) }))"></div>
@endif
