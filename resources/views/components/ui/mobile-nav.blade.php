@props([
    'unreadDecisions' => 0,
])

<nav
    aria-label="{{ __('Navigasi Cepat Mobile') }}"
    data-test="employee-mobile-dock"
    class="fixed inset-x-0 bottom-0 z-40 flex w-full min-w-0 justify-center px-4 pb-[calc(12px+env(safe-area-inset-bottom,0px))] pointer-events-none lg:hidden"
>
    <div class="pointer-events-auto grid w-full min-w-0 max-w-sm grid-cols-5 items-center h-16 px-2 rounded-full bg-white/95 dark:bg-sanmal-surface-card-dark/95 backdrop-blur-md shadow-[var(--shadow-sanmal-dock)] border border-sanmal-border/40 dark:border-white/[0.08] sanmal-dock">
        {{-- 1. Beranda --}}
        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="flex w-full min-w-0 flex-col items-center justify-center py-1 text-xs transition-colors rounded-full sanmal-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('dashboard', 'my-dashboard') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-sanmal-text-secondary hover:text-sanmal-text-primary' }}"
        >
            <flux:icon name="home" class="size-5" />
            <span class="mt-0.5 whitespace-nowrap text-[9px] leading-tight min-[360px]:text-[10px]">{{ __('Beranda') }}</span>
        </a>

        {{-- 2. Riwayat --}}
        <a
            href="{{ route('attendance-history.index') }}"
            wire:navigate
            class="flex w-full min-w-0 flex-col items-center justify-center py-1 text-xs transition-colors rounded-full sanmal-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('attendance-history.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-sanmal-text-secondary hover:text-sanmal-text-primary' }}"
        >
            <flux:icon name="calendar" class="size-5" />
            <span class="mt-0.5 whitespace-nowrap text-[9px] leading-tight min-[360px]:text-[10px]">{{ __('Riwayat') }}</span>
        </a>

        {{-- 3. Hero Absensi Button --}}
        <a
            href="{{ route('attendance') }}"
            wire:navigate
            aria-label="{{ __('Aksi Absensi Masuk / Pulang') }}"
            class="relative flex size-12 shrink-0 justify-self-center flex-col items-center justify-center -mt-5 rounded-full bg-sanmal-brand-blue text-white shadow-[0_8px_20px_-4px_rgba(14,59,107,0.4)] dark:shadow-[0_8px_20px_-4px_rgba(231,160,7,0.25)] sanmal-press hover:scale-105 active:scale-95 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sanmal-brand-blue dark:focus-visible:ring-offset-sanmal-surface-page-dark {{ request()->routeIs('attendance') ? 'ring-2 ring-sanmal-brand-yellow ring-offset-2 dark:ring-offset-sanmal-surface-page-dark' : '' }}"
        >
            <flux:icon name="clock" class="size-6" />
            <span class="sr-only">{{ __('Absensi') }}</span>
        </a>

        {{-- 4. Pengajuan --}}
        <a
            href="{{ route('leave-requests.index') }}"
            wire:navigate
            class="relative flex w-full min-w-0 flex-col items-center justify-center py-1 text-xs transition-colors rounded-full sanmal-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('leave-requests.*', 'overtime-requests.*', 'attendance-corrections.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-sanmal-text-secondary hover:text-sanmal-text-primary' }}"
        >
            <flux:icon name="clipboard-document-list" class="size-5" />
            <span class="mt-0.5 whitespace-nowrap text-[9px] leading-tight min-[360px]:text-[10px]">{{ __('Pengajuan') }}</span>
            @if ($unreadDecisions > 0)
                <span class="absolute top-1 right-2 size-2 rounded-full bg-sanmal-brand-yellow ring-2 ring-white dark:ring-sanmal-surface-card-dark"></span>
            @endif
        </a>

        {{-- 5. Profil --}}
        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            class="flex w-full min-w-0 flex-col items-center justify-center py-1 text-xs transition-colors rounded-full sanmal-press focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('profile.*', 'security.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-sanmal-text-secondary hover:text-sanmal-text-primary' }}"
        >
            <flux:icon name="user-circle" class="size-5" />
            <span class="mt-0.5 whitespace-nowrap text-[9px] leading-tight min-[360px]:text-[10px]">{{ __('Profil') }}</span>
        </a>
    </div>
</nav>
