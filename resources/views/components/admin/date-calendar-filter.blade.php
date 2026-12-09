@props([
    'date',
    'exportOptions' => [],
    'exportWarning' => null,
    'exportConfirmTitle' => null,
    'exportSheets' => ['RekapHarian'],
])

@php
    $selected = \Illuminate\Support\Carbon::parse($date);
    $weekStart = $selected->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
    $today = now(\App\Support\DisplayDateTime::timezone())->toDateString();
    $weekDays = collect(range(0, 6))->map(fn (int $offset) => [
        'date' => $weekStart->copy()->addDays($offset)->toDateString(),
        'label' => \App\Support\IndonesianDate::format($weekStart->copy()->addDays($offset), 'D'),
        'day' => $weekStart->copy()->addDays($offset)->format('j'),
        'today' => $weekStart->copy()->addDays($offset)->toDateString() === $today,
        'indicator' => null,
    ])->all();
@endphp

<form
    method="GET"
    action="{{ route('admin.rekap-harian') }}"
    x-data="{
        selected: @js($date),
        select(value) {
            if (!value) return;
            this.selected = value;
            this.$nextTick(() => this.$root.requestSubmit());
        },
        shiftWeek(direction) {
            const date = new Date(this.selected + 'T00:00:00');
            date.setDate(date.getDate() + (direction * 7));
            const value = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
            this.select(value);
        },
    }"
    x-on:admin-calendar-select.window="select($event.detail.date)"
    x-on:admin-calendar-week.window="shiftWeek($event.detail.direction)"
    class="w-full min-w-0"
>
    <input type="hidden" name="date" x-bind:value="selected">

    <div class="sm:hidden">
        <div class="flex min-w-0 items-center gap-2">
            <div class="min-w-0 flex-1" x-on:input="select($event.target.value)">
                <x-ui.date-picker
                    mode="single"
                    name="mobile_recap_date"
                    :label="__('Tanggal rekap')"
                    :value="$date"
                    :clearable="false"
                    class="w-full"
                />
            </div>
            @if ($exportOptions !== [])
                <x-ui.export-button
                    :options="$exportOptions"
                    :confirm-title="$exportConfirmTitle"
                    :sheets="$exportSheets"
                    :warning="$exportWarning"
                    modal-id="admin-daily-export-mobile-dialog"
                    class="w-auto min-w-0 shrink-0"
                />
            @endif
        </div>
    </div>

    <div class="hidden min-w-0 sm:block">
        <x-attendance.calendar
            :week-days="$weekDays"
            :selected-date="$date"
            :selected-month-label="\App\Support\IndonesianDate::format($selected, 'F Y')"
            :calendar-month-label="\App\Support\IndonesianDate::format($selected, 'F Y')"
            :today-date="$today"
            interaction="alpine"
        >
            @if ($exportOptions !== [])
                <x-slot:actions>
                    <x-ui.export-button
                        :options="$exportOptions"
                        :confirm-title="$exportConfirmTitle"
                        :sheets="$exportSheets"
                        :warning="$exportWarning"
                        modal-id="admin-daily-export-desktop-dialog"
                        class="w-auto shrink-0"
                    />
                </x-slot:actions>
            @endif
        </x-attendance.calendar>
    </div>
</form>
