@php
    use App\Policies\OvertimeRequestPolicy;
    use App\Presentation\OvertimeRequestPresentation;

    $presentation = OvertimeRequestPresentation::for($overtimeRequest);
    $policy = app(OvertimeRequestPolicy::class);
    $currentUser = auth()->user();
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

        <x-admin.shared.flash-message />

        <x-admin.pengajuan.overtime-summary-card
            :overtime-request="$overtimeRequest"
            :has-final-times="$presentation->hasFinalTimes"
            :final-minutes="$presentation->finalMinutes"
            :final-range-label="$presentation->finalRangeLabel"
            :is-cancelled="$presentation->isCancelled"
            :is-photo-exception-without-times="$presentation->isPhotoExceptionWithoutTimes"
        />

        <x-admin.pengajuan.overtime-details-card
            :overtime-request="$overtimeRequest"
            :tz="$presentation->timezone"
            :tz-abbr="$presentation->timezoneAbbreviation"
        />

        {{-- Panel Aksi Admin --}}
        <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
            <div>
                <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aksi Admin') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                    {{ __('Tentukan persetujuan, konfirmasi durasi aktual, atau sesuaikan rentang jam lembur jika diperlukan.') }}
                </p>
            </div>

            @if ($policy->isOwn($currentUser, $overtimeRequest))
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    {{ __('Anda tidak dapat memproses atau mengoreksi pengajuan lembur milik sendiri.') }}
                </p>
            @elseif (! $policy->hasAnyAction($currentUser, $overtimeRequest))
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    @if ($presentation->isRejected)
                        {{ __('Pengajuan lembur ini sudah ditolak sehingga tidak ada tindakan lanjutan yang dapat dilakukan.') }}
                    @elseif ($presentation->isCancelled)
                        {{ __('Pengajuan lembur ini telah dibatalkan oleh pegawai.') }}
                    @else
                        {{ __('Belum ada tindakan lanjutan yang tersedia untuk status lembur saat ini.') }}
                    @endif
                </p>
            @else
                @if ($presentation->isPending && $presentation->isPhotoExceptionWithoutTimes)
                    <div class="rounded-lg bg-sanmal-warning-surface/50 p-3.5 text-sm text-sanmal-warning-text dark:bg-sanmal-warning-surface/20">
                        {{ __('Lembur tanpa foto yang telah selesai belum memiliki rentang waktu tercatat. Gunakan "Koreksi jam lembur" untuk mengisi jam lembur sekaligus menyelesaikannya, atau tolak pengajuan dengan alasan.') }}
                    </div>
                @endif

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    @if ($policy->approve($currentUser, $overtimeRequest))
                        <flux:modal.trigger name="approve-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-circle" class="w-full sm:w-auto">
                                {{ __('Setujui') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($policy->reject($currentUser, $overtimeRequest))
                        <flux:modal.trigger name="reject-overtime-modal">
                            <x-ui.button type="button" variant="danger" icon="x-circle" class="w-full sm:w-auto">
                                {{ __('Tolak') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($policy->confirmActual($currentUser, $overtimeRequest))
                        <flux:modal.trigger name="confirm-actual-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-badge" class="w-full sm:w-auto">
                                {{ __('Konfirmasi sesuai aktual') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($policy->manualCorrect($currentUser, $overtimeRequest))
                        <flux:modal.trigger name="manual-correction-overtime-modal">
                            <x-ui.button type="button" variant="outline" icon="pencil-square" class="w-full sm:w-auto">
                                {{ __('Koreksi jam lembur') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($policy->allowPhotoException($currentUser, $overtimeRequest))
                        <flux:modal.trigger name="photo-exception-overtime-modal">
                            <x-ui.button type="button" variant="outline" color="red" icon="exclamation-triangle" class="w-full sm:w-auto">
                                {{ __('Beri pengecualian tanpa foto') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif
                </div>
            @endif
        </x-ui.card>

        <x-admin.pengajuan.overtime-action-modals
            :overtime-request="$overtimeRequest"
            :is-own-overtime="$policy->isOwn($currentUser, $overtimeRequest)"
            :can-approve="$policy->approve($currentUser, $overtimeRequest)"
            :can-reject="$policy->reject($currentUser, $overtimeRequest)"
            :can-confirm-actual="$policy->confirmActual($currentUser, $overtimeRequest)"
            :can-manual-correct="$policy->manualCorrect($currentUser, $overtimeRequest)"
            :can-allow-photo-exception="$policy->allowPhotoException($currentUser, $overtimeRequest)"
            :tz-abbr="$presentation->timezoneAbbreviation"
            :final-range-label="$presentation->finalRangeLabel"
            :default-start-local="old('final_start_local', $presentation->defaultStartLocal)"
            :default-end-local="old('final_end_local', $presentation->defaultEndLocal)"
            :default-reason="old('finalization_reason', $presentation->defaultReason)"
            :before-range-text="$presentation->beforeRangeText"
            :before-duration-text="$presentation->beforeDurationText"
            :before-source-text="$presentation->beforeSourceText"
        />
    </x-ui.page>
</x-layouts::app>
