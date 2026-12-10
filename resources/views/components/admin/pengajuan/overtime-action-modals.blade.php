@props([
    'overtimeRequest',
    'isOwnOvertime' => false,
    'canApprove' => false,
    'canReject' => false,
    'canConfirmActual' => false,
    'canManualCorrect' => false,
    'canAllowPhotoException' => false,
    'tzAbbr',
    'finalRangeLabel' => null,
    'defaultStartLocal' => '',
    'defaultEndLocal' => '',
    'defaultReason' => '',
    'beforeRangeText' => '',
    'beforeDurationText' => '—',
    'beforeSourceText' => '—',
])

@php
    use App\Enums\OvertimeFinalizationSource;
@endphp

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
                                    {{ __('Durasi') }}: <span x-text="durationText()"></span> · {{ OvertimeFinalizationSource::Manual->label() }}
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
