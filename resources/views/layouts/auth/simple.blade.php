<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh bg-sanmal-surface-page antialiased sm:bg-sanmal-brand-blue dark:bg-sanmal-surface-page-dark sm:dark:bg-sanmal-surface-page-dark sm:dialect-admin">
        <div class="relative flex min-h-dvh flex-col items-center justify-center px-4 py-10 sm:px-6">

            <div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-sanmal-brand-yellow-dark"></div>

            <div class="absolute right-4 top-4">
                <flux:button
                    variant="ghost"
                    size="sm"
                    data-test="auth-theme-toggle"
                    x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                    x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                    aria-label="{{ __('Ganti tema') }}"
                >
                    <flux:icon name="sun" class="size-5" x-show="!$flux.dark" x-cloak />
                    <flux:icon name="moon" class="size-5" x-show="$flux.dark" x-cloak />
                </flux:button>
            </div>

            <main class="relative w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-6 flex justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sanmal-brand-blue dark:focus-visible:outline-sanmal-brand-blue-light" wire:navigate>
                    <img src="{{ asset('images/logo-sanmal.png') }}" alt="SanMal" class="h-12 w-auto object-contain" />
                </a>

                <div class="rounded-[var(--sanmal-dialect-radius-lg)] border border-sanmal-border bg-sanmal-surface-card p-6 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark sm:p-8">
                    {{ $slot }}
                </div>

                <p class="mt-5 text-center text-xs text-sanmal-text-muted">{{ __('Portal pegawai') }}</p>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
