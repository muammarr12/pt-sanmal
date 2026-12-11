import 'flatpickr/dist/flatpickr.css';

import attendanceCamera from './components/attendance-camera.js';
import attendanceCorrectionModal from './components/attendance-correction-modal.js';
import attendanceDatePicker from './components/attendance-date-picker.js';
import datePicker from './components/date-picker.js';
import leaveRequestsList from './components/leave-requests-list.js';
import submitGuard from './components/submit-guard.js';
import temporaryPasswordCopy from './components/temporary-password-copy.js';
import { authClock, authForm } from './components/auth-bench.js';
import { employeeDashboardClock } from './components/employee-dashboard.js';

/* === SanMal theme helper — satu pintu untuk semua toggle tema. ===
   - localStorage 'flux.appearance' tetap sumber kebenaran (kompatibel Flux v2).
   - Cookie 'sanmal-appearance' dicerminkan agar server merender
     <html class="dark"> saat reload & navigasi wire:navigate (anti-FOUC).
   - Setelah hydration window.Flux adalah objek reactive Alpine TANPA
     applyAppearance (lihat flux.min.js), jadi gunakan properti 'appearance'. */
const THEME_COOKIE = 'sanmal-appearance';
const darkSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

window.sanmalTheme = {
    /** Preferensi tersimpan: 'dark' | 'light' | 'system'. */
    storedAppearance() {
        try {
            return window.localStorage.getItem('flux.appearance') || 'system';
        } catch (e) {
            return 'system';
        }
    },
    /** Tema efektif setelah 'system' di-resolve terhadap preferensi OS. */
    resolvesToDark() {
        const stored = this.storedAppearance();

        return stored === 'dark' || (stored !== 'light' && darkSchemeQuery.matches);
    },
    writeCookie(appearance) {
        try {
            document.cookie = THEME_COOKIE + '=' + appearance + ';path=/;max-age=31536000;samesite=lax';
        } catch (e) {
            /* Cookie opsional; kegagalan tidak boleh memblokir pergantian tema. */
        }
    },
    /**
     * Pasang class tema pada <html> bila belum sesuai dengan preferensi tersimpan.
     * Mengembalikan true bila class harus dikoreksi.
     */
    applyToDocument() {
        const root = document.documentElement;
        const isDark = this.resolvesToDark();
        const needsCorrection = root.classList.contains('dark') !== isDark;

        if (needsCorrection) {
            root.classList.toggle('dark', isDark);
        }

        root.style.colorScheme = isDark ? 'dark' : '';

        return needsCorrection;
    },
    set(appearance) {
        const flux = window.Flux;

        if (flux && 'appearance' in flux) {
            /* Setelah hydration: properti reactive. Efek Alpine Flux yang
               menerapkan class, menyimpan localStorage, dan mengikuti OS. */
            flux.appearance = appearance;
        } else if (flux && typeof flux.applyAppearance === 'function') {
            /* Sebelum hydration: objek dari @fluxAppearance di head. */
            flux.applyAppearance(appearance);
        } else {
            document.documentElement.classList.toggle('dark', appearance === 'dark');
            try {
                window.localStorage.setItem('flux.appearance', appearance);
            } catch (e) {
                /* Penyimpanan bisa ditolak browser; tema tetap berpindah. */
            }
        }
        /* Cookie disinkronkan oleh observer class <html> di bawah, termasuk
           'system' yang di-resolve sesuai OS (bukan selalu 'light'). */
    },
    toggle() {
        const dark = document.documentElement.classList.contains('dark')
            || (window.Flux && window.Flux.dark === true);
        this.set(dark ? 'light' : 'dark');
    },
};

/* Matikan CSS transition sesaat ketika class tema berganti. Tanpa ini, komponen
   yang memiliki transition-colors/transition-all (link sidebar, tombol, kartu,
   pill) menganimasikan background dari warna terang ke gelap selama ±150 ms —
   itulah "flash putih" pada sebagian komponen. Mengubah transition menjadi none
   juga membatalkan transisi yang sudah sempat berjalan. */
let transitionBlocker = null;
const suppressThemeTransitions = () => {
    if (transitionBlocker) {
        return;
    }

    transitionBlocker = document.createElement('style');
    transitionBlocker.setAttribute('data-sanmal-theme-switch', '');
    transitionBlocker.textContent = '*,*::before,*::after{transition:none!important}';
    document.head.appendChild(transitionBlocker);

    /* Paksa style recalc agar warna baru diterapkan tanpa transisi. */
    void window.getComputedStyle(document.documentElement).backgroundColor;

    requestAnimationFrame(() => requestAnimationFrame(() => {
        transitionBlocker?.remove();
        transitionBlocker = null;
    }));
};

/* Satu observer untuk semua jalur perubahan tema: toggle, efek Flux, perubahan
   tema OS saat mode 'system', maupun replaceHtmlAttributes milik Livewire.
   Selain meredam transisi, cookie selalu dicerminkan dari tema efektif
   sehingga HTML berikutnya dari server tidak pernah basi. */
let lastDarkState = document.documentElement.classList.contains('dark');
new MutationObserver(() => {
    const isDark = document.documentElement.classList.contains('dark');

    if (isDark === lastDarkState) {
        return;
    }

    lastDarkState = isDark;
    suppressThemeTransitions();
    window.sanmalTheme.writeCookie(isDark ? 'dark' : 'light');
}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

/* wire:navigate menyalin atribut <html> dari HTML server atau dari snapshot
   cache tombol Back — keduanya bisa membawa class tema yang basi. onSwap
   berjalan sinkron tepat setelah swap, sebelum browser melukis frame, jadi
   tema dipulihkan tanpa sempat terlihat terang. Livewire sempat memaksa
   layout (restore scroll) sebelum onSwap, jadi transisi juga diredam. */
document.addEventListener('livewire:navigating', (event) => {
    event.detail?.onSwap?.(() => {
        if (window.sanmalTheme.applyToDocument()) {
            suppressThemeTransitions();
        }
    });
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    if (event.target.closest('[data-theme-toggle]')) {
        event.preventDefault();
        window.sanmalTheme.toggle();
    }
});

// Daftarkan komponen sebelum Alpine (bawaan Livewire) mulai berjalan.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('attendanceCamera', attendanceCamera);
    window.Alpine.data('attendanceCorrectionModal', attendanceCorrectionModal);
    window.Alpine.data('attendanceDatePicker', attendanceDatePicker);
    window.Alpine.data('datePicker', datePicker);
    window.Alpine.data('submitGuard', submitGuard);
    window.Alpine.data('temporaryPasswordCopy', temporaryPasswordCopy);
    window.Alpine.data('leaveRequestsList', leaveRequestsList);
    window.Alpine.data('authClock', authClock);
    window.Alpine.data('authForm', authForm);
    window.Alpine.data('employeeDashboardClock', employeeDashboardClock);
});


