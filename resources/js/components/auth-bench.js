/**
 * Komponen Alpine untuk halaman autentikasi SanMal:
 * - authClock: jam digital WITA (Asia/Makassar) bertabular secara real-time.
 * - authForm: deteksi Caps Lock, pengaman submit ganda, serta validasi aturan kata sandi langsung.
 */
export function authClock() {
    return {
        time: '',
        date: '',
        timerId: null,

        init() {
            this.update();
            this.timerId = setInterval(() => this.update(), 1000);
        },

        destroy() {
            if (this.timerId !== null) {
                clearInterval(this.timerId);
                this.timerId = null;
            }
        },

        update() {
            const now = new Date();
            const timeZone = this.$el?.dataset?.timezone || 'Asia/Makassar';
            this.time = new Intl.DateTimeFormat('id-ID', {
                timeZone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            })
                .format(now)
                .replace(/\./g, ':');

            this.date = new Intl.DateTimeFormat('id-ID', {
                timeZone,
                weekday: 'long',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            }).format(now);
        },
    };
}

export function authForm({ trackPassword = false, trackConfirmation = false } = {}) {
    return {
        capsLockOn: false,
        submitting: false,
        password: '',
        passwordConfirmation: '',
        trackPassword,
        trackConfirmation,

        handleKey(event) {
            if (typeof event?.getModifierState === 'function') {
                this.capsLockOn = event.getModifierState('CapsLock');
            }
        },

        handleSubmit() {
            if (this.submitting) {
                return;
            }
            this.submitting = true;
        },

        get hasMinLength() {
            return this.password.length >= 8;
        },

        get hasLetter() {
            return /[A-Za-z]/.test(this.password);
        },

        get hasNumber() {
            return /[0-9]/.test(this.password);
        },

        get passwordsMatch() {
            return (
                this.password.length > 0 &&
                this.passwordConfirmation.length > 0 &&
                this.password === this.passwordConfirmation
            );
        },
    };
}
