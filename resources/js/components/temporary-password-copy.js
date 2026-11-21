/**
 * Alpine component untuk mengambil dan menyalin password sementara pegawai.
 *
 * Password tidak dirender pada HTML awal dan hanya diminta melalui endpoint
 * terotorisasi. Komponen ini mendukung aksi salin langsung (1 klik tanpa reveal)
 * serta tetap menyediakan fallback manual jika clipboard API browser tidak tersedia.
 */
export default function temporaryPasswordCopy({ url, csrf }) {
    return {
        copying: false,
        revealed: false,
        passwordVisible: false,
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
            this.message = '';
            this.manualPassword = '';
            this.revealed = false;
            this.passwordVisible = false;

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
                    throw new Error('Password sementara tidak dapat diambil.');
                }

                const data = await response.json();

                if (typeof data.password !== 'string' || data.password.length === 0) {
                    throw new Error('Respons password tidak valid.');
                }

                this.manualPassword = data.password;
                this.fallbackPassword = data.password;
                this.revealed = true;
                this.message = 'Password siap ditampilkan atau disalin.';
            } catch (error) {
                this.message = error.message || 'Password gagal diambil. Silakan coba kembali.';
            } finally {
                this.copying = false;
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
                    this.message = 'Password berhasil disalin ke clipboard.';
                } else {
                    this.passwordVisible = true;
                    this.revealed = true;
                    this.message = 'Clipboard tidak tersedia. Tampilkan password, lalu salin secara manual.';
                    this.$nextTick(() => this.focusManualInput());
                }
            } catch {
                this.passwordVisible = true;
                this.revealed = true;
                this.message = 'Clipboard tidak tersedia. Tampilkan password, lalu salin secara manual.';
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
                        throw new Error('Password sementara tidak dapat diambil.');
                    }

                    const data = await response.json();

                    if (typeof data.password !== 'string' || data.password.length === 0) {
                        throw new Error('Respons password tidak valid.');
                    }

                    password = data.password;
                    this.manualPassword = password;
                    this.fallbackPassword = password;
                }

                const success = await this.copyText(password);

                if (success) {
                    this.copied = true;
                    this.message = 'Password berhasil disalin ke clipboard.';
                    this.timeoutId = setTimeout(() => {
                        this.copied = false;
                    }, 4000);
                } else {
                    this.revealed = true;
                    this.passwordVisible = true;
                    this.message = 'Clipboard tidak didukung browser. Salin password secara manual.';
                    this.$nextTick(() => this.focusManualInput());
                }
            } catch (error) {
                this.message = error.message || 'Password gagal diambil. Silakan coba kembali.';
            } finally {
                this.copying = false;
            }
        },
    };
}
