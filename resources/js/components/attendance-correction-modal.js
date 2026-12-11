/**
 * Modal koreksi kontekstual harian (admin) — state Alpine terdaftar.
 *
 * Konfigurasi awal (tab aktif, label, opsi zona waktu/jenis kerja,
 * nilai default, redisplay old()) disuntik dari server melalui argumen
 * `config`; file ini hanya memuat interaksi klien: navigasi langkah,
 * validasi ringan, ringkasan "sesudah", dan pengiriman fetch.
 */
export default function attendanceCorrectionModal(config) {
    return {
        ...config,

        syncSelectedEvent(id) {
            const key = String(id);
            if (this.events[key]) {
                this.edit.recordId = key;
                this.edit.recordedAtLocal = this.events[key].localValue;
                this.edit.timezone = this.events[key].timezone;
                this.edit.workType = this.events[key].workType;
            }
        },
        handleExternalOpen(detail) {
            if (!detail || detail.modal !== this.modalName) {
                return;
            }
            this.step = 1;
            this.clientError = '';
            if (detail.tab) {
                this.activeTab = detail.tab;
            }
            if (detail.recordId) {
                this.syncSelectedEvent(detail.recordId);
            }
            document.dispatchEvent(new CustomEvent('modal-show', { detail: { name: this.modalName } }));
        },
        formAction() {
            if (this.activeTab === 'edit_event') {
                return this.events[this.edit.recordId]?.actionUrl || '';
            }
            return this.routes[this.activeTab] || '';
        },
        fmtDt(val) {
            return val ? val.replace('T', ' ') : '—';
        },
        afterSummaryLines() {
            const actionLine = 'Aksi: ' + (this.tabLabels[this.activeTab] || this.activeTab);
            if (this.activeTab === 'forgot_full_day') {
                const lines = [
                    actionLine,
                    'Masuk: ' + this.fmtDt(this.forgot.clockInLocal) + ' ' + (this.tzLabels[this.forgot.clockInTz] || '') + ' (' + (this.workLabels[this.forgot.clockInWork] || '') + ')',
                    'Pulang: ' + this.fmtDt(this.forgot.clockOutLocal) + ' ' + (this.tzLabels[this.forgot.clockOutTz] || '') + ' (' + (this.workLabels[this.forgot.clockOutWork] || '') + ')',
                ];
                if (this.forgot.includeOvertime) {
                    lines.push('Mulai Lembur: ' + this.fmtDt(this.forgot.overtimeStartLocal) + ' ' + (this.tzLabels[this.forgot.overtimeStartTz] || '') + ' (' + (this.workLabels[this.forgot.overtimeStartWork] || '') + ') · Disetujui');
                }
                return lines;
            }
            if (this.activeTab === 'complete_clock_out') {
                return [
                    actionLine,
                    'Pulang: ' + this.fmtDt(this.completeOut.clockOutLocal) + ' ' + (this.tzLabels[this.completeOut.clockOutTz] || '') + ' (' + (this.workLabels[this.completeOut.clockOutWork] || '') + ')',
                ];
            }
            if (this.activeTab === 'edit_event') {
                const ev = this.events[this.edit.recordId];
                return [
                    'Event: ' + (ev ? ev.typeLabel : '—'),
                    'Waktu baru: ' + this.fmtDt(this.edit.recordedAtLocal) + ' ' + (this.tzLabels[this.edit.timezone] || '') + ' (' + (this.workLabels[this.edit.workType] || '') + ')',
                ];
            }
            if (this.activeTab === 'confirm_present') {
                return [
                    'Status baru: Hadir (Peninjauan selesai)',
                    'Jam aktual dipertahankan: ' + this.before.clockIn + ' – ' + this.before.clockOut,
                ];
            }
            return [
                'Status baru: ' + (this.statusLabels[this.newStatus] || this.newStatus),
            ];
        },
        proceedToStep2() {
            if (!this.reason || this.reason.trim().length < 5) {
                this.clientError = 'Alasan koreksi wajib diisi minimal 5 karakter.';
                return;
            }
            if (this.$refs.correctionForm && !this.$refs.correctionForm.reportValidity()) {
                this.clientError = 'Lengkapi seluruh kolom waktu yang wajib diisi sebelum melanjutkan.';
                return;
            }
            this.clientError = '';
            this.step = 2;
        },
        async submitCorrection() {
            if (this.submitting || !this.$refs.correctionForm) {
                return;
            }
            this.submitting = true;
            this.clientError = '';
            try {
                const response = await fetch(this.formAction(), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(this.$refs.correctionForm),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const firstFieldError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                    this.clientError = firstFieldError || payload.message || 'Gagal menyimpan koreksi. Periksa kembali isian Anda.';
                    this.step = 1;
                    this.submitting = false;
                    return;
                }
                if (payload.redirect) {
                    window.location.assign(payload.redirect);
                } else {
                    window.location.reload();
                }
            } catch (error) {
                this.clientError = 'Terjadi gangguan jaringan saat menyimpan koreksi. Silakan coba lagi.';
                this.step = 1;
                this.submitting = false;
            }
        },
    };
}
