<x-layouts::app :title="__('Ajukan Koreksi Absensi')">
    @php
        $isRecordMode = $selectedRecord !== null;
        $isForgotMode = ! $isRecordMode && $forgotSession !== null;
        $isContextual = $isRecordMode || $isForgotMode;
        $backUrl = $isContextual ? route('riwayat-absensi.index') : route('permohonan.index');
        $prefillLocal = $selectedRecord?->effectiveRecordedAtLocal()->format('Y-m-d\TH:i');
    @endphp

    <x-ui.page max-width="2xl" gap="5">
        <x-ui.page-header
            :title="__('Ajukan Koreksi Absensi')"
            :description="$isContextual
                ? __('Periksa event di bawah, lalu isi waktu yang benar dan alasan koreksi.')
                : __('Koreksi absensi diajukan dari Riwayat Absensi.')"
        >
            <x-ui.button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" size="sm">{{ $isContextual ? __('Kembali ke riwayat') : __('Kembali') }}</x-ui.button>
        </x-ui.page-header>

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('Permohonan belum dapat dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
            </flux:callout>
        @endif

        @if (! $isContextual)
            <div data-testid="correction-guide">
                <x-ui.card padding="p-4 sm:p-6">
                    <div class="space-y-3 text-sm">
                        <p class="font-medium text-sanmal-text-primary">{{ __('Pilih event dari Riwayat Absensi') }}</p>
                        <flux:text class="text-sanmal-text-secondary">{{ __('Buka Riwayat Absensi, pilih event yang salah atau terlewat, lalu tekan tombol "Ajukan koreksi absensi" pada detail event.') }}</flux:text>
                        <x-ui.button href="{{ route('riwayat-absensi.index') }}" variant="primary">{{ __('Buka Riwayat Absensi') }}</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @else
            <x-ui.card padding="p-4 sm:p-6">
                <form method="POST" action="{{ route('koreksi-absensi.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    @if ($isRecordMode)
                        {{-- Koreksi waktu event dari Riwayat Absensi (Clock In, Mulai lembur, Clock Out). --}}
                        <input type="hidden" name="requested_type" value="{{ $selectedRecord->type->value }}">
                        <input type="hidden" name="attendance_record_id" value="{{ $selectedRecord->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Event yang dikoreksi') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ $selectedRecord->type->label() }} · {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('d M Y') }}
                            </p>
                            <p class="mt-1 sanmal-numeric text-sanmal-text-secondary">
                                {{ __('Waktu saat ini') }}: {{ $selectedRecord->effectiveRecordedAtLocal()->translatedFormat('H:i') }}
                            </p>
                            @if ($selectedRecord->approvedCorrection)
                                <p class="mt-1 text-xs text-sanmal-text-muted">
                                    {{ __('Waktu awal tercatat') }}: {{ $selectedRecord->recordedAtLocal()->translatedFormat('H:i') }}
                                </p>
                            @endif
                        </div>
                    @else
                        {{-- Lupa Clock Out untuk sesi yang masih terbuka. --}}
                        <input type="hidden" name="requested_type" value="clock_out">
                        <input type="hidden" name="session_anchor_id" value="{{ $forgotSession->id }}">

                        <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                            <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen pulang (Clock Out)') }}</p>
                            <p class="mt-1 font-medium text-sanmal-text-primary">
                                {{ __('Sesi masuk') }}: {{ $forgotSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                            </p>
                            <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam pulang yang sebenarnya di bawah.') }}</p>
                        </div>
                    @endif

                    <x-ui.input
                        name="requested_recorded_at_local"
                        :label="$isForgotMode ? __('Waktu pulang yang benar (waktu lokal sesi)') : __('Waktu yang benar (waktu lokal sesi)')"
                        type="datetime-local"
                        :value="old('requested_recorded_at_local', $prefillLocal)"
                        required
                    />

                    <x-ui.textarea
                        name="reason"
                        :label="__('Alasan')"
                        rows="4"
                        required
                        maxlength="2000"
                    >{{ old('reason') }}</x-ui.textarea>

                    <x-ui.input
                        name="attachment"
                        :label="__('Lampiran (opsional)')"
                        :description="__('JPG, PNG, atau PDF maksimal 1 MB.')"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                    />

                    <div class="flex justify-end gap-2 border-t border-sanmal-border pt-4">
                        <x-ui.button href="{{ $backUrl }}" variant="ghost">{{ __('Batal') }}</x-ui.button>
                        <x-ui.button type="submit" variant="primary">{{ __('Kirim koreksi') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
