@props([
    'label',
    'labelClass' => 'text-sm text-sanmal-text-muted ',
    'valueClass' => 'mt-1 text-sm text-sanmal-text-primary ',
])

<div {{ $attributes->class(['min-w-0 break-words']) }}>
    <dt class="{{ $labelClass }}">{{ $label }}</dt>
    <dd class="{{ $valueClass }}">{{ $slot }}</dd>
</div>
