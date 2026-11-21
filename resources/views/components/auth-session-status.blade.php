@props([
    'status',
])

@if ($status)
    <div role="status" aria-live="polite" {{ $attributes->class('flex items-start gap-3 rounded-xl border border-sanmal-success-text/20 bg-sanmal-success-surface px-4 py-3 text-sm text-sanmal-success-text') }}>
        <flux:icon name="check-circle" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <p class="font-medium leading-relaxed">{{ $status }}</p>
    </div>
@endif
