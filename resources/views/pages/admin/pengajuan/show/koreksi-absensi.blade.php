<x-layouts::app :title="__('Detail Koreksi Absensi')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail Koreksi Absensi')"
            :description="$correction->employee?->user?->name ?? 'Pegawai #'.$correction->employee_id"
        >
            <x-ui.button href="{{ route('admin.pengajuan', ['tab' => 'koreksi-absensi']) }}" variant="outline" icon="arrow-left">
                {{ __('Kembali ke Daftar Koreksi') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="space-y-6">
            <section aria-labelledby="correction-summary-heading" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="correction-summary-heading" class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Ringkasan permohonan') }}</h2>
                    <x-ui.status-badge :status="$correction->status" />
                </div>

                <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                    <x-ui.metadata-item :label="__('Tanggal')" value-class="sanmal-numeric">
                        {{ $correction->attendance_date->format('d M Y') }}
                    </x-ui.metadata-item>
                    <x-ui.metadata-item :label="__('Jenis')">
                        {{ match($correction->requested_type) { \App\Enums\AttendanceType::ClockIn => __('Clock In'), \App\Enums\AttendanceType::ClockOut => __('Clock Out'), default => $correction->requested_type?->label() ?? '—' } }}
                    </x-ui.metadata-item>
                    @if ($correction->sessionAnchor)
                        <x-ui.metadata-item :label="__('Anchor sesi Clock In')" value-class="sanmal-numeric">
                            #{{ $correction->sessionAnchor->id }} · {{ $correction->sessionAnchor->recordedAtLocal()->format('d M Y H:i T') }}
                        </x-ui.metadata-item>
                    @endif
                    @if ($correction->attendanceRecord)
                        <x-ui.metadata-item :label="__('Waktu bukti asli (immutable)')" value-class="sanmal-numeric">
                            {{ $correction->attendanceRecord->recordedAtLocal()->format('d M Y H:i T') }}
                        </x-ui.metadata-item>
                    @endif
                    @php
                        $requestedTimezone = $correction->sessionAnchor?->timezone ?? $correction->attendanceRecord?->timezone ?? $correction->timezone;
                    @endphp
                    <x-ui.metadata-item :label="__('Waktu yang diminta')" value-class="sanmal-numeric">
                        {{ \App\Support\DisplayDateTime::dateTime($correction->requested_recorded_at, $requestedTimezone) }}
                    </x-ui.metadata-item>
                </dl>
            </section>

            @php
                $snapshotRecord = $correction->sessionAnchor ?? $correction->attendanceRecord;
@endphp
            @if ($snapshotRecord)
                <section aria-labelledby="correction-snapshot-heading" class="space-y-3 rounded-lg bg-sanmal-surface-secondary/70 p-4 dark:bg-sanmal-surface-secondary-dark/60 sm:p-5">
                    <h3 id="correction-snapshot-heading" class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Identitas pekerjaan saat Clock In') }}</h3>
                    <dl class="grid gap-3 text-sm sm:grid-cols-2 sm:gap-4">
                        @if ($snapshotRecord->client_name_snapshot)
                            <x-ui.metadata-item :label="__('Client')" label-class="text-[var(--sanmal-text-muted)]" value-class="text-[var(--sanmal-text-primary)]">
                                {{ $snapshotRecord->client_code_snapshot ? $snapshotRecord->client_code_snapshot.' · ' : '' }}{{ $snapshotRecord->client_name_snapshot }}
                            </x-ui.metadata-item>
                        @endif
                        @if ($snapshotRecord->project_name_snapshot)
                            <x-ui.metadata-item :label="__('Proyek')" label-class="text-[var(--sanmal-text-muted)]" value-class="text-[var(--sanmal-text-primary)]">
                                {{ $snapshotRecord->project_code_snapshot ? $snapshotRecord->project_code_snapshot.' · ' : '' }}{{ $snapshotRecord->project_name_snapshot }}
                            </x-ui.metadata-item>
                        @endif
                        @if ($snapshotRecord->location_name_snapshot)
                            <x-ui.metadata-item :label="__('Lokasi')" label-class="text-[var(--sanmal-text-muted)]" value-class="text-[var(--sanmal-text-primary)]">
                                {{ $snapshotRecord->location_name_snapshot }}
                            </x-ui.metadata-item>
                        @endif
                        <x-ui.metadata-item :label="__('Sumber snapshot')" label-class="text-[var(--sanmal-text-muted)]" value-class="text-[var(--sanmal-text-primary)]">
                            {{ $snapshotRecord->snapshot_source === \App\Enums\SnapshotSource::MigrationBackfill ? __('Backfill migrasi (baseline data master)') : ($snapshotRecord->snapshot_source === \App\Enums\SnapshotSource::ClockIn ? __('Diambil saat Clock In') : ($snapshotRecord->snapshot_source?->label() ?? '—')) }}
                        </x-ui.metadata-item>
                    </dl>
                </section>
            @endif

            @if ($correction->status === \App\Enums\AttendanceCorrectionStatus::Approved && $correction->attendanceRecord)
                <section aria-labelledby="correction-effective-heading" class="space-y-2">
                    <h3 id="correction-effective-heading" class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Waktu efektif saat ini') }}</h3>
                    <p class="sanmal-numeric">{{ $correction->attendanceRecord->effectiveRecordedAtLocal()->format('d M Y H:i T') }}</p>
                    @if ($correction->attendanceRecord->approvedCorrection?->is($correction))
                        <flux:callout variant="success" icon="check-circle" class="mt-3">
                            <flux:callout.text>{{ __('Permohonan ini menjadi koreksi terakhir yang menentukan waktu efektif. Timestamp bukti asli tetap tersimpan tanpa perubahan.') }}</flux:callout.text>
                        </flux:callout>
                    @else
                        <flux:callout variant="warning" icon="information-circle" class="mt-3">
                            <flux:callout.text>{{ __('Permohonan ini pernah disetujui, tetapi sudah ada koreksi yang lebih baru. Waktu efektif saat ini mengikuti koreksi terakhir.') }}</flux:callout.text>
                        </flux:callout>
                    @endif
                </section>
            @endif

            @php
                $generated = $correction->generatedAttendanceRecords->first();
            @endphp
            @if ($generated)
                <flux:callout variant="success" icon="check-circle">
                    <flux:callout.text>
                        {{ __('Event Clock Out baru #') }}{{ $generated->id }}{{ __(' dibuat dan ditautkan ke sesi asli.') }}
                        {{ __('Waktu efektif event:') }} <span class="sanmal-numeric">{{ $generated->effectiveRecordedAtLocal()->format('d M Y H:i T') }}</span>
                    </flux:callout.text>
                </flux:callout>
            @endif

            <section aria-labelledby="correction-reason-heading" class="space-y-2">
                <h3 id="correction-reason-heading" class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Alasan pegawai') }}</h3>
                <p class="whitespace-pre-line leading-relaxed text-[var(--sanmal-text-primary)]">{{ $correction->reason }}</p>
            </section>

            @if ($correction->review_note)
                <section aria-labelledby="correction-review-note-heading" class="space-y-2">
                    <h3 id="correction-review-note-heading" class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan peninjau') }}</h3>
                    <p class="leading-relaxed text-[var(--sanmal-text-primary)]">{{ $correction->review_note }}</p>
                </section>
            @endif

            @if ($correction->attachment_path)
                <div class="pt-1">
                    <x-ui.button href="{{ route('admin.koreksi-absensi.attachment', $correction) }}" variant="outline" icon="paper-clip">
                        {{ __('Unduh lampiran') }}
                    </x-ui.button>
                </div>
            @endif
        </x-ui.card>

        @if ($correction->status === \App\Enums\AttendanceCorrectionStatus::Pending)
            <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Keputusan peninjau') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ __('Pilih keputusan dan tambahkan catatan. Catatan wajib diisi saat keputusan ditolak (minimal 5 karakter). Keputusan langsung tersimpan setelah formulir dikirim.') }}</p>
                </div>

                <form method="POST" action="{{ route('admin.koreksi-absensi.decide', $correction) }}" class="space-y-4">
                    @csrf
                    <x-ui.select name="decision" :label="__('Keputusan')" required>
                        <flux:select.option value="approved" :selected="old('decision') === 'approved'">{{ __('Setujui') }}</flux:select.option>
                        <flux:select.option value="rejected" :selected="old('decision') === 'rejected'">{{ __('Tolak') }}</flux:select.option>
                    </x-ui.select>

                    <x-ui.textarea
                        name="review_note"
                        :label="__('Catatan peninjau')"
                        :description="__('Wajib diisi saat keputusan ditolak, minimal 5 karakter.')"
                        :rows="3"
                    >{{ old('review_note') }}</x-ui.textarea>

                    <div class="flex flex-col gap-2 pt-1 sm:flex-row sm:justify-end">
                        <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Simpan keputusan') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
