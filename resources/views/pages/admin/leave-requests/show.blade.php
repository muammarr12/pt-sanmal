<x-layouts::app :title="__('Detail Permohonan')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail Permohonan')"
            :description="__('Tinjau rincian pengajuan dan tentukan keputusan.')"
        >
            <x-ui.badge :color="$leaveRequest->status->badgeColor()" size="lg">
                {{ $leaveRequest->status->label() }}
            </x-ui.badge>
            <x-ui.button href="{{ route('admin.leave-requests.index') }}" variant="outline" icon="arrow-left">
                {{ __('Kembali ke daftar') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
            <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rincian permohonan') }}</h2>

            <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.metadata-item
                    :label="__('Pegawai')"
                    value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                >
                    {{ $leaveRequest->employee?->user?->name ?? 'Pegawai #'.$leaveRequest->employee_id }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Jenis Permohonan')"
                    value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                >
                    {{ $leaveRequest->leaveType?->name ?? '—' }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Periode Tanggal')"
                    value-class="mt-1 font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
                >
                    {{ $leaveRequest->start_date->format('d/m/Y') }} &ndash; {{ $leaveRequest->end_date->format('d/m/Y') }}
                </x-ui.metadata-item>
                <x-ui.metadata-item
                    :label="__('Waktu Pengajuan')"
                    value-class="mt-1 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]"
                >
                    {{ $leaveRequest->created_at->format('d/m/Y H:i') }}
                </x-ui.metadata-item>

                <div class="space-y-1.5 rounded-2xl bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Alasan') }}</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $leaveRequest->reason }}</p>
                </div>

                @if ($leaveRequest->attachment_path)
                    <x-ui.metadata-item
                        :label="__('Lampiran')"
                        value-class="mt-1"
                        class="sm:col-span-2"
                    >
                        <x-ui.button href="{{ route('admin.leave-requests.attachment', $leaveRequest) }}" size="sm" icon="arrow-down-tray" variant="outline">
                            {{ __('Unduh lampiran') }} ({{ basename($leaveRequest->attachment_path) }})
                        </x-ui.button>
                    </x-ui.metadata-item>
                @endif
                @if ($leaveRequest->decision_note)
                    <x-ui.metadata-item
                        :label="__('Catatan Keputusan')"
                        value-class="mt-1 text-sm italic text-[var(--sanmal-text-secondary)]"
                        class="sm:col-span-2"
                    >
                        {{ $leaveRequest->decision_note }}
                    </x-ui.metadata-item>
                @endif
            </dl>
        </x-ui.card>

        @if ($leaveRequest->isPending())
            <x-ui.card padding="p-5 sm:p-6" class="space-y-5">
                <div>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Keputusan Admin') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ __('Pilih keputusan dan tambahkan catatan bila perlu.') }}</p>
                </div>

                <form id="decision-form" method="POST" action="{{ route('admin.leave-requests.decide', $leaveRequest) }}" class="space-y-4">
                    @csrf

                    <x-ui.select name="decision" :label="__('Keputusan')" required>
                        <flux:select.option value="" :selected="blank(old('decision'))">{{ __('Pilih keputusan') }}</flux:select.option>
                        <flux:select.option value="approved" :selected="old('decision') === 'approved'">{{ __('Setujui') }}</flux:select.option>
                        <flux:select.option value="rejected" :selected="old('decision') === 'rejected'">{{ __('Tolak') }}</flux:select.option>
                    </x-ui.select>

                    <x-ui.textarea
                        name="decision_note"
                        :label="__('Catatan (opsional)')"
                        rows="3"
                        maxlength="2000"
                        :placeholder="__('Tuliskan catatan persetujuan atau penolakan...')"
                    >{{ old('decision_note') }}</x-ui.textarea>

                    <p class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                        {{ __('Jika terdapat absensi aktual atau permohonan lain yang tumpang tindih, rekap harian akan menandainya sebagai perlu ditinjau.') }}
                    </p>

                    <div class="flex pt-1 sm:justify-end">
                        <flux:modal.trigger name="confirm-decision">
                            <x-ui.button variant="primary" class="w-full sm:w-auto">{{ __('Simpan keputusan') }}</x-ui.button>
                        </flux:modal.trigger>
                    </div>

                    <flux:modal name="confirm-decision" class="max-w-md">
                        <div class="space-y-4">
                            <flux:heading size="lg">{{ __('Konfirmasi Keputusan') }}</flux:heading>
                            <flux:text>{{ __('Apakah Anda yakin ingin memproses dan menyimpan keputusan untuk permohonan ini?') }}</flux:text>
                            <div class="flex flex-col-reverse justify-end gap-2 pt-2 sm:flex-row">
                                <flux:modal.close>
                                    <x-ui.button variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                                </flux:modal.close>
                                <x-ui.button variant="primary" class="w-full sm:w-auto" onclick="document.getElementById('decision-form').submit();">
                                    {{ __('Ya, Simpan') }}
                                </x-ui.button>
                            </div>
                        </div>
                    </flux:modal>
                </form>
            </x-ui.card>
        @else
            <x-ui.card padding="p-5" class="text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                {{ __('Permohonan sudah diproses oleh :name pada :date.', [
                    'name' => $leaveRequest->decidedBy?->name ?? 'admin',
                    'date' => $leaveRequest->decided_at?->format('d/m/Y H:i') ?? '—',
                ]) }}
            </x-ui.card>
        @endif
    </x-ui.page>
</x-layouts::app>
