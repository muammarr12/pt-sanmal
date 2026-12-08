@props([
    'withConfirmation' => true,
])

<div class="rounded-lg border border-sanmal-border bg-sanmal-surface-secondary/45 px-3.5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/45">
    <p class="text-xs font-semibold text-[var(--sanmal-text-secondary)]">
        {{ __('Ketentuan kata sandi') }}
    </p>
    <ul class="mt-2 grid grid-cols-1 gap-1.5 text-xs min-[420px]:grid-cols-2">
        <li
            class="flex items-center gap-1.5 transition-colors"
            x-bind:class="hasMinLength ? 'text-[var(--sanmal-success-text)] font-medium' : 'text-[var(--sanmal-text-muted)]'"
        >
            <flux:icon name="check-circle" class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{ __('Minimal 8 karakter') }}</span>
        </li>
        <li
            class="flex items-center gap-1.5 transition-colors"
            x-bind:class="hasLetter ? 'text-[var(--sanmal-success-text)] font-medium' : 'text-[var(--sanmal-text-muted)]'"
        >
            <flux:icon name="check-circle" class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{ __('Mengandung huruf') }}</span>
        </li>
        <li
            class="flex items-center gap-1.5 transition-colors"
            x-bind:class="hasNumber ? 'text-[var(--sanmal-success-text)] font-medium' : 'text-[var(--sanmal-text-muted)]'"
        >
            <flux:icon name="check-circle" class="size-3.5 shrink-0" aria-hidden="true" />
            <span>{{ __('Mengandung angka') }}</span>
        </li>
        @if ($withConfirmation)
            <li
                class="flex items-center gap-1.5 transition-colors"
                x-bind:class="passwordsMatch ? 'text-[var(--sanmal-success-text)] font-medium' : 'text-[var(--sanmal-text-muted)]'"
            >
                <flux:icon name="check-circle" class="size-3.5 shrink-0" aria-hidden="true" />
                <span>{{ __('Konfirmasi cocok') }}</span>
            </li>
        @endif
    </ul>
</div>
