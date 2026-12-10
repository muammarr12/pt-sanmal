<x-layouts::app :title="__('Dashboard')">
    <x-ui.page
        :gap="$isManager ? '4' : '4'"
        x-data="{
            presentToday: {{ $presentToday ?? 0 }},
            activeEmployees: {{ $activeEmployees ?? 0 }},
            incompleteToday: {{ $incompleteToday ?? 0 }},
            needsReviewToday: {{ $needsReviewToday ?? 0 }},
            noRecordToday: {{ $noRecordToday ?? 0 }},
            onLeaveToday: {{ $onLeaveToday ?? 0 }},
            pendingLeave: {{ $pendingLeave ?? 0 }},
            pendingOvertime: {{ $pendingOvertime ?? 0 }},
            pendingPasswordResets: {{ $pendingPasswordResets ?? 0 }},
            attendancePercent() {
                return this.activeEmployees > 0
                    ? Math.min(100, Math.round((this.presentToday / this.activeEmployees) * 100))
                    : 0;
            },
            totalPending() {
                return this.pendingLeave + this.pendingOvertime + this.pendingPasswordResets;
            },
        }"
        x-init="
            const userId = {{ auth()->id() ?? 0 }};
            const isManager = {{ $isManager ? 'true' : 'false' }};

            if (! window.Echo) {
                return;
            }

            // Manager: dengar event kehadiran dari semua pegawai via wildcard channel.
            if (isManager) {
                window.Echo.private('attendance.*')
                    .listen('.AttendanceRecorded', () => {
                        this.presentToday = this.presentToday + 1;
                        this.incompleteToday = Math.max(0, this.incompleteToday - 1);
                    });

                window.Echo.private('overtime.*')
                    .listen('.OvertimeApproved', (e) => {
                        if (e.state === 'completed' || e.state === 'cancelled') {
                            this.pendingOvertime = Math.max(0, this.pendingOvertime - 1);
                        }
                    });
            }

            // Karyawan: dengar event atas pengajuan milik sendiri.
            if (userId && ! isManager) {
                window.Echo.private(`attendance.${userId}`)
                    .listen('.AttendanceRecorded', () => {
                        // Status diupdate oleh halaman sendiri, tidak perlu ubah counter dashboard.
                    });

                window.Echo.private(`overtime.${userId}`)
                    .listen('.OvertimeApproved', () => {
                        // Status diupdate oleh halaman sendiri, tidak perlu ubah counter dashboard.
                    });
            }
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
