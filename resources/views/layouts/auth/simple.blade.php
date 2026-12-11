@php
    $reportingTimezone = \App\Support\DisplayDateTime::timezone();
    $reportingTimezoneAbbr = \App\Support\DisplayDateTime::abbreviation($reportingTimezone);
    $reportingTimezoneLabel = \App\Enums\AppTimezone::labelFor($reportingTimezone);
    $appName = config('app.name', 'SanMal Calibration Laboratory');
@endphp
<!DOCTYPE html>
<html lang="id" @include('partials.html-attributes')>
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-dvh overflow-x-hidden bg-sanmal-surface-page antialiased dark:bg-sanmal-surface-page-dark dialect-admin">
        <div class="grid min-h-dvh lg:grid-cols-[minmax(22rem,0.92fr)_minmax(0,1.08fr)]">
            {{-- Panel Metrologi & Identitas Laboratorium Kalibrasi SanMal --}}
            <aside
                class="relative hidden min-h-dvh flex-col justify-between overflow-hidden bg-sanmal-brand-blue-deep px-10 py-10 text-white lg:flex xl:px-14 xl:py-12"
                style="background-image: linear-gradient(to right, rgba(180, 200, 220, 0.055) 1px, transparent 1px), linear-gradient(to bottom, rgba(180, 200, 220, 0.055) 1px, transparent 1px); background-size: 32px 32px;"
            >
                {{-- Garis datum kalibrasi atas --}}
                <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-sanmal-brand-yellow" aria-hidden="true"></div>

                {{-- Instrumen dial kalibrasi SVG --}}
                <img
                    src="{{ asset('images/sanmal-metrology-dial.svg') }}"
                    alt=""
                    aria-hidden="true"
                    class="pointer-events-none absolute -bottom-16 -right-14 size-[24rem] select-none opacity-65 xl:size-[27rem]"
                />

                {{-- Baris atas: Plakat Logo Resmi & Jam Operasional WITA --}}
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="inline-flex items-center rounded-lg border border-white/20 bg-[#f8fcff] px-3.5 py-2 shadow-sm transition-transform duration-150 hover:scale-[1.01] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)]"
                    >
                        <img src="{{ asset('images/logo-sanmal.png') }}" alt="{{ __('SanMal Calibration Laboratory') }}" class="h-9 w-auto object-contain" />
                    </a>

                    <div
                        x-data="authClock()"
                        data-timezone="{{ $reportingTimezone }}"
                        class="rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-right"
                    >
                        <p class="text-xs font-semibold tracking-wide sanmal-numeric text-white" x-text="time ? time + ' {{ $reportingTimezoneAbbr }}' : '{{ now($reportingTimezone)->format('H:i:s') }} {{ $reportingTimezoneAbbr }}'">
                            {{ now($reportingTimezone)->format('H:i:s') }} {{ $reportingTimezoneAbbr }}
                        </p>
                        <p class="text-[11px] text-sanmal-brand-blue-light" x-text="date || '{{ now($reportingTimezone)->locale('id')->translatedFormat('l, d M Y') }}'">
                            {{ now($reportingTimezone)->locale('id')->translatedFormat('l, d M Y') }}
                        </p>
                    </div>
                </div>

                {{-- Konten utama panel kiri --}}
                <div class="relative z-10 my-auto max-w-md space-y-8 py-10">
                    <div>
                        <h1 class="text-4xl font-bold leading-[1.14] tracking-tight text-white xl:text-[2.65rem]">
                            {{ __('Portal Operasional SanMal') }}
                        </h1>
                        <p class="mt-4 text-base leading-relaxed text-sanmal-brand-blue-light">
                            {{ __('Ruang kerja terpadu untuk pencatatan absensi kantor maupun site proyek, pengelolaan lembur dan cuti, serta administrasi kepegawaian.') }}
                        </p>
                    </div>

                    <dl class="divide-y divide-white/12 border-y border-white/12 text-sm">
                        <div class="flex items-start gap-3.5 py-3.5">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border border-white/15 bg-white/8 text-sanmal-brand-yellow">
                                <flux:icon name="map-pin" class="size-4" aria-hidden="true" />
                            </span>
                            <div>
                                <dt class="font-semibold text-white">{{ __('Absensi Kantor & Site Proyek') }}</dt>
                                <dd class="mt-0.5 text-xs leading-relaxed text-sanmal-brand-blue-light">
                                    {{ __('Pencatatan kehadiran real-time dengan bukti selfie, koordinat GPS, dan zona waktu lokal.') }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 py-3.5">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border border-white/15 bg-white/8 text-sanmal-brand-yellow">
                                <flux:icon name="clipboard-document-check" class="size-4" aria-hidden="true" />
                            </span>
                            <div>
                                <dt class="font-semibold text-white">{{ __('Pengajuan & Persetujuan Terkendali') }}</dt>
                                <dd class="mt-0.5 text-xs leading-relaxed text-sanmal-brand-blue-light">
                                    {{ __('Alur cuti, izin, lembur, dan koreksi absensi terhubung langsung dengan tinjauan administrator.') }}
                                </dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 py-3.5">
                            <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md border border-white/15 bg-white/8 text-sanmal-brand-yellow">
                                <flux:icon name="shield-check" class="size-4" aria-hidden="true" />
                            </span>
                            <div>
                                <dt class="font-semibold text-white">{{ __('Akses Internal Terotorisasi') }}</dt>
                                <dd class="mt-0.5 text-xs leading-relaxed text-sanmal-brand-blue-light">
                                    {{ __('Gunakan alamat email perusahaan yang aktif untuk masuk ke ruang kerja Anda.') }}
                                </dd>
                            </div>
                        </div>
                    </dl>
                </div>

                {{-- Footer datum --}}
                <div class="relative z-10 flex items-center justify-between gap-4 border-t border-white/12 pt-5 text-xs text-sanmal-brand-blue-light">
                    <span>{{ $appName }}</span>
                    <span class="sanmal-numeric">{{ __('Zona Waktu: :tz', ['tz' => $reportingTimezoneLabel]) }}</span>
                </div>
            </aside>

            {{-- Ruang Kerja Formulir Autentikasi --}}
            <div class="flex min-h-dvh min-w-0 flex-col bg-sanmal-surface-page px-5 pb-6 pt-4 dark:bg-sanmal-surface-page-dark sm:px-8 sm:pb-8 sm:pt-6 lg:px-12 xl:px-16">
                <header class="flex min-h-11 shrink-0 items-center justify-between gap-3 lg:justify-end">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="inline-flex items-center rounded-lg px-3 py-1.5 shadow-2xs focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[var(--sanmal-focus)] lg:hidden"
                    >
                        <img src="{{ asset('images/logo-sanmal.png') }}" alt="{{ __('SanMal') }}" class="h-8 w-auto object-contain" />
                    </a>

                    <div class="flex items-center gap-2">
                        <div
                            x-data="authClock()"
                            data-timezone="{{ $reportingTimezone }}"
                            class="hidden items-center gap-1.5 rounded-md border border-sanmal-border bg-sanmal-surface-card px-2.5 py-1.5 text-xs font-medium sanmal-numeric text-[var(--sanmal-text-secondary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark sm:inline-flex lg:hidden"
                        >
                            <flux:icon name="clock" class="size-3.5 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                            <span x-text="time ? time + ' {{ $reportingTimezoneAbbr }}' : '{{ now($reportingTimezone)->format('H:i:s') }} {{ $reportingTimezoneAbbr }}'">{{ now($reportingTimezone)->format('H:i:s') }} {{ $reportingTimezoneAbbr }}</span>
                        </div>

                        <x-ui.button
                            variant="secondary"
                            size="sm"
                            square
                            data-theme-toggle
                            data-test="auth-theme-toggle"
                            x-data="{}"
                            x-bind:aria-label="$flux.dark ? '{{ __('Ganti ke tema terang') }}' : '{{ __('Ganti ke tema gelap') }}'"
                            aria-label="{{ __('Ganti tema') }}"
                            class="focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)]"
                        >
                            <flux:icon name="sun" class="size-5 dark:hidden" />
                            <flux:icon name="moon" class="hidden size-5 dark:block" />
                        </x-ui.button>
                    </div>
                </header>

                <main class="flex flex-1 items-start justify-center py-6 sm:items-center sm:py-10">
                    <div class="w-full max-w-[28.5rem]">
                        {{ $slot }}
                    </div>
                </main>

                <footer class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-sanmal-border/70 pt-4 text-xs text-[var(--sanmal-text-muted)] dark:border-sanmal-border-dark/60">
                    <span>{{ __('Portal internal pegawai dan administrator :app', ['app' => $appName]) }}</span>
                    <span class="sanmal-numeric">{{ $reportingTimezoneLabel }}</span>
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
