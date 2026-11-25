@props([
    'notifications',
    'unreadCount' => 0,
    'totalCount' => null,
])

@php
    $panelId = 'notification-panel-'.\Illuminate\Support\Str::random(6);
    $userId = auth()->id() ?? 0;
@endphp

{{-- Popover ringkas untuk pratinjau notifikasi terbaru; data dan aksi baca tetap dimiliki server. --}}
<div
    x-data="{ 
        open: false, 
        unreadCount: {{ $unreadCount }},
    }"
    x-init="
        const userId = {{ $userId }};
        if (userId && window.Echo) {
            window.Echo.private(`App.Models.User.${userId}`)
                .listen('.NotificationCreated', (e) => {
                    this.unreadCount = this.unreadCount + 1;
                });
        }
    "
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="if (open && ! $event.target.closest('[aria-modal=true]')) { open = false; $refs.trigger.focus() }"
    x-on:livewire:navigated.window="open = false"
    {{ $attributes->class(['relative']) }}
>
    <button
        type="button"
        x-ref="trigger"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open.toString()"
        x-bind:class="open ? 'bg-sanmal-surface-secondary text-sanmal-text-primary ' : ''"
        aria-expanded="false"
        aria-haspopup="dialog"
        aria-controls="{{ $panelId }}"
        aria-label="{{ __('Buka notifikasi') }}"
        class="relative flex size-11 items-center justify-center rounded-full text-sanmal-text-secondary transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--sanmal-focus)"
    >
        <flux:icon name="bell" class="size-5" />
        <span
            x-show="unreadCount > 0"
            x-text="unreadCount > 99 ? '99+' : unreadCount"
            aria-hidden="true"
            class="absolute right-1.5 top-1.5 flex min-w-4 items-center justify-center rounded-full bg-sanmal-danger px-1 text-xs font-semibold leading-4 text-white sanmal-numeric"
        ></span>
        <span class="sr-only" x-text="unreadCount + ' belum dibaca'"></span>
    </button>

    <section
        id="{{ $panelId }}"
        role="dialog"
        aria-label="{{ __('Notifikasi') }}"
        x-show="open"
        x-transition:enter="transition duration-150 ease-out motion-reduce:transition-none"
        x-transition:enter-start="-translate-y-1 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-100 ease-in motion-reduce:transition-none"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="-translate-y-1 opacity-0"
        style="display: none;"
        class="fixed inset-x-3 top-16 z-[100] mx-auto            flex max-h-[min(70dvh,28rem)] w-auto max-w-[26rem] origin-top flex-col overflow-hidden rounded-xl bg-sanmal-surface-card shadow-2xl sm:inset-x-auto sm:right-4 sm:mx-0 sm:w-[min(24rem,calc(100vw-2rem))] sm:origin-top-right lg:absolute lg:right-0 lg:top-full lg:mt-2 lg:max-h-[min(32rem,calc(100dvh-6rem))] dark:bg-sanmal-surface-card-dark"
    >
        <header class="flex shrink-0 items-center justify-between gap-2 border-b border-sanmal-border px-4 py-2.5 dark:border-sanmal-border-dark">
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Notifikasi') }}</h2>
                <p
                    x-show="unreadCount > 0"
                    class="mt-0.5 text-xs text-sanmal-text-muted"
                    x-text="@js(__(':count belum dibaca')).replace(':count', unreadCount > 99 ? '99+' : unreadCount)"
                ></p>
                <p
                    x-show="unreadCount === 0"
                    class="mt-0.5 text-xs text-sanmal-text-muted"
                >{{ __('Pembaruan terbaru') }}</p>
            </div>

            <div class="flex shrink-0 items-center gap-1">
                @if ($notifications->isNotEmpty())
                    <x-ui.notification-clear-button :count="$totalCount" />
                @endif
                <button
                    type="button"
                    x-on:click="open = false; $refs.trigger.focus()"
                    aria-label="{{ __('Tutup notifikasi') }}"
                    title="{{ __('Tutup') }}"
                    class="flex size-11 items-center justify-center rounded-full text-sanmal-text-muted transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(--sanmal-focus)"
                >
                    <flux:icon name="x-mark" class="size-4" />
                </button>
            </div>
        </header>

        <div class="min-h-0 flex-1 divide-y divide-sanmal-border overflow-y-auto overscroll-contain dark:divide-sanmal-border-dark">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isResolved = ($data['event_status'] ?? null) === 'cancelled';
                    $isUnread = ! $notification->read_at;
                @endphp

                <form method="POST" action="{{ route('notifikasi.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="relative flex min-h-16 w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-sanmal-surface-secondary focus-visible:bg-sanmal-surface-secondary focus-visible:outline-none {{ $isUnread ? 'bg-accent/5' : '' }}"
                    >
                        @if ($isUnread)
                            <span aria-hidden="true" class="absolute inset-y-0 left-0 w-0.5 bg-accent"></span>
                        @endif

                        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full {{ $isUnread ? 'bg-accent/10 text-accent' : 'bg-sanmal-surface-secondary text-sanmal-text-muted' }}">
                            <flux:icon name="{{ $isResolved ? 'x-circle' : 'bell' }}" class="size-4" />
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="flex min-w-0 items-start justify-between gap-2">
                                <span class="line-clamp-1 break-words text-sm font-semibold leading-snug text-sanmal-text-primary">
                                    {{ $data['title'] ?? __('Notifikasi sistem') }}
                                </span>
                                @if ($isUnread)
                                    <span role="img" aria-label="{{ __('Belum dibaca') }}" class="mt-1 size-2 shrink-0 rounded-full bg-accent"></span>
                                @endif
                            </span>
                            <span class="mt-1 line-clamp-2 break-words text-xs leading-relaxed text-sanmal-text-secondary">
                                {{ $data['message'] ?? __('Ada pembaruan pada akun Anda.') }}
                            </span>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-1.5 block text-xs leading-4 text-sanmal-text-muted">
                                {{ $notification->created_at->diffForHumans() }}
                            </time>
                        </span>
                    </button>
                </form>
            @empty
                <div class="px-4 py-7 text-center">
                    <span class="mx-auto flex size-10 items-center justify-center rounded-full bg-sanmal-surface-secondary text-sanmal-text-muted">
                        <flux:icon name="bell" class="size-5" />
                    </span>
                    <p class="mt-2.5 text-sm font-medium text-sanmal-text-primary">{{ __('Belum ada notifikasi') }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-sanmal-text-muted">{{ __('Pemberitahuan terbaru akan muncul di sini.') }}</p>
                </div>
            @endforelse
        </div>

        <a
            href="{{ route('notifikasi.index') }}"
            class="flex min-h-11 shrink-0 items-center justify-center gap-2 border-t border-sanmal-border px-4 py-2.5 text-sm font-medium text-accent transition-colors hover:bg-sanmal-surface-secondary hover:underline focus-visible:bg-sanmal-surface-secondary focus-visible:outline-none dark:border-sanmal-border-dark"
        >
            {{ __('Lihat semua notifikasi') }}
            <flux:icon name="arrow-right" class="size-4" />
        </a>
    </section>
</div>
