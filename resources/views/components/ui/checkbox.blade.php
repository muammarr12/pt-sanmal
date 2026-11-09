@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'checked' => null,
    'showError' => true,
    'invalid' => null,
])

@php
    $controlId = $id ?? $name;
    $errorBag = $errors ?? app('view')->shared('errors');
    $isInvalid = $invalid ?? (filled($name) && $errorBag?->has($name));
    $ariaInvalid = $invalid === null
        ? ($attributes->get('aria-invalid') ?? ($isInvalid ? 'true' : null))
        : ($isInvalid ? 'true' : 'false');
    $dataInvalid = $invalid === null
        ? ($attributes->get('data-invalid') ?? ($isInvalid ? '' : null))
        : ($isInvalid ? '' : null);
@endphp

<div class="min-w-0">
    <flux:checkbox
        :name="$name"
        :id="$controlId"
        :label="$label"
        :description="$description"
        :checked="$checked"
        :aria-invalid="$ariaInvalid"
        :data-invalid="$dataInvalid"
        {{ $attributes->except(['aria-invalid', 'data-invalid']) }}
    />

    @if ($showError && filled($name))
        <flux:error :name="$name" />
    @endif
</div>
