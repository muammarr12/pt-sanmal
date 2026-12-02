import 'flatpickr/dist/flatpickr.css';

import attendanceCamera from './components/attendance-camera.js';
import locationAddressPicker from './components/location-address-picker.js';
import attendanceDatePicker from './components/attendance-date-picker.js';
import datePicker from './components/date-picker.js';
import submitGuard from './components/submit-guard.js';
import temporaryPasswordCopy from './components/temporary-password-copy.js';
import { authClock, authForm } from './components/auth-bench.js';
import { employeeDashboardClock } from './components/employee-dashboard.js';

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    if (!event.target.closest('[data-theme-toggle]')) {
        return;
    }

    const appearance = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    const flux = window.Flux;

    if (flux && 'appearance' in flux) {
        flux.appearance = appearance;

        return;
    }

    if (typeof flux?.applyAppearance === 'function') {
        flux.applyAppearance(appearance);

        return;
    }

    document.documentElement.classList.toggle('dark', appearance === 'dark');

    try {
        window.localStorage.setItem('flux.appearance', appearance);
    } catch {
        // The page can still switch themes if browser storage is unavailable.
    }
});

/* Terapkan kembali tema setelah navigasi Livewire (wire:navigate) agar tidak ada
   flash light-to-dark saat berpindah halaman. @fluxAppearance hanya berjalan sekali
   pada muat awal halaman, sehingga perlu di-re-apply setelah navigasi client-side. */
const reapplyTheme = () => {
    const appearance = window.localStorage.getItem('flux.appearance') || 'system';
    if (window.Flux && typeof window.Flux.applyAppearance === 'function') {
        window.Flux.applyAppearance(appearance);
    }
};

window.addEventListener('livewire:navigated', reapplyTheme);

// Daftarkan komponen sebelum Alpine (bawaan Livewire) mulai berjalan.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('attendanceCamera', attendanceCamera);
    window.Alpine.data('locationAddressPicker', locationAddressPicker);
    window.Alpine.data('attendanceDatePicker', attendanceDatePicker);
    window.Alpine.data('datePicker', datePicker);
    window.Alpine.data('submitGuard', submitGuard);
    window.Alpine.data('temporaryPasswordCopy', temporaryPasswordCopy);
    window.Alpine.data('authClock', authClock);
    window.Alpine.data('authForm', authForm);
    window.Alpine.data('employeeDashboardClock', employeeDashboardClock);
});


