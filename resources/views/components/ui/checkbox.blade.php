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
    $hasError = filled($name) && $errorBag?->has($name);
    $showValidationError = $showError && $hasError;
    $isInvalid = $invalid ?? $hasError;
    $ariaInvalid = $invalid === null
        ? ($attributes->get('aria-invalid') ?? ($isInvalid ? 'true' : null))
        : ($isInvalid ? 'true' : 'false');
    $dataInvalid = $invalid === null
        ? ($attributes->get('data-invalid') ?? ($isInvalid ? '' : null))
        : ($isInvalid ? '' : null);

    $describedBy = preg_split('/\\s+/', trim((string) $attributes->get('aria-describedby'))) ?: [];
    $describedBy = array_filter($describedBy);

    if (filled($description)) {
        $describedBy[] = $controlId.'-description';
    }

    if ($showValidationError) {
        $describedBy[] = $controlId.'-error';
    }

    $describedBy = implode(' ', array_unique($describedBy));
@endphp

<div class="min-w-0">
    <flux:field variant="inline">
        <flux:checkbox
            :name="$name"
            :id="$controlId"
            :checked="$checked"
            :aria-invalid="$ariaInvalid"
            :data-invalid="$dataInvalid"
            :aria-describedby="filled($describedBy) ? $describedBy : null"
            {{ $attributes->except(['aria-invalid', 'data-invalid', 'aria-describedby', 'label', 'description']) }}
        />

        @if (filled($label))
            <flux:label :for="$controlId">{{ $label }}</flux:label>
        @endif

        @if (filled($description))
            <flux:description :id="$controlId.'-description'">{{ $description }}</flux:description>
        @endif

        @if ($showValidationError)
            <flux:error :name="$name" :id="$controlId.'-error'" />
        @endif
    </flux:field>
</div>
