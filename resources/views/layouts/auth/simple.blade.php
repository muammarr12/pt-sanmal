<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="h-dvh overflow-hidden bg-sanmal-surface-page antialiased dark:bg-sanmal-surface-page-dark dialect-admin">
        <div class="grid h-full min-h-0 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">

            <aside class="relative hidden min-h-0 flex-col justify-between overflow-hidden bg-sanmal-brand-blue-deep p-10 text-white lg:flex xl:p-12">
                <div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-sanmal-brand-yellow"></div>

                <a href="{{ route('home') }}" wire:navigate class="flex w-fit items-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)]">
                    <img src="{{ asset('images/logo-sanmal.png') }}" alt="SanMal" class="h-10 w-auto object-contain" />
                </a>

                <div class="max-w-md">
                    <h1 class="text-3xl font-semibold leading-[1.15] tracking-tight xl:text-4xl">
                        {{ __('Operasional lapangan yang terbaca dalam satu layar.') }}
                    </h1>
                    <p class="mt-4 text-sm leading-relaxed text-sanmal-brand-blue-light">
                        {{ __('Absensi, kehadiran, dan persetujuan dalam satu konsol yang tenang.') }}
                    </p>

                    <ul class="mt-8 space-y-3 text-sm text-sanmal-brand-blue-light">
                        <li class="flex items-start gap-3">
                            <flux:icon name="check-circle" variant="solid" class="mt-0.5 size-4 shrink-0 text-sanmal-brand-yellow" />
                            <span>{{ __('Presensi berbasis lokasi dan foto') }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <flux:icon name="check-circle" variant="solid" class="mt-0.5 size-4 shrink-0 text-sanmal-brand-yellow" />
                            <span>{{ __('Rekap harian siap export kapan saja') }}</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <flux:icon name="check-circle" variant="solid" class="mt-0.5 size-4 shrink-0 text-sanmal-brand-yellow" />
                            <span>{{ __('Persetujuan cuti dan lembur terpantau') }}</span>
                        </li>
                    </ul>
                </div>

                <p class="text-xs text-sanmal-brand-blue-light">{{ __('SanMal · Sistem Informasi Kehadiran') }}</p>
            </aside>

            <div class="relative flex min-h-0 flex-col px-5 py-4 sm:px-8 lg:px-12">
                <div class="lg:hidden">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('home') }}" wire:navigate class="flex items-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)]">
                            <img src="{{ asset('images/logo-sanmal.png') }}" alt="SanMal" class="h-9 w-auto object-contain" />
                        </a>
                    </div>
                    <p class="mt-3 max-w-xs text-sm font-medium leading-snug text-sanmal-text-secondary">{{ __('Operasional lapangan yang terbaca dalam satu layar.') }}</p>
                </div>

                <div class="flex min-h-0 flex-1 items-center justify-center py-4">
                    <main class="w-full max-w-[26rem]">
                        {{ $slot }}
                    </main>
                </div>

                <p class="text-center text-xs text-sanmal-text-muted lg:text-left">{{ __('Portal pegawai SanMal') }}</p>
            </div>

            <div class="absolute right-4 top-4 z-10">
                <x-ui.button
                    variant="ghost"
                    size="sm"
                    square
                    data-test="auth-theme-toggle"
                    x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                    x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                    aria-label="{{ __('Ganti tema') }}"
                >
                    <flux:icon name="sun" class="size-5" x-show="!$flux.dark" x-cloak />
                    <flux:icon name="moon" class="size-5" x-show="$flux.dark" x-cloak />
                </x-ui.button>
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
