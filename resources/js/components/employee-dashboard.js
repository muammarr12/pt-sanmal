/**
 * Komponen Alpine untuk telemetri jam dan durasi kerja langsung pada Dashboard Pegawai SanMal.
 * Memperbarui jam WITA/sesi secara real-time dan menghitung durasi berjalan dari timestamp masuk efektif.
 */
export function employeeDashboardClock({ timezone = 'Asia/Makassar', clockInIso = null, isRunning = false, initialDuration = '' } = {}) {
    return {
        timezone,
        clockInIso,
        isRunning,
        time: '',
        elapsed: initialDuration,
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
            try {
                this.time = new Intl.DateTimeFormat('id-ID', {
                    timeZone: this.timezone || 'Asia/Makassar',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                })
                    .format(now)
                    .replace(/\./g, ':');
            } catch {
                this.time = now.toTimeString().slice(0, 8);
            }

            if (this.isRunning && this.clockInIso) {
                const startMs = Date.parse(this.clockInIso);
                if (!Number.isNaN(startMs)) {
                    const diffMinutes = Math.max(0, Math.floor((now.getTime() - startMs) / 60000));
                    const hours = Math.floor(diffMinutes / 60);
                    const minutes = String(diffMinutes % 60).padStart(2, '0');
                    this.elapsed = `${hours}j ${minutes}m`;
                }
            }
        },
    };
}
