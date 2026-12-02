<x-layouts::app :title="__('Notifikasi')">
    <x-ui.page max-width="3xl" gap="5">
        <x-ui.page-header
            :title="__('Notifikasi')"
            :description="__('Pantau pemberitahuan aktivitas dan perubahan yang tercatat pada akun Anda.')"
            mobile-actions-inline
        >
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                <x-ui.button href="{{ route('ekspor.index') }}" variant="outline" size="sm" icon="arrow-down-tray">
                    {{ __('Pusat Unduhan') }}
                </x-ui.button>
                @if (auth()->user()->unreadNotifications()->exists())
                    <form method="POST" action="{{ route('notifikasi.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button type="submit" variant="outline" size="sm" icon="check">
                            {{ __('Tandai semua dibaca') }}
                        </x-ui.button>
                    </form>
                @endif

                @if ($notifications->total() > 0)
                    <x-ui.notification-clear-button :count="$notifications->total()" />
                @endif
            </div>
        </x-ui.page-header>

        <x-ui.flash-message />

        <div
            x-data="{ newNotifications: [] }"
            x-init="
                const userId = {{ auth()->id() ?? 0 }};
                if (userId && window.Echo) {
                    window.Echo.private(`App.Models.User.${userId}`)
                        .listen('.NotificationCreated', (e) => {
                            this.newNotifications.unshift({
                                id: e.created_at,
                                title: e.title,
                                message: e.message,
                                created_at: e.created_at,
                                isUnread: true,
                            });
                        });
                }
            "
        >
            <x-ui.section class="gap-3 sm:gap-4">
                <!-- Notifikasi baru dari real-time (disisipkan di atas) -->
                <template x-for="notification in newNotifications" :key="notification.id">
                    <x-ui.card
                                            as="article"
                                            padding="p-4 sm:p-5"
                                            class="relative overflow-hidden border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none before:absolute before:inset-y-4 before:start-0 before:w-1 before:rounded-e-full before:bg-sanmal-brand-yellow-dark">
                    >
                        <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                            <span
                                class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-full bg-sanmal-surface-inset text-sanmal-brand-blue"
                            >
                                <flux:icon name="bell" class="size-5" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 flex-wrap items-center gap-2">
                                    <h2 class="min-w-0 break-words text-sm font-semibold leading-snug text-sanmal-text-primary sm:text-base" x-text="notification.title"></h2>
                                    <x-ui.badge color="info" icon="bell">{{ __('Baru') }}</x-ui.badge>
                                </div>

                                <p class="mt-1.5 break-words text-sm leading-relaxed text-sanmal-text-secondary" x-text="notification.message"></p>

                                <div class="mt-3 flex min-w-0 flex-col items-start gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                                        <time
                                            class="text-xs text-sanmal-text-muted"
                                            :datetime="notification.created_at"
                                            x-text="new Date(notification.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })"
                                        ></time>
                                    </div>

                                    <form method="POST" :action="route('notifikasi.read', notification)" x-ignore>
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button type="submit" size="sm" variant="outline" icon="arrow-up-right">
                                            {{ __('Buka') }}
                                        </x-ui.button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </x-ui.card>
                </template>

                @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isResolved = ($data['event_status'] ?? null) === 'cancelled';
                    $eventBadge = match ($data['event'] ?? null) {
                        'reminder' => ['label' => __('Pengingat'), 'color' => 'neutral', 'icon' => 'bell'],
                        'due' => ['label' => __('Jadwal dimulai'), 'color' => 'info', 'icon' => 'calendar'],
                        'cancelled' => ['label' => __('Dibatalkan'), 'color' => 'neutral', 'icon' => 'x-circle'],
                        default => null,
                    };
                @endphp

                <x-ui.card
                                    as="article"
                                    padding="p-4 sm:p-5"
                                    class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none"
                                    @class([
                                        'relative overflow-hidden before:absolute before:inset-y-4 before:start-0 before:w-1 before:rounded-e-full before:bg-sanmal-brand-yellow-dark' => ! $notification->read_at,
                                    ])>
                >
                    <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                        <span @class([
                            'mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-full',
                            'bg-sanmal-surface-secondary text-sanmal-text-muted' => $notification->read_at,
                            'bg-sanmal-surface-inset text-sanmal-brand-blue' => ! $notification->read_at,
                        ])>
                            <flux:icon name="{{ $isResolved ? 'x-circle' : 'bell' }}" class="size-5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex min-w-0 flex-wrap items-center gap-2">
                                <h2 class="min-w-0 break-words text-sm font-semibold leading-snug text-sanmal-text-primary sm:text-base">
                                    {{ $data['title'] ?? __('Notifikasi sistem') }}
                                </h2>
                                @if ($eventBadge)
                                    <x-ui.badge :color="$eventBadge['color']" :icon="$eventBadge['icon']">{{ $eventBadge['label'] }}</x-ui.badge>
                                @endif
                                @if (! $notification->read_at)
                                    <x-ui.badge color="info" icon="bell">{{ __('Baru') }}</x-ui.badge>
                                @endif
                            </div>

                            <p class="mt-1.5 break-words text-sm leading-relaxed text-sanmal-text-secondary">
                                {{ $data['message'] ?? __('Ada pembaruan pada akun Anda.') }}
                            </p>

                            @if ($isResolved)
                                <p class="mt-2 text-xs font-medium leading-relaxed text-sanmal-text-muted">
                                    {{ __('Tidak memerlukan tindakan — pengajuan terkait telah dibatalkan.') }}
                                </p>
                            @endif

                            <div class="mt-3 flex min-w-0 flex-col items-start gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                                <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                                    <time
                                        class="text-xs text-sanmal-text-muted"
                                        datetime="{{ $notification->created_at->toISOString() }}"
                                        title="{{ $notification->created_at->format('d M Y H:i:s') }}"
                                    >
                                        {{ __('Masuk') }} {{ $notification->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}
                                    </time>
                                    @if (! empty($data['resolved_at']))
                                        <time
                                            class="text-xs text-sanmal-text-muted"
                                            datetime="{{ $data['resolved_at'] }}"
                                            title="{{ $data['resolved_at'] }}"
                                        >
                                            {{ __('Diperbarui') }} {{ \Illuminate\Support\Carbon::parse($data['resolved_at'])->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}
                                        </time>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('notifikasi.read', $notification) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button type="submit" size="sm" variant="outline" icon="arrow-up-right">
                                        {{ $isResolved ? __('Lihat riwayat lembur') : __('Buka') }}
                                    </x-ui.button>
                                </form>
                            </div>
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card padding="p-5 sm:p-6" class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                    <x-ui.empty-state
                        dashed
                        icon="bell"
                        :title="__('Belum ada notifikasi')"
                    >
                        {{ __('Pemberitahuan sistem akan muncul di halaman ini.') }}
                    </x-ui.empty-state>
                </x-ui.card>
            @endforelse

            @if ($notifications->hasPages())
                {{ $notifications->links('pagination::tailwind', ['variant' => 'minimal']) }}
            @endif
        </x-ui.section>
        </div>
    </x-ui.page>
</x-layouts::app>
