@props([
    'active',
    'inactive',
    'size',
])

{{-- Grup chip filter cepat status pengajuan; dipakai ulang oleh filter-toolbar (mobile & desktop).
     Variabel $statusOptions dan $status diwarisi dari scope pemanggil. --}}
@foreach ($statusOptions as $statusValue => $statusLabel)
    @php
        $isActive = $status === $statusValue;
        $statusTestKey = $statusValue === '' ? 'semua' : $statusValue;
    @endphp
    <button
        type="button"
        wire:click="setStatus('{{ $statusValue }}')"
        data-test="pengajuan-filter-{{ $statusTestKey }}"
        aria-pressed="{{ $isActive ? 'true' : 'false' }}"
        class="{{ $isActive ? $active : $inactive }} {{ $size }}"
    >
        {{ $statusLabel }}
    </button>
@endforeach
