<x-layouts::app :title="__('Riwayat Ekspor')">
    <x-ui.page max-width="5xl" gap="5">
        <x-ui.page-header
            :title="__('Riwayat Ekspor')"
            :description="__('Pantau status proses ekspor latar belakang dan unduh file laporan yang telah selesai. File disimpan selama :days hari.', ['days' => \App\Models\ExportRequest::RETENTION_DAYS])"
        >
            <x-ui.button href="{{ route('ekspor.index') }}" variant="outline" size="sm" icon="arrow-path">
                {{ __('Muat ulang') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-ui.flash-message />

        <div
            x-data="{}"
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
                        :title="__('Belum ada riwayat ekspor')"
                    >
                        {{ __('Permintaan ekspor berukuran besar atau yang diproses di latar belakang akan muncul di halaman ini.') }}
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
                                        <span>{{ __('Diminta') }}: {{ $export->created_at?->timezone(config('sanmal.reporting_timezone'))->translatedFormat('d M Y, H:i') }} WITA</span>
                                        @if ($export->row_count !== null)
                                            <span>{{ number_format($export->row_count) }} {{ __('baris') }}</span>
                                        @endif
                                        @if ($export->humanFileSize())
                                            <span>{{ $export->humanFileSize() }}</span>
                                        @endif
                                        @if ($export->expires_at && $export->isReady())
                                            <span>{{ __('Berlaku s/d') }} {{ $export->expires_at->timezone(config('sanmal.reporting_timezone'))->translatedFormat('d M Y') }}</span>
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

                                    <form method="POST" action="{{ route('ekspor.destroy', $export) }}" onsubmit="return confirm('Hapus riwayat ekspor ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="ghost" size="sm" icon="trash" class="text-sanmal-danger-text">
                                            {{ __('Hapus') }}
                                        </x-ui.button>
                                    </form>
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
        </div>
    </x-ui.page>
</x-layouts::app>
