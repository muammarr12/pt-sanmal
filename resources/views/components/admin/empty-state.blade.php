@props([
    'message' => 'Tidak ada data untuk ditampilkan.',
    'colspan' => null,
    'flat' => false,
    'dashed' => false,
])

<x-ui.empty-state
    :message="$message"
    :colspan="$colspan"
    :flat="$flat"
    :dashed="$dashed"
    {{ $attributes }}
>
    {{ $slot }}
</x-ui.empty-state>
