/**
 * Alpine component untuk menyalin password sementara pegawai.
 *
 * Password hanya diminta ke endpoint terotorisasi saat admin menekan "Salin password".
 * Jika clipboard browser tidak tersedia, password ditampilkan di kolom manual (fallbackPassword).
 */
export default function temporaryPasswordCopy({ url, csrf }) {
    return {
        copying: false,
        copied: false,
        fallbackPassword: '',
        message: '',
        timeoutId: null,

        async copyText(value) {
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(value);

                    return true;
                } catch {
                    // Lanjut ke fallback execCommand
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

        async copyTemporaryPassword() {
            if (this.copying) {
                return;
            }

            this.copying = true;
            this.copied = false;
            this.fallbackPassword = '';
            this.message = '';
            clearTimeout(this.timeoutId);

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

                if (response.status === 410) {
                    throw new Error('Kata sandi sementara sudah kedaluwarsa. Buat kata sandi baru.');
                }

                if (!response.ok) {
                    throw new Error('Kata sandi sementara belum dapat dimuat. Coba lagi.');
                }

                const { password } = await response.json();

                if (typeof password !== 'string' || password.length === 0) {
                    throw new Error('Kata sandi sementara belum dapat dimuat. Coba lagi.');
                }

                if (await this.copyText(password)) {
                    this.copied = true;
                    this.message = 'Kata sandi sementara berhasil disalin.';
                    this.timeoutId = setTimeout(() => {
                        this.copied = false;
                    }, 4000);
                } else {
                    this.fallbackPassword = password;
                    this.message = 'Clipboard tidak tersedia. Salin kata sandi dari kolom di atas.';
                    this.$nextTick(() => {
                        this.$refs.manualPassword?.focus();
                        this.$refs.manualPassword?.select();
                    });
                }
            } catch (error) {
                this.message = error.message || 'Kata sandi sementara belum dapat dimuat. Coba lagi.';
            } finally {
                this.copying = false;
            }
        },
    };
}
