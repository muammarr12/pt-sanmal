@props([
    'employee',
    'variant' => 'sidebar',
])

@php
    $isSidebar = $variant === 'sidebar';
    $activation = $employee->user->accountActivation;
    $credential = $employee->user->accountCredential;
    $showActivationPanel = $employee->user->is_active && $employee->user->must_change_password;
    $passwordExpired = $credential?->isExpired() ?? true;
    $fmtDate = fn ($date) => \App\Support\DisplayDateTime::dateTime($date);

    $maskHeight = $isSidebar ? 'h-10' : 'h-11';
    $labelClass = $isSidebar ? 'text-xs' : 'text-sm';
    $subPanelPadding = $isSidebar ? 'p-3' : 'p-4';
@endphp

@if ($isSidebar)
    <aside class="space-y-4">
        <x-ui.card padding="p-5" class="space-y-4">
            <div class="border-b border-sanmal-border pb-3 dark:border-sanmal-border-dark/60">
                <h2 class="text-base font-semibold text-[var(--sanmal-text-primary)]">
                    {{ __('Status Aktivasi & Keamanan') }}
                </h2>
                <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                    {{ __('Status tautan aktivasi awal dan keamanan akses akun.') }}
                </p>
            </div>

            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Aktivasi akun') }}</dt>
                    <dd class="font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">
                        @if (! $employee->user->must_change_password)
                            {{ __('Selesai') }}
                        @elseif ($activation?->consumed_at)
                            {{ __('Telah digunakan') }}
                        @elseif ($activation?->isUsable())
                            {{ __('Aktif sampai :date', ['date' => $fmtDate($activation->expires_at)]) }}
                        @elseif ($employee->user->is_active)
                            {{ __('Kedaluwarsa') }}
                        @else
                            {{ __('Nonaktif') }}
                        @endif
                    </dd>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Verifikasi email') }}</dt>
                    <dd>
                        <x-ui.badge :color="$employee->user->hasVerifiedEmail() ? 'green' : 'zinc'">
                            {{ $employee->user->hasVerifiedEmail() ? __('Terverifikasi') : __('Belum terverifikasi') }}
                        </x-ui.badge>
                    </dd>
                </div>
            </dl>

            @if (! $showActivationPanel)
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/60">
                    @if (! $employee->user->is_active)
                        {{ __('Akun ini sedang dinonaktifkan dan tidak dapat mengakses portal SanMal.') }}
                    @else
                        {{ __('Aktivasi awal akun telah selesai dan pegawai menggunakan kata sandi pribadi.') }}
                    @endif
                </div>

                <x-ui.button
                    href="{{ route('admin.pegawai.edit', $employee) }}"
                    variant="outline"
                    size="sm"
                    icon="pencil"
                    class="w-full justify-center"
                >
                    {{ __('Kelola Akun & Hak Akses') }}
                </x-ui.button>
            @endif
        </x-ui.card>

        @if ($showActivationPanel)
            <div
                x-data="temporaryPasswordCopy({
                    url: @js(route('admin.pegawai.temporary-password', $employee)),
                    csrf: @js(csrf_token()),
                })"
                x-bind:aria-busy="copying"
            >
                <x-ui.card padding="p-5" class="space-y-4">
                    <div>
                        <h2 id="employee-activation-heading" class="text-sm font-semibold text-[var(--sanmal-text-primary)]">
                            {{ __('Tindakan Aktivasi & Kata Sandi') }}
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                            {{ __('Jika email aktivasi belum diterima, kirim ulang tautan atau salin kata sandi sementara melalui saluran yang aman.') }}
                        </p>
                    </div>

                    <div class="space-y-2.5 rounded-lg border border-sanmal-border {{ $subPanelPadding }} dark:border-sanmal-border-dark/60">
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $labelClass }} font-medium text-[var(--sanmal-text-primary)]">{{ __('Tautan aktivasi') }}</span>
                            @if ($activation?->consumed_at)
                                <x-ui.badge color="green">{{ __('Sudah digunakan') }}</x-ui.badge>
                            @elseif ($activation?->isUsable())
                                <x-ui.badge color="green">{{ __('Terkirim') }}</x-ui.badge>
                            @else
                                <x-ui.badge color="red">{{ __('Kedaluwarsa') }}</x-ui.badge>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.pegawai.resend-activation', $employee) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center">
                                {{ __('Kirim ulang tautan aktivasi') }}
                            </x-ui.button>
                        </form>
                    </div>

                    @if ($credential)
                        <x-admin.pegawai.temporary-password-card
                            :credential="$credential"
                            :password-expired="$passwordExpired"
                            :fmt-date="$fmtDate"
                            variant="sidebar"
                        />
                    @endif
                </x-ui.card>
            </div>
        @endif
    </aside>
@elseif ($showActivationPanel)
    <x-ui.card id="kredensial" padding="p-5 sm:p-6" class="scroll-mt-20">
        <section
            aria-labelledby="credential-heading"
            class="space-y-4"
            x-data="temporaryPasswordCopy({
                url: @js(route('admin.pegawai.temporary-password', $employee)),
                csrf: @js(csrf_token()),
            })"
            x-bind:aria-busy="copying"
        >
            <div class="border-b border-sanmal-border pb-4 dark:border-sanmal-border-dark/60">
                <h2 id="credential-heading" class="text-base font-semibold text-[var(--sanmal-text-primary)]">
                    {{ __('Kredensial awal pegawai') }}
                </h2>
                <p class="mt-1 text-sm text-[var(--sanmal-text-muted)]">
                    {{ __('Jika email tidak diterima, sampaikan kata sandi sementara lewat saluran yang aman. Pegawai wajib menggantinya saat aktivasi.') }}
                </p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                {{-- Panel 1: Tautan aktivasi --}}
                <div class="flex flex-col justify-between gap-4 rounded-lg border border-sanmal-border {{ $subPanelPadding }} dark:border-sanmal-border-dark/60">
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="{{ $labelClass }} font-medium text-[var(--sanmal-text-primary)]">{{ __('Tautan aktivasi') }}</p>
                            @if ($activation?->consumed_at)
                                <x-ui.badge color="green">{{ __('Sudah digunakan') }}</x-ui.badge>
                            @elseif ($activation?->isUsable())
                                <x-ui.badge color="green">{{ __('Terkirim') }}</x-ui.badge>
                            @else
                                <x-ui.badge color="red">{{ __('Kedaluwarsa') }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                            @if ($activation?->isUsable())
                                {{ __('Dikirim ke :email · berlaku sampai', ['email' => $employee->user->email]) }}
                                <time class="sanmal-numeric font-medium" datetime="{{ $activation->expires_at->toIso8601String() }}">{{ $fmtDate($activation->expires_at) }}</time>
                            @elseif ($activation?->consumed_at)
                                {{ __('Pegawai sudah membuka tautan ini.') }}
                            @else
                                {{ __('Kirim ulang untuk membuat tautan baru. Tautan lama otomatis tidak berlaku.') }}
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.pegawai.resend-activation', $employee) }}">
                        @csrf
                        <x-ui.button type="submit" size="sm" variant="outline" class="w-full justify-center sm:w-auto">
                            {{ __('Kirim ulang tautan') }}
                        </x-ui.button>
                    </form>
                </div>

                {{-- Panel 2: Password sementara --}}
                @if ($credential)
                    <x-admin.pegawai.temporary-password-card
                        :credential="$credential"
                        :password-expired="$passwordExpired"
                        :fmt-date="$fmtDate"
                        variant="card"
                    />
                @endif
            </div>
        </section>
    </x-ui.card>
@endif
