<x-layouts::app :title="__('Pengajuan Lembur')">
    <x-ui.page max-width="3xl" gap="6">
        <x-ui.page-header
            :title="__('Pengajuan lembur')"
            :description="__('Ajukan waktu mulai lembur sebelum pelaksanaan. Waktu selesai mengikuti clock-out aktual dan dicatat terpisah.')"
        >
            <x-ui.button href="{{ route('absensi') }}" variant="ghost" icon="arrow-left">{{ __('Absensi') }}</x-ui.button>
        </x-ui.page-header>

        <x-ui.flash-message />

        <x-ui.card padding="p-5">
            <flux:heading size="lg">{{ __('Ajukan lembur') }}</flux:heading>
            <flux:text class="mt-1 text-sm">{{ __('Pengajuan dapat dibuat sebelum clock-in, termasuk beberapa hari sebelumnya. Jadwal hanya memerlukan waktu mulai; selesai lembur dicatat saat clock-out.') }}</flux:text>
            <form method="POST" action="{{ route('overtime-requests.store') }}" class="mt-5 flex flex-col gap-4">
                @csrf
                <x-ui.input
                    name="scheduled_start_at"
                    :label="__('Jadwal mulai')"
                    type="datetime-local"
                    :value="old('scheduled_start_at')"
                    required
                />
                <x-ui.textarea
                    name="reason"
                    :label="__('Alasan lembur (opsional)')"
                    rows="3"
                    :placeholder="__('Jika diperlukan, jelaskan pekerjaan yang perlu diselesaikan...')"
                >{{ old('reason') }}</x-ui.textarea>
                @error('form') <flux:text class="text-sm text-sanmal-danger-text ">{{ $message }}</flux:text> @enderror
                <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Kirim pengajuan') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.section id="riwayat-lembur" class="scroll-mt-6">
            <flux:heading size="lg">{{ __('Riwayat pengajuan lembur') }}</flux:heading>
            @forelse ($requests as $request)
                <x-ui.card padding="p-4">
                    <article x-data="{ cancelOvertimeOpen: false }">
                        <header class="flex min-w-0 items-start justify-between gap-3">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-sanmal-brand-blue dark:bg-sanmal-surface-secondary-dark/70 dark:text-sanmal-brand-yellow">
                                    <flux:icon name="clock" class="size-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="break-words font-medium text-[var(--sanmal-text-primary)]">{{ __('Mulai terjadwal:') }} {{ $request->scheduledStartLocal()->format('D, d M Y · H:i') }}</p>
                                    <p class="mt-1.5 inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-md bg-sanmal-surface-secondary px-2 py-1 text-xs text-sanmal-text-secondary dark:bg-sanmal-surface-secondary-dark/70">
                                        <span class="font-medium text-[var(--sanmal-text-primary)]">{{ __('Proses lembur') }}:</span>
                                        <x-ui.badge size="sm" :color="$request->state->badgeColor()" :data-status-token="$request->state->presentationToken()">{{ $request->state->label() }}</x-ui.badge>
                                    </p>
                                    @if ($request->reason)
                                        <p class="mt-2 whitespace-pre-line break-words text-sm text-[var(--sanmal-text-secondary)]">{{ $request->reason }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="shrink-0">
                                <x-ui.badge size="sm" :color="$request->approval_status->badgeColor()" :data-status-token="$request->approval_status->presentationToken()">{{ $request->approval_status->label() }}</x-ui.badge>
                            </div>
                        </header>
                        @if ($request->decision_note)
                            <div class="mt-3 rounded-xl bg-sanmal-surface-secondary/70 p-3 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Catatan admin:') }}</span> {{ $request->decision_note }}
                            </div>
                        @endif
                        @if (in_array($request->state->value, ['scheduled', 'awaiting_photo'], true) && $request->start_record_id === null)
                            <div class="mt-3">
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    color="red"
                                    size="sm"
                                    icon="x-circle"
                                    x-on:click="cancelOvertimeOpen = true"
                                >{{ __('Batalkan Lembur') }}</x-ui.button>
                            </div>
                            <x-ui.modal
                                id="cancel-overtime-{{ $request->id }}"
                                :title="__('Konfirmasi pembatalan lembur')"
                                model="cancelOvertimeOpen"
                                max-width="max-w-md"
                            >
                                <p class="text-sm text-[var(--sanmal-text-secondary)]">
                                    {{ __('Batalkan jadwal lembur ini?') }}
                                </p>
                                <x-slot:actions>
                                    <x-ui.button
                                        type="button"
                                        variant="outline"
                                        x-on:click="cancelOvertimeOpen = false"
                                    >{{ __('Kembali') }}</x-ui.button>
                                    <form method="POST" action="{{ route('overtime-requests.cancel', $request) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button type="submit" variant="primary" color="red">
                                            {{ __('Konfirmasi') }}
                                        </x-ui.button>
                                    </form>
                                </x-slot:actions>
                            </x-ui.modal>
                        @endif
                    </article>
                </x-ui.card>
            @empty
                <x-ui.card padding="p-8" class="text-center">
                    <flux:icon name="clock" class="mx-auto size-8 text-sanmal-brand-blue " />
                    <flux:heading size="md" class="mt-3">{{ __('Belum ada pengajuan lembur') }}</flux:heading>
                    <flux:text class="mt-1">{{ __('Pengajuan yang Anda buat akan muncul di sini.') }}</flux:text>
                </x-ui.card>
            @endforelse
            {{ $requests->links('pagination::tailwind', ['variant' => 'minimal']) }}
        </x-ui.section>
    </x-ui.page>
</x-layouts::app>
