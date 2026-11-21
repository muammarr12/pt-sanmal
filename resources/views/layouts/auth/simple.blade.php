<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh overflow-x-hidden bg-sanmal-surface-page antialiased dark:bg-sanmal-surface-page-dark dialect-admin">
        <div class="grid min-h-dvh lg:grid-cols-[minmax(18rem,0.72fr)_minmax(0,1.28fr)]">
            <aside class="hidden min-h-dvh flex-col justify-between bg-sanmal-brand-blue-deep px-10 py-10 text-white lg:flex xl:px-14 xl:py-12">
                <a href="{{ route('home') }}" wire:navigate class="flex w-fit items-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)]">
                    <img src="{{ asset('images/logo-sanmal.png') }}" alt="SanMal" class="h-10 w-auto object-contain" />
                </a>

                <div class="max-w-md">
                    <h1 class="text-4xl font-semibold leading-[1.12] tracking-tight xl:text-5xl">
                        {{ __('Portal pegawai SanMal') }}
                    </h1>
                    <p class="mt-5 max-w-sm text-base leading-relaxed text-sanmal-brand-blue-light">
                        {{ __('Absensi dan administrasi pegawai dalam satu ruang kerja.') }}
                    </p>
                </div>

                <p class="text-sm text-sanmal-brand-blue-light">{{ __('Sistem internal pegawai dan administrator') }}</p>
            </aside>

            <div class="flex min-h-dvh min-w-0 flex-col bg-transparent px-5 pb-5 pt-4 dark:bg-sanmal-surface-primary-dark sm:px-8 sm:pb-6 sm:pt-6 lg:px-12 xl:px-20">
                <header class="flex h-11 shrink-0 items-center justify-between lg:justify-end">
                    <a href="{{ route('home') }}" wire:navigate class="flex items-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)] lg:hidden">
                        <img src="{{ asset('images/logo-sanmal.png') }}" alt="SanMal" class="h-9 w-auto object-contain" />
                    </a>

                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        square
                        data-theme-toggle
                        data-test="auth-theme-toggle"
                        aria-label="{{ __('Ganti tema') }}"
                    >
                        <flux:icon name="sun" class="size-5 dark:hidden" />
                        <flux:icon name="moon" class="hidden size-5 dark:block" />
                    </x-ui.button>
                </header>

                <main class="flex flex-1 items-start justify-center py-8 sm:items-center sm:py-10">
                    <div class="w-full max-w-[28rem]">
                        {{ $slot }}
                    </div>
                </main>

                <footer class="shrink-0 pt-4 text-center text-xs text-sanmal-text-muted lg:text-left">
                    {{ __('Portal internal SanMal') }}
                </footer>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
