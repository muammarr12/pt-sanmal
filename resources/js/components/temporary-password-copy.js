/**
 * Alpine component untuk mengambil dan menyalin password sementara pegawai.
 *
 * Password hanya diminta melalui endpoint terotorisasi. Komponen ini mendukung
 * penayangan langsung, penyalinan satu klik, dan fallback manual jika clipboard
 * browser tidak tersedia.
 */
export default function temporaryPasswordCopy({ url, csrf }) {
    return {
        copying: false,
        revealed: false,
        passwordVisible: true,
        manualPassword: '',
        fallbackPassword: '',
        copied: false,
        message: '',
        timeoutId: null,

        async copyText(value) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(value);

                    return true;
                } catch {
                    // Lanjutkan ke fallback execCommand
                }
            }

            const textarea = document.createElement('textarea');
            textarea.value = value;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            textarea.style.pointerEvents = 'none';
            document.body.appendChild(textarea);
            textarea.select();
            textarea.setSelectionRange(0, textarea.value.length);

            let success = false;

            try {
                success = document.execCommand('copy');
            } catch {
                success = false;
            } finally {
                textarea.remove();
            }

            return success;
        },

        focusManualInput() {
            this.$refs.manualPasswordInput?.focus();
            this.$refs.manualPasswordInput?.select();
        },

        async revealTemporaryPassword() {
            if (this.copying) {
                return;
            }

            this.copying = true;
            this.message = 'Password sementara sedang dimuat…';
            this.manualPassword = '';
            this.revealed = false;
            this.passwordVisible = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Password sementara belum dapat dimuat. Coba lagi.');
                }

                const data = await response.json();

                if (typeof data.password !== 'string' || data.password.length === 0) {
                    throw new Error('Password sementara belum dapat dimuat. Coba lagi.');
                }

                this.manualPassword = data.password;
                this.fallbackPassword = data.password;
                this.revealed = true;
                this.message = 'Password sementara siap disalin.';
            } catch (error) {
                this.message = error.message || 'Password sementara belum dapat dimuat. Coba lagi.';
            } finally {
                this.copying = false;
            }
        },

        async togglePasswordVisibility() {
            if (this.copying) {
                return;
            }

            if (this.passwordVisible) {
                this.passwordVisible = false;

                return;
            }

            if (!this.manualPassword) {
                await this.revealTemporaryPassword();
            }

            if (this.manualPassword) {
                this.passwordVisible = true;
            }
        },

        async copyManualPassword() {
            if (!this.manualPassword) {
                return;
            }

            try {
                const success = await this.copyText(this.manualPassword);

                if (success) {
                    this.copied = true;
                    this.message = 'Password sementara berhasil disalin.';
                } else {
                    this.passwordVisible = true;
                    this.revealed = true;
                    this.message = 'Clipboard tidak tersedia. Salin password yang terlihat di kolom berikut.';
                    this.$nextTick(() => this.focusManualInput());
                }
            } catch {
                this.passwordVisible = true;
                this.revealed = true;
                this.message = 'Clipboard tidak tersedia. Salin password yang terlihat di kolom berikut.';
                this.$nextTick(() => this.focusManualInput());
            }
        },

        /**
         * Aksi 1-klik: langsung mengambil dan menyalin password tanpa memerlukan reveal manual.
         */
        async copyTemporaryPassword() {
            if (this.copying) {
                return;
            }

            this.copying = true;
            this.message = '';
            this.copied = false;

            if (this.timeoutId) {
                clearTimeout(this.timeoutId);
                this.timeoutId = null;
            }

            try {
                let password = this.manualPassword;

                if (!password) {
                    const response = await fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                        },
                    });

                    if (!response.ok) {
                        throw new Error('Password sementara belum dapat dimuat. Coba lagi.');
                    }

                    const data = await response.json();

                    if (typeof data.password !== 'string' || data.password.length === 0) {
                        throw new Error('Password sementara belum dapat dimuat. Coba lagi.');
                    }

                    password = data.password;
                    this.manualPassword = password;
                    this.fallbackPassword = password;
                }

                const success = await this.copyText(password);

                if (success) {
                    this.copied = true;
                    this.message = 'Password sementara berhasil disalin.';
                    this.timeoutId = setTimeout(() => {
                        this.copied = false;
                    }, 4000);
                } else {
                    this.revealed = true;
                    this.passwordVisible = true;
                    this.message = 'Clipboard tidak tersedia. Salin password yang terlihat di kolom berikut.';
                    this.$nextTick(() => this.focusManualInput());
                }
            } catch (error) {
                this.message = error.message || 'Password sementara belum dapat dimuat. Coba lagi.';
            } finally {
                this.copying = false;
            }
        },
    };
}
