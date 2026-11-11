@props([
    'unreadDecisions' => 0,
])

<nav
    aria-label="{{ __('Navigasi Cepat Mobile') }}"
    data-test="employee-mobile-dock"
    class="fixed bottom-0 left-0 right-0 z-40 pointer-events-none flex justify-center px-4 pb-[calc(12px+env(safe-area-inset-bottom,0px))] lg:hidden"
>
    <div class="pointer-events-auto flex items-center justify-around w-full max-w-sm h-16 px-2 rounded-full bg-white/95 dark:bg-sanmal-surface-primary-dark/95 backdrop-blur-md shadow-[var(--shadow-sanmal-dock)] border border-sanmal-border/40 dark:border-sanmal-border-dark/60 sanmal-dock">
        {{-- 1. Beranda --}}
        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            class="flex flex-col items-center justify-center min-w-[3.5rem] py-1 text-xs transition-colors rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('dashboard', 'my-dashboard') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-[var(--sanmal-text-secondary)] hover:text-[var(--sanmal-text-primary)]' }}"
        >
            <flux:icon name="home" class="size-5" />
            <span class="text-[10px] mt-0.5 leading-tight">{{ __('Beranda') }}</span>
        </a>

        {{-- 2. Riwayat --}}
        <a
            href="{{ route('attendance-history.index') }}"
            wire:navigate
            class="flex flex-col items-center justify-center min-w-[3.5rem] py-1 text-xs transition-colors rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('attendance-history.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-[var(--sanmal-text-secondary)] hover:text-[var(--sanmal-text-primary)]' }}"
        >
            <flux:icon name="calendar" class="size-5" />
            <span class="text-[10px] mt-0.5 leading-tight">{{ __('Riwayat') }}</span>
        </a>

        {{-- 3. Hero Absensi Button --}}
        <a
            href="{{ route('attendance') }}"
            wire:navigate
            aria-label="{{ __('Aksi Absensi Masuk / Pulang') }}"
            class="relative flex flex-col items-center justify-center size-12 -mt-5 rounded-full bg-sanmal-brand-blue text-white shadow-lg transition-transform hover:scale-105 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('attendance') ? 'ring-2 ring-sanmal-brand-yellow ring-offset-2' : '' }}"
        >
            <flux:icon name="clock" class="size-6" />
            <span class="sr-only">{{ __('Absensi') }}</span>
        </a>

        {{-- 4. Pengajuan --}}
        <a
            href="{{ route('leave-requests.index') }}"
            wire:navigate
            class="relative flex flex-col items-center justify-center min-w-[3.5rem] py-1 text-xs transition-colors rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('leave-requests.*', 'overtime-requests.*', 'attendance-corrections.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-[var(--sanmal-text-secondary)] hover:text-[var(--sanmal-text-primary)]' }}"
        >
            <flux:icon name="clipboard-document-list" class="size-5" />
            <span class="text-[10px] mt-0.5 leading-tight">{{ __('Pengajuan') }}</span>
            @if ($unreadDecisions > 0)
                <span class="absolute top-1 right-2 size-2 rounded-full bg-sanmal-brand-yellow"></span>
            @endif
        </a>

        {{-- 5. Profil --}}
        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            class="flex flex-col items-center justify-center min-w-[3.5rem] py-1 text-xs transition-colors rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ request()->routeIs('profile.*', 'security.*') ? 'text-sanmal-brand-blue dark:text-sanmal-brand-yellow font-semibold' : 'text-[var(--sanmal-text-secondary)] hover:text-[var(--sanmal-text-primary)]' }}"
        >
            <flux:icon name="user-circle" class="size-5" />
            <span class="text-[10px] mt-0.5 leading-tight">{{ __('Profil') }}</span>
        </a>
    </div>
</nav>
