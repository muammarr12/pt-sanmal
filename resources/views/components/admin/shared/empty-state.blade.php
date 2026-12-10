@props([
    'message' => 'Tidak ada data untuk ditampilkan.',
    'colspan' => null,
    'icon' => null,
    'title' => null,
    'flat' => false,
    'dashed' => false,
])

<x-ui.empty-state
    :message="$message"
    :colspan="$colspan"
    :icon="$icon"
    :title="$title"
    :flat="$flat"
    :dashed="$dashed"
    {{ $attributes }}
>
    {{ $slot }}
    @isset($action)
        <x-slot:action>{{ $action }}</x-slot:action>
    @endisset
</x-ui.empty-state>
