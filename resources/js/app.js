import 'flatpickr/dist/flatpickr.css';

import attendanceCamera from './components/attendance-camera.js';
import attendanceDatePicker from './components/attendance-date-picker.js';
import submitGuard from './components/submit-guard.js';
import temporaryPasswordCopy from './components/temporary-password-copy.js';

// Daftarkan komponen sebelum Alpine (bawaan Livewire) mulai berjalan.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('attendanceCamera', attendanceCamera);
    window.Alpine.data('attendanceDatePicker', attendanceDatePicker);
    window.Alpine.data('submitGuard', submitGuard);
    window.Alpine.data('temporaryPasswordCopy', temporaryPasswordCopy);
});
