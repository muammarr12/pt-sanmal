<x-layouts::app :title="__('Detail Pengajuan Lembur')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail pengajuan lembur')"
            :description="$overtimeRequest->employee->user->name"
        >
            <x-ui.badge :color="$overtimeRequest->approval_status->badgeColor()" :data-status-token="$overtimeRequest->approval_status->presentationToken()">
                {{ $overtimeRequest->approval_status->label() }}
            </x-ui.badge>

            <x-ui.badge :color="$overtimeRequest->state->badgeColor()" :data-status-token="$overtimeRequest->state->presentationToken()">
                {{ $overtimeRequest->state->label() }}
            </x-ui.badge>

            <x-ui.button
                href="{{ route('admin.overtime-requests.index') }}"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
            <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rincian lembur') }}</h2>

            <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.metadata-item :label="__('Waktu mulai terjadwal')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->scheduledStartLocal()->format('d M Y, H:i T') }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Waktu selesai terjadwal (data lama)')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->scheduledEndLocal()?->format('d M Y, H:i T') ?? '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Waktu aktual mulai')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->startRecord?->effectiveRecordedAtLocal()->format('d M Y, H:i T') ?? '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Waktu foto konfirmasi')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->photo_confirmed_at?->setTimezone($overtimeRequest->timezone)->format('d M Y, H:i T') ?? '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Clock-in terkait')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->clockInRecord?->effectiveRecordedAtLocal()->format('d M Y, H:i') ?? '—' }}
                </x-ui.metadata-item>

                <x-ui.metadata-item :label="__('Clock-out terkait')" value-class="mt-1 font-medium sanmal-numeric">
                    {{ $overtimeRequest->clockOutRecord?->effectiveRecordedAtLocal()->format('d M Y, H:i') ?? '—' }}
                </x-ui.metadata-item>
            </dl>

            @if (filled($overtimeRequest->reason))
                <div class="space-y-1.5 rounded-2xl bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Alasan') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-primary)]">{{ $overtimeRequest->reason }}</p>
                </div>
            @endif

            @if ($overtimeRequest->decision_note)
                <div class="space-y-1.5 rounded-2xl bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan keputusan') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->decision_note }}</p>
                </div>
            @endif

            @if ($overtimeRequest->photo_exception_reason)
                <div class="space-y-1.5 rounded-2xl bg-sanmal-warning-surface/50 p-4 dark:bg-sanmal-warning-surface/20">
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

        @if ($overtimeRequest->finalized_at)
            <x-ui.card padding="p-5 sm:p-6" class="space-y-4 bg-sanmal-success-surface">
                <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rentang waktu final') }}</h2>
                <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                    <x-ui.metadata-item :label="__('Sumber')" value-class="font-medium">
                        {{ ucfirst($overtimeRequest->finalization_source) }}
                    </x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Diputuskan pada')" value-class="font-medium sanmal-numeric">
                        {{ $overtimeRequest->finalized_at->setTimezone($overtimeRequest->timezone)->format('d M Y, H:i') }}
                    </x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Mulai final')" value-class="font-medium sanmal-numeric">
                        {{ $overtimeRequest->final_start_at?->setTimezone($overtimeRequest->timezone)->format('d M Y, H:i') ?? '—' }}
                    </x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Selesai final')" value-class="font-medium sanmal-numeric">
                        {{ $overtimeRequest->final_end_at?->setTimezone($overtimeRequest->timezone)->format('d M Y, H:i') ?? '—' }}
                    </x-ui.metadata-item>
                </dl>
                <p class="whitespace-pre-line text-sm leading-relaxed">{{ $overtimeRequest->finalization_reason }}</p>
            </x-ui.card>
        @endif

        @if ($overtimeRequest->clock_out_record_id)
            <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Finalisasi rentang lembur') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->scheduled_end_at ? __('Pilih rentang jadwal lama, aktual, atau koreksi manual. Data event asli tidak akan diubah. Alasan wajib dicatat.') : __('Jadwal baru hanya menyimpan waktu mulai. Pilih waktu aktual atau koreksi manual untuk menetapkan rentang final. Data event asli tidak akan diubah.') }}</p>
                </div>

                <form method="POST" action="{{ route('admin.overtime-requests.finalize', $overtimeRequest) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-ui.select
                        name="finalization_source"
                        :label="__('Sumber waktu final')"
                        required
                    >
                        @if ($overtimeRequest->scheduled_end_at)
                            <flux:select.option value="scheduled" :selected="old('finalization_source', $overtimeRequest->finalization_source) === 'scheduled'">{{ __('Gunakan rentang jadwal lama') }}</flux:select.option>
                        @endif
                        <flux:select.option value="actual" :selected="old('finalization_source', $overtimeRequest->finalization_source) === 'actual'">{{ __('Gunakan aktual') }}</flux:select.option>
                        <flux:select.option value="manual" :selected="old('finalization_source', $overtimeRequest->finalization_source) === 'manual'">{{ __('Koreksi manual') }}</flux:select.option>
                    </x-ui.select>

                    <div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                        <x-ui.input
                            name="final_start_local"
                            type="datetime-local"
                            :label="__('Mulai manual')"
                            :value="old('final_start_local', $overtimeRequest->final_start_at?->setTimezone($overtimeRequest->timezone)->format('Y-m-d\\TH:i'))"
                        />
                        <x-ui.input
                            name="final_end_local"
                            type="datetime-local"
                            :label="__('Selesai manual')"
                            :value="old('final_end_local', $overtimeRequest->final_end_at?->setTimezone($overtimeRequest->timezone)->format('Y-m-d\\TH:i'))"
                        />
                    </div>

                    <x-ui.textarea
                        name="finalization_reason"
                        :label="__('Alasan finalisasi (wajib)')"
                        rows="3"
                        required
                    >{{ old('finalization_reason', $overtimeRequest->finalization_reason) }}</x-ui.textarea>

                    <div class="pt-1">
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Simpan rentang final') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if ($overtimeRequest->approval_status->value === 'pending')
            <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Keputusan admin') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ __('Pilih keputusan dan tambahkan catatan bila perlu.') }}</p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.overtime-requests.decide', $overtimeRequest) }}"
                    class="flex flex-col gap-4"
                >
                    @csrf

                    <x-ui.select name="decision" :label="__('Keputusan')" required>
                        <flux:select.option value="" :selected="blank(old('decision'))">{{ __('Pilih keputusan') }}</flux:select.option>
                        <flux:select.option value="approved" :selected="old('decision') === 'approved'">{{ __('Setujui') }}</flux:select.option>
                        <flux:select.option value="rejected" :selected="old('decision') === 'rejected'">{{ __('Tolak') }}</flux:select.option>
                    </x-ui.select>

                    <x-ui.textarea
                        name="decision_note"
                        :label="__('Catatan (opsional)')"
                        rows="2"
                    >{{ old('decision_note') }}</x-ui.textarea>

                    <div class="pt-1">
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">
                            {{ __('Simpan keputusan') }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if (in_array($overtimeRequest->state->value, ['scheduled', 'awaiting_photo'], true) && ! $overtimeRequest->start_record_id)
            <x-ui.card padding="p-5 sm:p-6" class="space-y-4 bg-sanmal-warning-surface">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Pengecualian foto mulai lembur') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                        {{ __('Gunakan hanya setelah verifikasi manual jika pegawai benar-benar lupa mengambil foto. Alasan akan masuk ke audit.') }}
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.overtime-requests.photo-exception', $overtimeRequest) }}"
                    class="flex flex-col gap-3"
                >
                    @csrf

                    <x-ui.textarea
                        name="photo_exception_reason"
                        :label="__('Alasan pengecualian (wajib)')"
                        required
                        minlength="5"
                        rows="3"
                    >{{ old('photo_exception_reason') }}</x-ui.textarea>

                    <div class="pt-1">
                        <x-ui.button type="submit" variant="danger" class="w-full sm:w-auto">
                            {{ __('Catat pengecualian foto') }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
