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
    use App\Enums\AppTimezone;
    use App\Enums\AttendanceType;
    use App\Enums\DailyAttendanceStatus;
    use App\Enums\OvertimeApprovalStatus;
    use App\Enums\OvertimeState;
    use App\Enums\WorkType;

    $statusEnum = DailyAttendanceStatus::tryFrom($daily['status']);
    $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
    $resolvedRowKey = $rowKey ?? $employee->id;
    $modalName = 'daily-correction-'.$variant.'-'.$resolvedRowKey;

    /** @var \Illuminate\Support\Collection<int, \App\Models\AttendanceRecord> $events */
    $events = ($daily['events'] ?? collect())->values();
    /** @var \Illuminate\Support\Collection<int, \App\Models\OvertimeRequest> $overtimeRequests */
    $overtimeRequests = ($daily['overtimeRequests'] ?? collect())->values();
    $blockingOvertime = $overtimeRequests->first(
        fn ($ot): bool => $ot->state !== OvertimeState::Cancelled
            && ($ot->approval_status === OvertimeApprovalStatus::Pending || $ot->state === OvertimeState::NeedsReview)
    );
    $clockIn = $events->first(fn ($event) => $event->type === AttendanceType::ClockIn);
    $clockOut = $events->first(fn ($event) => $event->type === AttendanceType::ClockOut);
    $latestEvent = $events->sortByDesc(fn ($event) => $event->effectiveRecordedAt()->getTimestamp())->first();

    $hasClockIn = $clockIn !== null;
    $hasClockOut = $clockOut !== null;
    $hasValidPair = $hasClockIn && $hasClockOut && $clockOut->effectiveRecordedAt()->gt($clockIn->effectiveRecordedAt());

    $tabs = [];
    if (! $hasClockIn && ! $hasClockOut) {
        $tabs['forgot_full_day'] = __('Input Lupa Absen (1 Hari)');
        $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
    } elseif ($hasClockIn && ! $hasClockOut) {
        $tabs['complete_clock_out'] = __('Lengkapi Clock Out');
        $tabs['edit_event'] = __('Edit Event');
        $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
    } elseif ($hasValidPair && $daily['status'] !== DailyAttendanceStatus::Present->value) {
        $tabs['edit_event'] = __('Edit Event');
        $tabs['confirm_present'] = __('Konfirmasi Hadir');
        $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
    } else {
        $tabs['edit_event'] = __('Edit Event');
        $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
    }

    $defaultTab = array_key_first($tabs);
    $isThisModalOld = old('correction_modal') === $modalName;
    $initialTab = $isThisModalOld && array_key_exists((string) old('correction_tab'), $tabs)
        ? (string) old('correction_tab')
        : $defaultTab;
    $reopenModal = $isThisModalOld && $errors->any();

    $editableEvents = $events->mapWithKeys(function ($event): array {
        $local = $event->effectiveRecordedAtLocal();

        return [
            (string) $event->id => [
                'id' => (string) $event->id,
                'label' => $event->type->label().' — '.$local->locale('id')->translatedFormat('d M Y, H:i').' '.AppTimezone::abbreviationFor($event->effectiveTimezone()).' ('.$event->effectiveWorkType()->label().')',
                'typeLabel' => $event->type->label(),
                'localValue' => $local->format('Y-m-d\TH:i'),
                'timezone' => $event->effectiveTimezone(),
                'workType' => $event->effectiveWorkType()->value,
                'actionUrl' => route('admin.kehadiran.correct-timestamp', $event),
            ],
        ];
    })->all();

    $firstEventId = array_key_first($editableEvents) ?? '';
    $initialEditRecordId = $isThisModalOld && filled(old('edit_record_id')) && array_key_exists((string) old('edit_record_id'), $editableEvents)
        ? (string) old('edit_record_id')
        : (string) $firstEventId;
    $initialEditEvent = $editableEvents[$initialEditRecordId] ?? null;

    $defaultOutTz = $latestEvent ? $latestEvent->effectiveTimezone() : AppTimezone::Wita->value;
    if (! in_array($defaultOutTz, AppTimezone::indonesianValues(), true)) {
        $defaultOutTz = AppTimezone::Wita->value;
    }
    $defaultOutWorkType = $latestEvent ? $latestEvent->effectiveWorkType()->value : WorkType::Office->value;

    $beforeSummary = [
        'status' => $statusEnum?->label() ?? $daily['label'],
        'clockIn' => $clockIn ? $clockIn->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockIn->effectiveTimezone()).' ('.$clockIn->effectiveWorkType()->label().')' : '—',
        'clockOut' => $clockOut ? $clockOut->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockOut->effectiveTimezone()).' ('.$clockOut->effectiveWorkType()->label().')' : '—',
    ];

    $statusLabels = collect(DailyAttendanceStatus::correctionOptions())
        ->mapWithKeys(fn (DailyAttendanceStatus $opt): array => [$opt->value => $opt->label()])
        ->all();

    $tzLabels = collect(AppTimezone::indonesian())
        ->mapWithKeys(fn (AppTimezone $tz): array => [$tz->value => AppTimezone::abbreviationFor($tz->value)])
        ->all();

    $workLabels = [
        WorkType::Office->value => WorkType::Office->label(),
        WorkType::Onsite->value => WorkType::Onsite->label(),
    ];

    $nonPresentDefault = in_array($daily['status'], array_keys($statusLabels), true)
        ? $daily['status']
        : DailyAttendanceStatus::Permission->value;

    $tabActionUrls = [
        'forgot_full_day' => route('admin.rekap-harian.forgot-full-day'),
        'complete_clock_out' => route('admin.rekap-harian.complete-clock-out'),
        'edit_event' => $initialEditEvent['actionUrl'] ?? '',
        'confirm_present' => route('admin.rekap-harian.confirm-present'),
        'change_status' => route('admin.rekap-harian.correct'),
    ];
    $initialFormAction = $tabActionUrls[$initialTab] ?? '';

    $alpineConfig = [
        'modalName' => $modalName,
        'step' => 1,
        'submitting' => false,
        'activeTab' => $initialTab,
        'clientError' => '',
        'reason' => (string) ($isThisModalOld ? old('reason', '') : ''),
        'before' => $beforeSummary,
        'tabLabels' => $tabs,
        'statusLabels' => $statusLabels,
        'tzLabels' => $tzLabels,
        'workLabels' => $workLabels,
        'events' => $editableEvents,
        'routes' => [
            'forgot_full_day' => route('admin.rekap-harian.forgot-full-day'),
            'complete_clock_out' => route('admin.rekap-harian.complete-clock-out'),
            'confirm_present' => route('admin.rekap-harian.confirm-present'),
            'change_status' => route('admin.rekap-harian.correct'),
        ],
        'forgot' => [
            'clockInLocal' => (string) ($isThisModalOld ? old('clock_in_local', $date.'T08:00') : $date.'T08:00'),
            'clockInTz' => (string) ($isThisModalOld ? old('clock_in_timezone', AppTimezone::Wita->value) : AppTimezone::Wita->value),
            'clockInWork' => (string) ($isThisModalOld ? old('clock_in_work_type', WorkType::Office->value) : WorkType::Office->value),
            'clockOutLocal' => (string) ($isThisModalOld ? old('clock_out_local', $date.'T17:00') : $date.'T17:00'),
            'clockOutTz' => (string) ($isThisModalOld ? old('clock_out_timezone', AppTimezone::Wita->value) : AppTimezone::Wita->value),
            'clockOutWork' => (string) ($isThisModalOld ? old('clock_out_work_type', WorkType::Office->value) : WorkType::Office->value),
            'includeOvertime' => (bool) ($isThisModalOld ? old('include_overtime', false) : false),
            'overtimeStartLocal' => (string) ($isThisModalOld ? old('overtime_start_local', $date.'T17:00') : $date.'T17:00'),
            'overtimeStartTz' => (string) ($isThisModalOld ? old('overtime_start_timezone', AppTimezone::Wita->value) : AppTimezone::Wita->value),
            'overtimeStartWork' => (string) ($isThisModalOld ? old('overtime_start_work_type', WorkType::Onsite->value) : WorkType::Onsite->value),
        ],
        'completeOut' => [
            'clockOutLocal' => (string) ($isThisModalOld ? old('clock_out_local', $date.'T17:00') : $date.'T17:00'),
            'clockOutTz' => (string) ($isThisModalOld ? old('clock_out_timezone', $defaultOutTz) : $defaultOutTz),
            'clockOutWork' => (string) ($isThisModalOld ? old('clock_out_work_type', $defaultOutWorkType) : $defaultOutWorkType),
        ],
        'edit' => [
            'recordId' => $initialEditRecordId,
            'recordedAtLocal' => (string) ($isThisModalOld ? old('recorded_at_local', $initialEditEvent['localValue'] ?? '') : ($initialEditEvent['localValue'] ?? '')),
            'timezone' => (string) ($isThisModalOld ? old('timezone', $initialEditEvent['timezone'] ?? AppTimezone::Wita->value) : ($initialEditEvent['timezone'] ?? AppTimezone::Wita->value)),
            'workType' => (string) ($isThisModalOld ? old('work_type', $initialEditEvent['workType'] ?? WorkType::Office->value) : ($initialEditEvent['workType'] ?? WorkType::Office->value)),
        ],
        'newStatus' => (string) ($isThisModalOld ? old('status', $nonPresentDefault) : $nonPresentDefault),
    ];
@endphp

<flux:modal.trigger :name="$modalName">
    <x-ui.button
        type="button"
        variant="outline"
        size="sm"
        icon="pencil-square"
        :aria-label="__('Koreksi status harian :name', ['name' => $employeeName])"
    >
        {{ __('Koreksi') }}
    </x-ui.button>
</flux:modal.trigger>

<flux:modal :name="$modalName" class="w-full max-w-2xl text-left">
    <div
        x-data="{
            ...@js($alpineConfig),
            syncSelectedEvent(id) {
                const key = String(id);
                if (this.events[key]) {
                    this.edit.recordId = key;
                    this.edit.recordedAtLocal = this.events[key].localValue;
                    this.edit.timezone = this.events[key].timezone;
                    this.edit.workType = this.events[key].workType;
                }
            },
            handleExternalOpen(detail) {
                if (!detail || detail.modal !== this.modalName) {
                    return;
                }
                this.step = 1;
                this.clientError = '';
                if (detail.tab) {
                    this.activeTab = detail.tab;
                }
                if (detail.recordId) {
                    this.syncSelectedEvent(detail.recordId);
                }
                document.dispatchEvent(new CustomEvent('modal-show', { detail: { name: this.modalName } }));
            },
            formAction() {
                if (this.activeTab === 'edit_event') {
                    return this.events[this.edit.recordId]?.actionUrl || '';
                }
                return this.routes[this.activeTab] || '';
            },
            fmtDt(val) {
                return val ? val.replace('T', ' ') : '—';
            },
            afterSummaryLines() {
                const actionLine = 'Aksi: ' + (this.tabLabels[this.activeTab] || this.activeTab);
                if (this.activeTab === 'forgot_full_day') {
                    const lines = [
                        actionLine,
                        'Masuk: ' + this.fmtDt(this.forgot.clockInLocal) + ' ' + (this.tzLabels[this.forgot.clockInTz] || '') + ' (' + (this.workLabels[this.forgot.clockInWork] || '') + ')',
                        'Pulang: ' + this.fmtDt(this.forgot.clockOutLocal) + ' ' + (this.tzLabels[this.forgot.clockOutTz] || '') + ' (' + (this.workLabels[this.forgot.clockOutWork] || '') + ')',
                    ];
                    if (this.forgot.includeOvertime) {
                        lines.push('Mulai Lembur: ' + this.fmtDt(this.forgot.overtimeStartLocal) + ' ' + (this.tzLabels[this.forgot.overtimeStartTz] || '') + ' (' + (this.workLabels[this.forgot.overtimeStartWork] || '') + ') · Disetujui');
                    }
                    return lines;
                }
                if (this.activeTab === 'complete_clock_out') {
                    return [
                        actionLine,
                        'Pulang: ' + this.fmtDt(this.completeOut.clockOutLocal) + ' ' + (this.tzLabels[this.completeOut.clockOutTz] || '') + ' (' + (this.workLabels[this.completeOut.clockOutWork] || '') + ')',
                    ];
                }
                if (this.activeTab === 'edit_event') {
                    const ev = this.events[this.edit.recordId];
                    return [
                        'Event: ' + (ev ? ev.typeLabel : '—'),
                        'Waktu baru: ' + this.fmtDt(this.edit.recordedAtLocal) + ' ' + (this.tzLabels[this.edit.timezone] || '') + ' (' + (this.workLabels[this.edit.workType] || '') + ')',
                    ];
                }
                if (this.activeTab === 'confirm_present') {
                    return [
                        'Status baru: Hadir (Peninjauan selesai)',
                        'Jam aktual dipertahankan: ' + this.before.clockIn + ' – ' + this.before.clockOut,
                    ];
                }
                return [
                    'Status baru: ' + (this.statusLabels[this.newStatus] || this.newStatus),
                ];
            },
            proceedToStep2() {
                if (!this.reason || this.reason.trim().length < 5) {
                    this.clientError = 'Alasan koreksi wajib diisi minimal 5 karakter.';
                    return;
                }
                if (this.$refs.correctionForm && !this.$refs.correctionForm.reportValidity()) {
                    this.clientError = 'Lengkapi seluruh kolom waktu yang wajib diisi sebelum melanjutkan.';
                    return;
                }
                this.clientError = '';
                this.step = 2;
            },
            async submitCorrection() {
                if (this.submitting || !this.$refs.correctionForm) {
                    return;
                }
                this.submitting = true;
                this.clientError = '';
                try {
                    const response = await fetch(this.formAction(), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(this.$refs.correctionForm),
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const firstFieldError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        this.clientError = firstFieldError || payload.message || 'Gagal menyimpan koreksi. Periksa kembali isian Anda.';
                        this.step = 1;
                        this.submitting = false;
                        return;
                    }
                    if (payload.redirect) {
                        window.location.assign(payload.redirect);
                    } else {
                        window.location.reload();
                    }
                } catch (error) {
                    this.clientError = 'Terjadi gangguan jaringan saat menyimpan koreksi. Silakan coba lagi.';
                    this.step = 1;
                    this.submitting = false;
                }
            }
        }"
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
                <x-ui.status-badge size="sm" :status="$statusEnum" :fallback-label="$daily['label']" />
            </div>
            <flux:heading size="lg" class="mt-2 text-left">{{ __('Koreksi Kehadiran') }} — {{ $employeeName }}</flux:heading>
            <flux:text class="mt-0.5 text-left text-xs text-sanmal-text-muted">
                {{ \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('d M Y') }}
                <span aria-hidden="true">·</span>
                {{ __('ID Pegawai:') }} <span class="sanmal-numeric">{{ $employee->employee_number ?? $employee->id }}</span>
            </flux:text>
        </div>

        <form x-ref="correctionForm" method="POST" action="{{ $initialFormAction }}" x-bind:action="formAction()" x-on:submit.prevent="submitCorrection()" class="space-y-4">
            @csrf
            <input type="hidden" name="correction_modal" value="{{ $modalName }}">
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
                        @foreach ($tabs as $tabKey => $tabLabel)
                            <button
                                type="button"
                                role="tab"
                                data-action-url="{{ $tabActionUrls[$tabKey] ?? '' }}"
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

                @if ($isThisModalOld && $errors->any())
                    <div class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-danger-border bg-sanmal-danger-bg px-3 py-2 text-xs text-sanmal-danger-text" role="alert">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- TAB: INPUT LUPA ABSEN (1 HARI) --}}
                @if (array_key_exists('forgot_full_day', $tabs))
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
                @endif

                {{-- TAB: LENGKAPI CLOCK OUT --}}
                @if (array_key_exists('complete_clock_out', $tabs) && $clockIn !== null)
                    <div x-show="activeTab === 'complete_clock_out'" class="space-y-3 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5">
                        <input
                            type="hidden"
                            name="session_anchor_id"
                            value="{{ $clockIn->id }}"
                            x-bind:disabled="activeTab !== 'complete_clock_out'"
                        />
                        <p class="text-xs text-sanmal-text-secondary">
                            {{ __('Clock In tercatat pukul') }}
                            <strong class="font-mono text-sanmal-text-primary">{{ $beforeSummary['clockIn'] }}</strong>.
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
                @endif

                {{-- TAB: EDIT EVENT --}}
                @if (array_key_exists('edit_event', $tabs) && count($editableEvents) > 0)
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
                                @foreach ($editableEvents as $evId => $evMeta)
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
                @endif

                {{-- TAB: KONFIRMASI HADIR --}}
                @if (array_key_exists('confirm_present', $tabs))
                    <div x-show="activeTab === 'confirm_present'" class="space-y-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3.5 text-xs">
                        @if ($blockingOvertime !== null)
                            <div class="rounded-lg border border-sanmal-warning-border bg-sanmal-warning-bg px-3 py-2 text-xs">
                                <p class="font-semibold text-sanmal-warning-text">{{ __('Terdapat lembur yang belum selesai ditinjau/disetujui') }}</p>
                                <p class="mt-0.5 text-sanmal-text-secondary">
                                    {{ __('Selesaikan persetujuan atau peninjauan lembur terlebih dahulu di halaman Detail Lembur sebelum mengonfirmasi Hadir.') }}
                                </p>
                                <a href="{{ route('admin.lembur.show', $blockingOvertime) }}" class="sanmal-link mt-1.5 inline-flex font-semibold">
                                    {{ __('Buka Detail Lembur') }} &rarr;
                                </a>
                            </div>
                        @endif
                        <p class="font-semibold text-sanmal-text-primary">{{ __('Konfirmasi jam aktual sebagai Hadir sah') }}</p>
                        <p class="text-sanmal-text-secondary">
                            {{ __('Pasangan Clock In') }} (<span class="font-mono font-medium">{{ $beforeSummary['clockIn'] }}</span>)
                            {{ __('dan Clock Out') }} (<span class="font-mono font-medium">{{ $beforeSummary['clockOut'] }}</span>)
                            {{ __('sudah lengkap. Status akan ditutup menjadi Hadir tanpa mengubah jam aktual.') }}
                        </p>
                    </div>
                @endif

                {{-- TAB: UBAH STATUS NON-KEHADIRAN --}}
                @if (array_key_exists('change_status', $tabs))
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

@if ($reopenModal)
    <div x-data x-init="$nextTick(() => $dispatch('modal-show', { name: @js($modalName) }))"></div>
@endif
