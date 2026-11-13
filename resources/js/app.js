import 'flatpickr/dist/flatpickr.css';

import attendanceCamera from './components/attendance-camera.js';
import locationAddressPicker from './components/location-address-picker.js';
import attendanceDatePicker from './components/attendance-date-picker.js';
import datePicker from './components/date-picker.js';
import submitGuard from './components/submit-guard.js';
import temporaryPasswordCopy from './components/temporary-password-copy.js';
import adminMobileHeader from './components/admin-mobile-header.js';

// Daftarkan komponen sebelum Alpine (bawaan Livewire) mulai berjalan.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('attendanceCamera', attendanceCamera);
    window.Alpine.data('locationAddressPicker', locationAddressPicker);
    window.Alpine.data('attendanceDatePicker', attendanceDatePicker);
    window.Alpine.data('datePicker', datePicker);
    window.Alpine.data('submitGuard', submitGuard);
    window.Alpine.data('temporaryPasswordCopy', temporaryPasswordCopy);
    window.Alpine.data('adminMobileHeader', adminMobileHeader);
});
