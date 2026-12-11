@props([
    'seconds' => 0,
])

@php
    $initialSeconds = max(0, (int) $seconds);
    $initialLabel = \App\Support\Duration::compact($initialSeconds);
@endphp

{{-- Satuan singkat (jam/menit) diterjemahkan; format akhir "Xj Ym" identik. --}}
@php
    $hourUnit = __('j');
    $minuteUnit = __('m');
@endphp

{{-- Durasi berjalan dihitung lokal di browser; tidak memicu round-trip Livewire. --}}
<span
    {{ $attributes->merge(['class' => 'tabular-nums']) }}
    x-data="{
        seconds: @js($initialSeconds),
        hourUnit: @js($hourUnit),
        timerId: null,
        label() {
            const total = Math.max(0, this.seconds);

            return Math.floor(total / 3600) + this.hourUnit + ' ' + Math.floor((total % 3600) / 60) + this.minuteUnit;
        },
        init() {
            this.timerId = setInterval(() => { this.seconds += 30; }, 30000);
        },
        destroy() {
            if (this.timerId !== null) {
                clearInterval(this.timerId);
                this.timerId = null;
            }
        },
    }"
    x-text="label()"
>{{ $initialLabel }}</span>
