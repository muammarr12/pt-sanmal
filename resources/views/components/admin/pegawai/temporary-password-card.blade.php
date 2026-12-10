@props([
    'credential',
    'passwordExpired',
    'fmtDate',
    'variant' => 'sidebar',
])

@php
    $isSidebar = $variant === 'sidebar';
    $paddingClass = $isSidebar ? 'p-3' : 'p-4';
    $labelClass = $isSidebar ? 'text-xs' : 'text-sm';
    $maskHeight = $isSidebar ? 'h-10' : 'h-11';
    $actionsLayoutClass = $isSidebar ? 'flex flex-col gap-2' : 'flex flex-col gap-2 sm:flex-row';
    $buttonWidthClass = $isSidebar ? 'w-full justify-center' : 'w-full justify-center sm:w-auto';
    $rotateLabel = $passwordExpired
        ? __('Buat kata sandi baru')
        : ($isSidebar ? __('Rotasi kata sandi sementara') : __('Rotasi kata sandi'));
@endphp

<div class="space-y-3 rounded-lg border border-sanmal-border {{ $paddingClass }} dark:border-sanmal-border-dark/60">
    <div class="flex items-center justify-between gap-2">
        <label for="temporary-password-mask" class="{{ $labelClass }} font-medium text-[var(--sanmal-text-primary)]">
            {{ __('Kata sandi sementara') }}
        </label>
        @if ($passwordExpired)
            <x-ui.badge color="red">{{ __('Kedaluwarsa') }}</x-ui.badge>
        @else
            <x-ui.badge color="green">{{ __('Berlaku') }}</x-ui.badge>
        @endif
    </div>

    {{-- Selalu bullet tetap. JANGAN render password asli di sini. --}}
    <output
        id="temporary-password-mask"
        class="flex {{ $maskHeight }} w-full items-center rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary px-3 font-mono text-sm tracking-widest dark:bg-sanmal-surface-inset-dark {{ $passwordExpired ? 'text-[var(--sanmal-text-muted)] line-through' : 'text-[var(--sanmal-text-primary)]' }}"
    >••••••••</output>

    {{-- Hanya tampil jika clipboard gagal --}}
    <input
        type="text"
        x-ref="manualPassword"
        x-show="fallbackPassword"
        x-cloak
        readonly
        x-bind:value="fallbackPassword"
        aria-label="{{ __('Kata sandi sementara (salin manual)') }}"
        class="{{ $maskHeight }} w-full rounded-lg border border-[var(--sanmal-control-border)] bg-sanmal-surface-primary px-3 font-mono text-sm dark:bg-sanmal-surface-inset-dark"
    />

    <p class="text-xs text-[var(--sanmal-text-muted)]">
        @if ($passwordExpired)
            {{ __('Sudah kedaluwarsa. Buat kata sandi baru dan kirim tautan aktivasi baru.') }}
        @else
            {{ __('Berlaku sampai') }}
            <time class="sanmal-numeric font-medium" datetime="{{ $credential->temporary_password_expires_at->toIso8601String() }}">{{ $fmtDate($credential->temporary_password_expires_at) }}</time>
        @endif
    </p>

    <div class="{{ $actionsLayoutClass }}">
        @unless ($passwordExpired)
            <x-ui.button
                type="button"
                size="sm"
                variant="primary"
                icon="clipboard-document"
                class="{{ $buttonWidthClass }}"
                x-on:click="copyTemporaryPassword()"
                x-bind:disabled="copying"
            >
                <span x-text="copied ? 'Tersalin' : 'Salin kata sandi'">{{ __('Salin kata sandi') }}</span>
            </x-ui.button>
        @endunless

        <x-ui.button
            type="button"
            size="sm"
            :variant="$passwordExpired ? 'primary' : 'outline'"
            class="{{ $buttonWidthClass }}"
            x-on:click="rotateConfirmOpen = true"
        >
            {{ $rotateLabel }}
        </x-ui.button>
    </div>

    <p
        x-cloak
        x-show="message"
        x-text="message"
        class="text-xs text-[var(--sanmal-text-secondary)]"
        role="status"
        aria-live="polite"
    ></p>
</div>
