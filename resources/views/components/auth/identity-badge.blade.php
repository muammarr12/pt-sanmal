@props([
    'name',
    'email',
    'code' => null,
    'avatar' => null,
])

<div {{ $attributes->class('flex items-center gap-3 rounded-xl border border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark') }}>
    <x-ui.avatar :name="$name" :src="$avatar" size="sm" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <p class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $name }}</p>
            @if (filled($code))
                <span class="rounded bg-sanmal-surface-secondary px-1.5 py-0.5 text-xs font-semibold sanmal-numeric text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark">
                    {{ $code }}
                </span>
            @endif
        </div>
        <p class="truncate text-xs text-[var(--sanmal-text-muted)]">{{ $email }}</p>
    </div>
</div>
