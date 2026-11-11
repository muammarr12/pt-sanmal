@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'rows' => 4,
    'resize' => 'vertical',
    'showError' => true,
])

@php
    $controlId = $id ?? $name;
    $describedBy = collect(preg_split('/\\s+/', trim((string) $attributes->get('aria-describedby'))))
        ->filter();

    if (filled($description) && filled($controlId)) {
        $describedBy->push($controlId.'-description');
    }

    if ($showError && filled($name) && ($errors ?? app('view')->shared('errors'))?->has($name) && filled($controlId)) {
        $describedBy->push($controlId.'-error');
    }

    $describedBy = $describedBy->unique()->implode(' ');
@endphp

<x-ui.field
    :name="$name"
    :id="$controlId"
    :label="$label"
    :description="$description"
    :show-error="$showError"
>
    <flux:textarea
        :name="$name"
        :id="$controlId"
        :rows="$rows"
        :resize="$resize"
        :aria-describedby="$describedBy !== '' ? $describedBy : null"
        {{ $attributes->except('aria-describedby')->class(['w-full']) }}
    >{{ $slot }}</flux:textarea>
</x-ui.field>
