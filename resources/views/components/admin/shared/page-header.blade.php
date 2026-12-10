@props(['title', 'description' => null, 'mobileActionsInline' => false])

<x-ui.page-header :title="$title" :description="$description" :mobile-actions-inline="$mobileActionsInline" {{ $attributes }}>
    {{ $slot }}
</x-ui.page-header>
