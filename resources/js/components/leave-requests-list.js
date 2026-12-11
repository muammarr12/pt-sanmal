/**
 * Daftar permohonan karyawan (Livewire) — state Alpine terdaftar.
 *
 * Tanggung jawab:
 * - membuka/menutup modal detail dan modal pembatalan;
 * - memulihkan fokus ke tombol pemicu setelah modal ditutup
 *   (menggantikan dua x-effect identik pada elemen akar).
 */
export default function leaveRequestsList() {
    return {
        detailOpen: false,
        selectedItem: null,
        detailTrigger: null,
        cancelOpen: false,
        cancelTarget: null,
        cancelTrigger: null,

        init() {
            this.$watch('detailOpen', (open) => {
                if (!open) this.restoreFocus('detailTrigger');
            });
            this.$watch('cancelOpen', (open) => {
                if (!open) this.restoreFocus('cancelTrigger');
            });
        },

        openDetail(item, trigger) {
            this.selectedItem = item;
            this.detailTrigger = trigger;
            this.detailOpen = true;
        },
        closeDetail() {
            this.detailOpen = false;
        },
        openCancel(target, trigger) {
            this.cancelTarget = target;
            this.cancelTrigger = trigger;
            this.cancelOpen = true;
        },
        closeCancel() {
            this.cancelOpen = false;
        },

        restoreFocus(triggerKey) {
            const trigger = this[triggerKey];
            if (!trigger) return;

            this[triggerKey] = null;
            this.$nextTick(() => trigger.focus());
        },
    };
}
