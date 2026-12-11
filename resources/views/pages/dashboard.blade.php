<x-layouts::app :title="__('Dashboard')">
    <x-ui.page
        gap="4"
        x-data="{
            metrics: {{ \Illuminate\Support\Js::from($metrics ?? []) }},
            attendancePercent() {
                return this.metrics.activeEmployees > 0
                    ? Math.min(100, Math.round((this.metrics.presentToday / this.metrics.activeEmployees) * 100))
                    : 0;
            },
        }"
        x-init="
            const isManager = {{ $isManager ? 'true' : 'false' }};

            if (! window.Echo) {
                return;
            }

            // Manager: dengar event kehadiran dari semua pegawai via wildcard channel.
            if (isManager) {
                window.Echo.private('attendance.*')
                    .listen('.AttendanceRecorded', () => {
                        this.metrics.presentToday = this.metrics.presentToday + 1;
                        this.metrics.incompleteToday = Math.max(0, this.metrics.incompleteToday - 1);
                    });

                window.Echo.private('overtime.*')
                    .listen('.OvertimeApproved', (e) => {
                        if (e.state === 'completed' || e.state === 'cancelled') {
                            this.metrics.pendingOvertime = Math.max(0, this.metrics.pendingOvertime - 1);
                        }
                    });
            }

            /* Karyawan tidak lagi memegang channel privat: dua handler sebelumnya kosong
               sehingga hanya membebani koneksi private channel tanpa memperbarui metrik. */
        "
    >
        <x-ui.flash-message />

        @if ($isManager)
            <x-admin.dashboard.overview
                :today="$today"
                :today-date="$todayDate"
                :active-employees="$activeEmployees"
                :present-today="$presentToday"
                :incomplete-today="$incompleteToday"
                :needs-review-today="$needsReviewToday"
                :no-record-today="$noRecordToday"
                :on-leave-today="$onLeaveToday ?? 0"
                :reporting-timezone="$reportingTimezone ?? config('sanmal.reporting_timezone', 'Asia/Makassar')"
                :timezone-label="$timezoneLabel ?? 'WITA'"
                :pending-leave="$pendingLeave"
                :pending-overtime="$pendingOvertime"
                :pending-password-resets="$pendingPasswordResets ?? 0"
                :recent-attendance="$recentAttendance"
                :needs-review-items="$needsReviewItems ?? null"
                :needs-review-count="$needsReviewCount ?? 0"
            />
        @else
            <x-employee.dashboard.overview
                :today="$today"
                :employee-dashboard="$employeeDashboard ?? null"
            />
        @endif
    </x-ui.page>
</x-layouts::app>
