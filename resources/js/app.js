import 'flatpickr/dist/flatpickr.css';

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
});

import attendanceCamera from './components/attendance-camera.js';
import locationAddressPicker from './components/location-address-picker.js';
import attendanceDatePicker from './components/attendance-date-picker.js';
import datePicker from './components/date-picker.js';
import submitGuard from './components/submit-guard.js';
import temporaryPasswordCopy from './components/temporary-password-copy.js';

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

// Daftarkan komponen sebelum Alpine (bawaan Livewire) mulai berjalan.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('attendanceCamera', attendanceCamera);
    window.Alpine.data('locationAddressPicker', locationAddressPicker);
    window.Alpine.data('attendanceDatePicker', attendanceDatePicker);
    window.Alpine.data('datePicker', datePicker);
    window.Alpine.data('submitGuard', submitGuard);
    window.Alpine.data('temporaryPasswordCopy', temporaryPasswordCopy);
});

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
