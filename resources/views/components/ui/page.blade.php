@props([
    'maxWidth' => '7xl',
    'gap' => '4',
])

@php
    $maxWidthClass = match ($maxWidth) {
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
        '5xl' => 'max-w-5xl',
        '6xl' => 'max-w-6xl',
        'full' => 'max-w-full',
        default => 'max-w-7xl',
    };

    $gapClass = match ((string) $gap) {
        '3' => 'gap-3',
        '4' => 'gap-4 sm:gap-5',
        '5' => 'gap-5 sm:gap-6',
        '6' => 'gap-6 sm:gap-6',
        default => 'gap-5 sm:gap-6',
    };
@endphp

<div
    {{ $attributes->class([
        "mx-auto flex w-full min-w-0 {$maxWidthClass} flex-col {$gapClass}",
    ]) }}
>
    {{ $slot }}
</div>
