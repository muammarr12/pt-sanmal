@props([
    'status' => null,
])

@php
    [$indicatorClass, $indicatorLabel] = match ($status) {
        'present' => ['bg-sanmal-success', __('Hadir')],
        'review' => ['bg-sanmal-warning', __('Perlu ditinjau')],
        'permission' => ['bg-sanmal-info', __('Izin')],
        'leave' => ['bg-sanmal-info', __('Cuti')],
        'sick' => ['bg-sanmal-warning', __('Sakit')],
        'overtime' => ['bg-sanmal-warning', __('Lembur terjadwal')],
        'none' => ['bg-sanmal-text-muted', __('Tidak ada catatan')],
        default => [null, null],
    };
@endphp

<span class="flex h-1.5 items-center justify-center">
    @if ($indicatorClass)
        <span class="size-1.5 rounded-full {{ $indicatorClass }}" aria-hidden="true"></span>
        <span class="sr-only">{{ $indicatorLabel }}</span>
    @endif
</span>
