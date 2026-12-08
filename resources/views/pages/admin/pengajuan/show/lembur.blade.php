@php
    use App\Enums\AppTimezone;
    use App\Enums\OvertimeApprovalStatus;
    use App\Enums\OvertimeState;

    $tz = $overtimeRequest->timezone ?: (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
    $tzAbbr = AppTimezone::abbreviationFor($tz);

    $hasFinalTimes = $overtimeRequest->final_start_at !== null
        && $overtimeRequest->final_end_at !== null
        && $overtimeRequest->final_end_at->gt($overtimeRequest->final_start_at);

    $finalStartLocal = $hasFinalTimes ? $overtimeRequest->final_start_at->copy()->setTimezone($tz) : null;
    $finalEndLocal = $hasFinalTimes ? $overtimeRequest->final_end_at->copy()->setTimezone($tz) : null;
    $finalMinutes = $hasFinalTimes ? (int) $overtimeRequest->final_start_at->diffInMinutes($overtimeRequest->final_end_at) : null;

    $finalRangeLabel = null;
    if ($finalStartLocal && $finalEndLocal) {
        $sameLocalDay = $finalStartLocal->toDateString() === $finalEndLocal->toDateString();
        $finalRangeLabel = $sameLocalDay
            ? $finalStartLocal->locale('id')->translatedFormat('d M Y, H:i').' – '.$finalEndLocal->locale('id')->translatedFormat('H:i').' '.$tzAbbr
            : $finalStartLocal->locale('id')->translatedFormat('d M Y, H:i').' – '.$finalEndLocal->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr;
    }

    $isOwnOvertime = $overtimeRequest->employee?->user_id === auth()->id();
    $isCancelled = $overtimeRequest->state === OvertimeState::Cancelled;
    $isRejected = $overtimeRequest->approval_status === OvertimeApprovalStatus::Rejected;
    $isApproved = $overtimeRequest->approval_status === OvertimeApprovalStatus::Approved;
    $isPending = $overtimeRequest->approval_status === OvertimeApprovalStatus::Pending && ! $isCancelled;

    $isPhotoExceptionWithoutTimes = $overtimeRequest->clock_out_record_id !== null && ! $hasFinalTimes;
    $canApprove = $isPending && ! $isPhotoExceptionWithoutTimes;
    $canReject = $isPending;
    $canConfirmActual = $isApproved && $overtimeRequest->state === OvertimeState::NeedsReview && $hasFinalTimes;
    $canManualCorrect = $overtimeRequest->clock_out_record_id !== null && ! $isCancelled && ! $isRejected;
    $canAllowPhotoException = in_array($overtimeRequest->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
        && $overtimeRequest->start_record_id === null
        && ! $isRejected;

    $hasAnyAction = ! $isOwnOvertime && ($canApprove || $canReject || $canConfirmActual || $canManualCorrect || $canAllowPhotoException);

    $defaultStartLocal = (string) old(
        'final_start_local',
        ($overtimeRequest->final_start_at ?? $overtimeRequest->startRecord?->effectiveRecordedAt())
            ?->copy()
            ->setTimezone($tz)
            ->format('Y-m-d\TH:i') ?? '',
    );
    $defaultEndLocal = (string) old(
        'final_end_local',
        ($overtimeRequest->final_end_at ?? $overtimeRequest->clockOutRecord?->effectiveRecordedAt())
            ?->copy()
            ->setTimezone($tz)
            ->format('Y-m-d\TH:i') ?? '',
    );
    $defaultReason = (string) old('finalization_reason', $overtimeRequest->finalization_reason ?? '');
    $beforeRangeText = $finalRangeLabel ?? __('Belum tercatat');
    $beforeDurationText = $finalMinutes !== null ? intdiv($finalMinutes, 60).'j '.($finalMinutes % 60).'m' : '—';
    $beforeSourceText = $overtimeRequest->finalization_source?->label() ?? '—';
@endphp

<x-layouts::app :title="__('Detail Pengajuan Lembur')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail pengajuan lembur')"
            :description="$overtimeRequest->employee?->user?->name ?? 'Pegawai #'.$overtimeRequest->employee_id"
        >
            <x-ui.status-badge :status="$overtimeRequest->approval_status" />

            <x-ui.status-badge :status="$overtimeRequest->state" />

            <x-ui.button
                href="{{ route('admin.pengajuan', ['tab' => 'lembur']) }}"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        {{-- Single summary card: Waktu Lembur Tercatat di Rekap --}}
        <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Waktu Lembur Tercatat di Rekap') }}</h2>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                        {{ __('Nilai pada kartu ini menjadi dasar rekap kehadiran bulanan dan ekspor Excel.') }}
                    </p>
                </div>

                @if ($overtimeRequest->finalization_source)
                    <x-ui.badge color="info" size="sm" icon="clock">
                        {{ $overtimeRequest->finalization_source->label() }}
                    </x-ui.badge>
                @endif
            </div>

            @if ($hasFinalTimes && $finalMinutes !== null)
                <dl class="grid gap-4 sm:grid-cols-3 sm:gap-5">
                    <x-ui.metadata-item :label="__('Rentang waktu tercatat')" value-class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                        {{ $finalRangeLabel }}
                    </x-ui.metadata-item>

                    <x-ui.metadata-item :label="__('Durasi tercatat')" value-class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                        {{ intdiv($finalMinutes, 60) }}j {{ $finalMinutes % 60 }}m
                    </x-ui.metadata-item>

                    <x-ui.metadata-item :label="__('Sumber pencatatan')" value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]">
                        {{ $overtimeRequest->finalization_source?->label() ?? '—' }}
                        @if ($overtimeRequest->finalized_at)
                            <span class="block text-xs font-normal text-[var(--sanmal-text-muted)]">
                                {{ $overtimeRequest->finalizedBy?->name ? __('Oleh :name', ['name' => $overtimeRequest->finalizedBy->name]) : __('Otomatis saat absen pulang') }}
                            </span>
                        @endif
                    </x-ui.metadata-item>
                </dl>

                @if (filled($overtimeRequest->finalization_reason))
                    <div class="space-y-1 rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-secondary-dark/50">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan penyesuaian jam') }}</p>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->finalization_reason }}</p>
                    </div>
                @endif
            @elseif ($isCancelled)
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    {{ __('Pengajuan lembur ini telah dibatalkan sehingga tidak tercatat dalam rekap maupun ekspor Excel.') }}
                </p>
            @elseif ($isPhotoExceptionWithoutTimes)
                <p class="rounded-lg bg-sanmal-warning-surface/50 p-3.5 text-sm text-sanmal-warning-text dark:bg-sanmal-warning-surface/20">
                    {{ __('Rentang waktu lembur belum tercatat karena pegawai mendapat pengecualian foto mulai. Tetapkan rentang waktu melalui Koreksi jam lembur.') }}
                </p>
            @else
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    {{ __('Belum tersedia — waktu lembur akan tercatat otomatis saat pegawai melakukan absen pulang.') }}
                </p>
            @endif
        </x-ui.card>

        {{-- Detail Rincian Lembur --}}
        <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
            <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rincian lembur') }}</h2>

            <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.metadata-item :label="__('Waktu mulai terjadwal')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->scheduledStartLocal()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i') }} {{ $tzAbbr }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Waktu aktual mulai')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->startRecord ? $overtimeRequest->startRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Waktu foto konfirmasi')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->photo_confirmed_at ? $overtimeRequest->photo_confirmed_at->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Clock-in terkait')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->clockInRecord ? $overtimeRequest->clockInRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Clock-out terkait')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->clockOutRecord ? $overtimeRequest->clockOutRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
                </x-ui.metadata-item>

                @if ($overtimeRequest->decided_at)
                    <x-ui.metadata-item :label="__('Keputusan admin')" value-class="mt-1 font-medium sanmal-numeric">
                        {{ $overtimeRequest->decidedBy?->name ?? __('Admin') }} · {{ $overtimeRequest->decided_at->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr }}
                    </x-ui.metadata-item>
                @endif
            </dl>

            @if (filled($overtimeRequest->reason))
                <div class="space-y-1.5 rounded-lg bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Alasan') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-primary)]">{{ $overtimeRequest->reason }}</p>
                </div>
            @endif

            @if ($overtimeRequest->decision_note)
                <div class="space-y-1.5 rounded-lg bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan keputusan') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->decision_note }}</p>
                </div>
            @endif

            @if ($overtimeRequest->photo_exception_reason)
                <div class="space-y-1.5 rounded-lg bg-sanmal-warning-surface/50 p-4 dark:bg-sanmal-warning-surface/20">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sanmal-warning-text">{{ __('Pengecualian foto tercatat') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-sanmal-warning-text">{{ $overtimeRequest->photo_exception_reason }}</p>
                </div>
            @endif

            @if ($overtimeRequest->startRecord?->selfie_path)
                <div class="space-y-2 pt-1">
                    <h3 class="text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Foto mulai lembur') }}</h3>

                    <x-ui.button
                        href="{{ route('admin.attendance.selfie', $overtimeRequest->startRecord) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        variant="outline"
                        icon="photo"
                        class="w-full sm:w-auto"
                    >
                        {{ __('Lihat foto tersimpan') }}
                    </x-ui.button>

                    <p class="text-sm text-[var(--sanmal-text-muted)]">
                        {{ $overtimeRequest->startRecord->address_snapshot ?? __('Alamat tidak tersedia') }}
                    </p>
                </div>
            @endif
        </x-ui.card>

        {{-- Panel Aksi Admin --}}
        <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
            <div>
                <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aksi Admin') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                    {{ __('Tentukan persetujuan, konfirmasi durasi aktual, atau sesuaikan rentang jam lembur jika diperlukan.') }}
                </p>
            </div>

            @if ($isOwnOvertime)
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    {{ __('Anda tidak dapat memproses atau mengoreksi pengajuan lembur milik sendiri.') }}
                </p>
            @elseif (! $hasAnyAction)
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    @if ($isRejected)
                        {{ __('Pengajuan lembur ini sudah ditolak sehingga tidak ada tindakan lanjutan yang dapat dilakukan.') }}
                    @elseif ($isCancelled)
                        {{ __('Pengajuan lembur ini telah dibatalkan oleh pegawai.') }}
                    @else
                        {{ __('Belum ada tindakan lanjutan yang tersedia untuk status lembur saat ini.') }}
                    @endif
                </p>
            @else
                @if ($isPending && $isPhotoExceptionWithoutTimes)
                    <div class="rounded-lg bg-sanmal-warning-surface/50 p-3.5 text-sm text-sanmal-warning-text dark:bg-sanmal-warning-surface/20">
                        {{ __('Lembur tanpa foto yang telah selesai belum memiliki rentang waktu tercatat. Gunakan "Koreksi jam lembur" untuk mengisi jam lembur sekaligus menyelesaikannya, atau tolak pengajuan dengan alasan.') }}
                    </div>
                @endif

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    @if ($canApprove)
                        <flux:modal.trigger name="approve-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-circle" class="w-full sm:w-auto">
                                {{ __('Setujui') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canReject)
                        <flux:modal.trigger name="reject-overtime-modal">
                            <x-ui.button type="button" variant="danger" icon="x-circle" class="w-full sm:w-auto">
                                {{ __('Tolak') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canConfirmActual)
                        <flux:modal.trigger name="confirm-actual-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-badge" class="w-full sm:w-auto">
                                {{ __('Konfirmasi sesuai aktual') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canManualCorrect)
                        <flux:modal.trigger name="manual-correction-overtime-modal">
                            <x-ui.button type="button" variant="outline" icon="pencil-square" class="w-full sm:w-auto">
                                {{ __('Koreksi jam lembur') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canAllowPhotoException)
                        <flux:modal.trigger name="photo-exception-overtime-modal">
                            <x-ui.button type="button" variant="outline" color="red" icon="exclamation-triangle" class="w-full sm:w-auto">
                                {{ __('Beri pengecualian tanpa foto') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif
                </div>
            @endif
        </x-ui.card>

        {{-- Modals --}}
        @if (! $isOwnOvertime && $canApprove)
            <flux:modal name="approve-overtime-modal" class="max-w-md">
                <form method="POST" action="{{ route('admin.lembur.decide', $overtimeRequest) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="approved" />

                    <div>
                        <flux:heading size="lg">{{ __('Konfirmasi persetujuan lembur') }}</flux:heading>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Pengajuan lembur ini akan ditandai Disetujui. Anda dapat menambahkan catatan opsional di bawah.') }}
                        </p>
                    </div>

                    <x-ui.textarea
                        name="decision_note"
                        id="approve_decision_note"
                        :label="__('Catatan persetujuan (opsional)')"
                        rows="3"
                        maxlength="2000"
                    >{{ old('decision') === 'approved' ? old('decision_note') : '' }}</x-ui.textarea>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <flux:modal.close>
                            <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">
                            {{ __('Ya, Setujui') }}
                        </x-ui.button>
                    </div>
                </form>
            </flux:modal>
        @endif

        @if (! $isOwnOvertime && $canReject)
            <flux:modal name="reject-overtime-modal" class="max-w-md">
                <form method="POST" action="{{ route('admin.lembur.decide', $overtimeRequest) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="rejected" />

                    <div>
                        <flux:heading size="lg">{{ __('Konfirmasi penolakan lembur') }}</flux:heading>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Alasan penolakan wajib diisi minimal 5 karakter dan lembur yang ditolak tidak masuk ke total lembur pegawai.') }}
                        </p>
                    </div>

                    <x-ui.textarea
                        name="decision_note"
                        id="reject_decision_note"
                        :label="__('Alasan penolakan (wajib, min. 5 karakter)')"
                        rows="3"
                        minlength="5"
                        maxlength="2000"
                        required
                    >{{ old('decision') === 'rejected' ? old('decision_note') : '' }}</x-ui.textarea>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <flux:modal.close>
                            <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button type="submit" variant="danger" class="w-full sm:w-auto">
                            {{ __('Ya, Tolak') }}
                        </x-ui.button>
                    </div>
                </form>
            </flux:modal>
        @endif

        @if (! $isOwnOvertime && $canConfirmActual)
            <flux:modal name="confirm-actual-overtime-modal" class="max-w-md">
                <form method="POST" action="{{ route('admin.lembur.confirm-actual', $overtimeRequest) }}" class="space-y-4">
                    @csrf

                    <div>
                        <flux:heading size="lg">{{ __('Konfirmasi waktu aktual lembur') }}</flux:heading>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Lembur ini melewati ambang durasi :hours jam. Konfirmasi bahwa rentang waktu aktual (:range, durasi :duration) memang sesuai pelaksanaan di lapangan.', [
                                'hours' => (int) config('attendance.max_overtime_duration_hours', 4),
                                'range' => $finalRangeLabel,
                                'duration' => $beforeDurationText,
                            ]) }}
                        </p>
                    </div>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <flux:modal.close>
                            <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">
                            {{ __('Ya, Konfirmasi sesuai aktual') }}
                        </x-ui.button>
                    </div>
                </form>
            </flux:modal>
        @endif

        @if (! $isOwnOvertime && $canManualCorrect)
            <flux:modal name="manual-correction-overtime-modal" class="max-w-lg">
                <div
                    x-data="{
                        step: 1,
                        start: @js($defaultStartLocal),
                        end: @js($defaultEndLocal),
                        reason: @js($defaultReason),
                        tzAbbr: @js($tzAbbr),
                        clientError: '',
                        syncFromDom() {
                            const startEl = this.$root.querySelector('input[name=final_start_local]');
                            const endEl = this.$root.querySelector('input[name=final_end_local]');
                            if (startEl) this.start = startEl.value || '';
                            if (endEl) this.end = endEl.value || '';
                        },
                        parseLocal(val) {
                            const match = String(val || '').match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/);
                            if (!match) return null;
                            return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]), Number(match[4]), Number(match[5]));
                        },
                        formatLocal(val) {
                            const match = String(val || '').match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/);
                            if (!match) return '—';
                            return `${match[3]}/${match[2]}/${match[1]}, ${match[4]}:${match[5]} ${this.tzAbbr}`;
                        },
                        durationText() {
                            const s = this.parseLocal(this.start);
                            const e = this.parseLocal(this.end);
                            if (!s || !e || e <= s) return '—';
                            const mins = Math.floor((e.getTime() - s.getTime()) / 60000);
                            return `${Math.floor(mins / 60)}j ${mins % 60}m`;
                        },
                        goToSummary() {
                            this.syncFromDom();
                            this.clientError = '';
                            const s = this.parseLocal(this.start);
                            const e = this.parseLocal(this.end);
                            if (!s || !e) {
                                this.clientError = @js(__('Waktu mulai dan selesai wajib diisi.'));
                                return;
                            }
                            if (e <= s) {
                                this.clientError = @js(__('Waktu selesai harus setelah waktu mulai.'));
                                return;
                            }
                            if (String(this.reason || '').trim().length < 5) {
                                this.clientError = @js(__('Alasan koreksi wajib diisi minimal 5 karakter.'));
                                return;
                            }
                            this.step = 2;
                        }
                    }"
                    x-on:modal-show.document="if ($event.detail?.name === 'manual-correction-overtime-modal') { step = 1; clientError = ''; }"
                    x-on:input="if ($event.target?.name === 'final_start_local') start = $event.target.value; if ($event.target?.name === 'final_end_local') end = $event.target.value;"
                    class="space-y-4"
                >
                    <div>
                        <flux:heading size="lg">{{ __('Koreksi jam lembur') }}</flux:heading>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Tetapkan rentang waktu lembur manual dalam zona waktu :tz. Data event absensi asli tetap dipertahankan.', ['tz' => $tzAbbr]) }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.lembur.finalize', $overtimeRequest) }}" class="space-y-4">
                        @csrf

                        <div x-show="step === 1" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-ui.date-picker
                                    mode="datetime"
                                    name="final_start_local"
                                    id="manual_final_start_local"
                                    :label="__('Mulai lembur (:tz)', ['tz' => $tzAbbr])"
                                    :value="$defaultStartLocal"
                                    required
                                />

                                <x-ui.date-picker
                                    mode="datetime"
                                    name="final_end_local"
                                    id="manual_final_end_local"
                                    :label="__('Selesai lembur (:tz)', ['tz' => $tzAbbr])"
                                    :value="$defaultEndLocal"
                                    required
                                />
                            </div>

                            <x-ui.textarea
                                name="finalization_reason"
                                id="manual_finalization_reason"
                                :label="__('Alasan koreksi (wajib, min. 5 karakter)')"
                                rows="3"
                                minlength="5"
                                maxlength="2000"
                                x-model="reason"
                                required
                            >{{ $defaultReason }}</x-ui.textarea>

                            <p x-show="clientError !== ''" x-text="clientError" class="text-sm font-medium text-sanmal-danger-text" role="alert"></p>

                            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                                <flux:modal.close>
                                    <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                                </flux:modal.close>
                                <x-ui.button type="button" variant="primary" x-on:click="goToSummary()" class="w-full sm:w-auto">
                                    {{ __('Lanjut ke ringkasan') }}
                                </x-ui.button>
                            </div>
                        </div>

                        <div x-show="step === 2" x-cloak class="space-y-4">
                            <div class="space-y-3 rounded-xl border border-sanmal-border bg-sanmal-surface-secondary/50 p-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/40">
                                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">
                                    {{ __('Ringkasan perubahan (Sebelum → Sesudah)') }}
                                </p>

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="rounded-lg bg-sanmal-surface-card p-3 dark:bg-sanmal-surface-card-dark">
                                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Sebelum') }}</p>
                                        <p class="mt-1 text-sm font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $beforeRangeText }}</p>
                                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-secondary)]">
                                            {{ __('Durasi') }}: {{ $beforeDurationText }} · {{ $beforeSourceText }}
                                        </p>
                                    </div>

                                    <div class="rounded-lg border border-sanmal-primary/30 bg-sanmal-surface-card p-3 dark:bg-sanmal-surface-card-dark">
                                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Sesudah') }}</p>
                                        <p class="mt-1 text-sm font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                                            <span x-text="formatLocal(start)"></span>
                                            –
                                            <span x-text="formatLocal(end)"></span>
                                        </p>
                                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-secondary)]">
                                            {{ __('Durasi') }}: <span x-text="durationText()"></span> · {{ \App\Enums\OvertimeFinalizationSource::Manual->label() }}
                                        </p>
                                    </div>
                                </div>

                                <div class="text-xs text-[var(--sanmal-text-secondary)]">
                                    <span class="font-medium">{{ __('Alasan') }}:</span>
                                    <span x-text="reason"></span>
                                </div>
                            </div>

                            <p class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                                {{ __('Menyimpan koreksi ini akan menetapkan status lembur menjadi Disetujui dan Selesai, serta menjaga jam manual tetap terpisah dari koreksi jam masuk/pulang.') }}
                            </p>

                            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                                <x-ui.button type="button" variant="outline" x-on:click="step = 1" class="w-full sm:w-auto">
                                    {{ __('Kembali') }}
                                </x-ui.button>
                                <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">
                                    {{ __('Simpan koreksi jam lembur') }}
                                </x-ui.button>
                            </div>
                        </div>
                    </form>
                </div>
            </flux:modal>
        @endif

        @if (! $isOwnOvertime && $canAllowPhotoException)
            <flux:modal name="photo-exception-overtime-modal" class="max-w-md">
                <form method="POST" action="{{ route('admin.lembur.photo-exception', $overtimeRequest) }}" class="space-y-4">
                    @csrf

                    <div>
                        <flux:heading size="lg">{{ __('Beri pengecualian tanpa foto') }}</flux:heading>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Gunakan hanya setelah verifikasi manual jika pegawai benar-benar lupa mengambil foto mulai lembur. Alasan wajib dicatat dalam audit log.') }}
                        </p>
                    </div>

                    <x-ui.textarea
                        name="photo_exception_reason"
                        id="modal_photo_exception_reason"
                        :label="__('Alasan pengecualian (wajib, min. 5 karakter)')"
                        required
                        minlength="5"
                        maxlength="2000"
                        rows="3"
                    >{{ old('photo_exception_reason') }}</x-ui.textarea>

                    <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                        <flux:modal.close>
                            <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                        </flux:modal.close>
                        <x-ui.button type="submit" variant="danger" class="w-full sm:w-auto">
                            {{ __('Ya, Catat pengecualian') }}
                        </x-ui.button>
                    </div>
                </form>
            </flux:modal>
        @endif
    </x-ui.page>
</x-layouts::app>
