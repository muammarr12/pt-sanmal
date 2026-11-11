@props([
    'message' => 'Tidak ada data untuk ditampilkan.',
    'colspan' => null,
    'icon' => null,
    'title' => null,
    'flat' => false,
    'dashed' => false,
])

@if ($colspan)
    <tr>
        <td colspan="{{ $colspan }}" {{ $attributes->class(['px-4 py-8 text-center text-sm text-[var(--sanmal-text-muted)]']) }}>
            {{ $message }}
        </td>
    </tr>
@else
    <div {{ $attributes->class([
        'text-center text-sm text-[var(--sanmal-text-muted)]',
        $flat ? 'rounded-none border-0 bg-transparent p-6'
            : ($dashed ? 'rounded-[var(--sanmal-dialect-radius-lg)] border border-dashed border-sanmal-border bg-transparent p-6'
            : 'rounded-xl bg-sanmal-surface-card p-6 shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)] dark:bg-sanmal-surface-card-dark dark:shadow-none'),
    ]) }}>
        @if ($icon)
            <flux:icon :icon="$icon" class="mx-auto mb-3 size-6 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
        @endif

        @if ($title)
            <p class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</p>
        @endif

        <div @class(['mt-1' => $title])>{{ $slot->isNotEmpty() ? $slot : $message }}</div>

        @isset($action)
            <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $action }}</div>
        @endisset
    </div>
@endif
