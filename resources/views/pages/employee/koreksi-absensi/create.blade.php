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
                : __('Pilih event yang ingin dikoreksi. Untuk Clock Out yang terlupa, pilih sesi Clock In yang masih terbuka.')"
        >
            <x-ui.button href="{{ $backUrl }}" variant="ghost" icon="arrow-left" size="sm">{{ $isContextual ? __('Kembali ke riwayat') : __('Kembali') }}</x-ui.button>
        </x-ui.page-header>

        @if ($errors->any())
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>{{ __('Permohonan belum dapat dikirim') }}</flux:callout.heading>
                <flux:callout.text>{{ $errors->first() }}</flux:callout.text>
            </flux:callout>
        @endif

        <x-ui.card padding="p-4 sm:p-6">
            <form method="POST" action="{{ route('koreksi-absensi.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                @if ($isRecordMode)
                    {{-- MODE 1: koreksi waktu event dari Riwayat Absensi. --}}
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
                @elseif ($isForgotMode)
                    {{-- MODE 2: lupa Clock Out untuk sesi yang masih terbuka. --}}
                    <input type="hidden" name="requested_type" value="clock_out">
                    <input type="hidden" name="session_anchor_id" value="{{ $forgotSession->id }}">

                    <div data-testid="correction-target" class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary p-3 text-sm">
                        <p class="text-xs text-sanmal-text-muted">{{ __('Lupa absen pulang (Clock Out)') }}</p>
                        <p class="mt-1 font-medium text-sanmal-text-primary">
                            {{ __('Sesi masuk') }}: {{ $forgotSession->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}
                        </p>
                        <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Isi jam pulang yang sebenarnya di bawah.') }}</p>
                    </div>
                @else
                    {{-- MODE LAMA (akses langsung tanpa parameter): tidak diubah. --}}
                    <x-ui.select name="requested_type" :label="__('Jenis event')" required>
                        <flux:select.option value="clock_in" :selected="old('requested_type') === 'clock_in'">Clock In</flux:select.option>
                        <flux:select.option value="clock_out" :selected="old('requested_type', 'clock_out') === 'clock_out'">Clock Out</flux:select.option>
                    </x-ui.select>

                    <x-ui.select
                        name="attendance_record_id"
                        :label="__('Event absensi yang sudah tercatat (opsional)')"
                    >
                        <flux:select.option value="">{{ __('Kosongkan untuk Clock Out yang terlupa') }}</flux:select.option>
                        @foreach ($records as $record)
                            <flux:select.option value="{{ $record->id }}" :selected="(string) old('attendance_record_id') === (string) $record->id">
                                #{{ $record->id }} · {{ $record->type->value === 'clock_in' ? 'Clock In' : 'Clock Out' }} · {{ $record->recordedAtLocal()->format('d/m/Y H:i') }}
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>

                    @if ($openSession)
                        <input type="hidden" name="session_anchor_id" value="{{ $openSession->id }}">
                        <flux:callout variant="info">
                            {{ __('Sesi terbuka: Clock In #') }}{{ $openSession->id }} · {{ $openSession->recordedAtLocal()->format('d/m/Y H:i') }}. {{ __('Untuk lupa Clock Out, kosongkan event di atas dan pilih Clock Out.') }}
                        </flux:callout>
                    @else
                        <flux:text class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Tidak ada sesi terbuka untuk pengajuan Clock Out yang terlupa.') }}</flux:text>
                    @endif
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
    </x-ui.page>
</x-layouts::app>
