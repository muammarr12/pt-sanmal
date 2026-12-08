<?php

it('renders attendance calendar markers with semantic tones and accessible labels', function (string $status, string $tone, string $label) {
    $this->blade('<x-attendance.calendar-indicator :status="$status" />', compact('status'))
        ->assertSee('bg-sanmal-'.$tone, false)
        ->assertSee($label)
        ->assertSee('sr-only', false);
})->with([
    'present' => ['present', 'success', 'Hadir'],
    'review' => ['review', 'warning', 'Perlu ditinjau'],
    'permission' => ['permission', 'info', 'Izin'],
    'leave' => ['leave', 'info', 'Cuti'],
    'sick' => ['sick', 'warning', 'Sakit'],
    'overtime' => ['overtime', 'warning', 'Lembur terjadwal'],
    'none' => ['none', 'text-muted', 'Tidak ada catatan'],
]);

it('does not render a marker for an unknown calendar status', function () {
    $this->blade('<x-attendance.calendar-indicator status="unknown" />')
        ->assertDontSee('rounded-full', false)
        ->assertDontSee('sr-only', false);
});
