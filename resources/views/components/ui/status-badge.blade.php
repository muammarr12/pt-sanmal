@props([
    'status',
    'size' => null,
    'fallbackLabel' => null,
])

@php
    $tone = $status?->tone()->value ?? 'neutral';
    $icon = $status?->icon() ?? 'question-mark-circle';
    $token = $status?->token();
    $label = $status?->label() ?? $fallbackLabel ?? '—';
@endphp

<x-ui.badge :color="$tone" :size="$size" :data-status-token="$token" {{ $attributes }}>
    <span class="inline-flex items-center gap-1.5">
        <flux:icon :name="$icon" class="size-3.5 shrink-0" aria-hidden="true" />
        <span>{{ $label }}</span>
    </span>
</x-ui.badge>
