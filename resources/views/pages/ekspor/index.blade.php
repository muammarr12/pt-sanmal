<x-layouts::app :title="__('Riwayat Export')">
    <x-ui.page max-width="5xl" gap="5">
        <x-ui.page-header
            :title="__('Riwayat Export')"
            :description="__('Pantau status proses export latar belakang dan unduh file laporan yang telah selesai. File disimpan selama :days hari.', ['days' => \App\Models\ExportRequest::RETENTION_DAYS])"
        >
            <x-ui.button href="{{ route('ekspor.index') }}" variant="outline" size="sm" icon="arrow-path">
                {{ __('Muat ulang') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-ui.flash-message />

        <div
            x-data="{ deleteModalOpen: false, deleteAction: '', deleteTitle: '' }"
            x-init="
                const userId = {{ auth()->id() ?? 0 }};
                if (userId && window.Echo) {
                    window.Echo.private(`App.Models.User.${userId}`)
                        .listen('.NotificationCreated', (e) => {
                            if (e?.data?.type === 'export_ready' || e?.data?.type === 'export_failed') {
                                window.location.reload();
                            }
                        });
                }
            "
        >
            @if ($exports->isEmpty())
                <x-ui.card padding="p-6" class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                    <x-ui.empty-state
                        dashed
                        icon="arrow-down-tray"
                        :title="__('Belum ada riwayat export')"
                    >
                        {{ __('Permintaan export berukuran besar atau yang diproses di latar belakang akan muncul di halaman ini.') }}
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="space-y-3">
                    @foreach ($exports as $export)
                        <x-ui.card padding="p-4 sm:p-5" class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-sm font-semibold text-sanmal-text-primary sm:text-base">
                                            {{ $export->title }}
                                        </h2>
                                        <x-ui.status-badge size="sm" :status="$export->status" />
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-sanmal-text-muted">
                                        <span>{{ __('Diminta') }}: {{ \App\Support\DisplayDateTime::dateTime($export->created_at) }}</span>
                                        @if ($export->row_count !== null)
                                            <span>{{ number_format($export->row_count) }} {{ __('baris') }}</span>
                                        @endif
                                        @if ($export->humanFileSize())
                                            <span>{{ $export->humanFileSize() }}</span>
                                        @endif
                                        @if ($export->expires_at && $export->isReady())
                                            <span>{{ __('Berlaku s/d') }} {{ $export->expires_at->timezone(config('sanmal.reporting_timezone'))->locale('id')->translatedFormat('d M Y') }}</span>
                                        @endif
                                    </div>

                                    @if ($export->error_message)
                                        <p class="text-xs text-sanmal-danger-text">{{ $export->error_message }}</p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($export->isReady())
                                        <x-ui.button
                                            href="{{ route('ekspor.download', $export) }}"
                                            variant="primary"
                                            size="sm"
                                            icon="arrow-down-tray"
                                        >
                                            {{ __('Unduh XLSX') }}
                                        </x-ui.button>
                                    @endif

                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        color="red"
                                        size="sm"
                                        icon="trash"
                                        x-on:click="deleteAction = '{{ route('ekspor.destroy', $export) }}'; deleteTitle = @js($export->title); deleteModalOpen = true"
                                    >
                                        {{ __('Hapus') }}
                                    </x-ui.button>
                                </div>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>

                @if ($exports->hasPages())
                    <div class="mt-4">
                        {{ $exports->links('pagination::tailwind', ['variant' => 'minimal']) }}
                    </div>
                @endif
            @endif

            <x-ui.modal
                id="delete-export-dialog"
                :title="__('Hapus riwayat export?')"
                model="deleteModalOpen"
                max-width="max-w-md"
                describedby="delete-export-description"
            >
                <p id="delete-export-description" class="text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                    {{ __('Riwayat dan berkas export') }}
                    <span class="font-medium text-[var(--sanmal-text-primary)]" x-text="deleteTitle"></span>
                    {{ __('akan dihapus secara permanen dan tidak dapat diunduh kembali.') }}
                </p>

                <x-slot:actions>
                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="w-full sm:w-auto"
                        x-on:click="deleteModalOpen = false"
                    >
                        {{ __('Batal') }}
                    </x-ui.button>
                    <form method="POST" x-bind:action="deleteAction" class="w-full sm:w-auto">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" size="sm" class="w-full sm:w-auto">
                            {{ __('Hapus riwayat') }}
                        </x-ui.button>
                    </form>
                </x-slot:actions>
            </x-ui.modal>
        </div>
    </x-ui.page>
</x-layouts::app>
