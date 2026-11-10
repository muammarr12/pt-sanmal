/**
 * Alpine component untuk mengambil dan menyalin password sementara pegawai.
 *
 * Password tidak dirender pada HTML awal dan hanya diminta melalui endpoint
 * terotorisasi setelah admin memilih tindakan tampilkan. Nilai tidak disimpan
 * ke browser storage dan hanya berada pada state halaman yang sedang terbuka.
 */
export default function temporaryPasswordCopy({ url, csrf }) {
    return {
        copying: false,
        copied: false,
        revealed: false,
        passwordVisible: false,
        manualPassword: '',
        message: '',

        async copyText(value) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(value);

                    return true;
                } catch (error) {
                    // Lanjutkan ke fallback browser.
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
            this.copied = false;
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

            this.copied = false;

            try {
                const success = await this.copyText(this.manualPassword);

                if (success) {
                    this.copied = true;
                    this.message = 'Password berhasil disalin ke clipboard.';
                } else {
                    this.passwordVisible = true;
                    this.message = 'Clipboard tidak tersedia. Tampilkan password, lalu salin secara manual.';
                    this.$nextTick(() => this.focusManualInput());
                }
            } catch (error) {
                this.passwordVisible = true;
                this.message = 'Clipboard tidak tersedia. Tampilkan password, lalu salin secara manual.';
                this.$nextTick(() => this.focusManualInput());
            }
        },
    };
}
