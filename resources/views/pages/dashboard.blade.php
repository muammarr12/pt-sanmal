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
            pendingCorrections: {{ $pendingCorrections ?? 0 }},
            pendingPasswordResets: {{ $pendingPasswordResets ?? 0 }},
            attendancePercent() {
                return this.activeEmployees > 0
                    ? Math.min(100, Math.round((this.presentToday / this.activeEmployees) * 100))
                    : 0;
            },
            totalPending() {
                return this.pendingLeave + this.pendingOvertime + this.pendingCorrections + this.pendingPasswordResets;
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
                    })
                    .listen('.AttendanceCorrected', (e) => {
                        if (e.status === 'approved') {
                            this.pendingCorrections = Math.max(0, this.pendingCorrections - 1);
                        }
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
            <x-ui.page-header :title="__('Dashboard Administrasi')" :description="$today">
                <x-ui.button
                    :href="route('admin.pengajuan')"
                    variant="outline"
                    icon="inbox-stack"
                    class="w-full justify-center sm:flex-1 md:w-auto md:flex-none"
                    wire:navigate
                >
                    {{ __('Pusat Pengajuan') }}
                </x-ui.button>
                <x-ui.button
                    :href="route('admin.rekap-harian', ['date' => $todayDate])"
                    variant="primary"
                    icon="calendar"
                    class="w-full justify-center sm:flex-1 md:w-auto md:flex-none"
                    wire:navigate
                >
                    {{ __('Lihat kehadiran hari ini') }}
                </x-ui.button>
            </x-ui.page-header>

            <div class="grid min-w-0 grid-cols-1 gap-4 xl:items-stretch xl:grid-cols-[minmax(0,1.45fr)_minmax(20rem,0.9fr)]">
                <x-admin.operational-hero
                    :today-date="$todayDate"
                    :active-employees="$activeEmployees"
                    :present-today="$presentToday"
                    :incomplete-today="$incompleteToday"
                    :needs-review-today="$needsReviewToday"
                    :no-record-today="$noRecordToday"
                    :on-leave-today="$onLeaveToday ?? 0"
                    :reporting-timezone="$reportingTimezone ?? config('sanmal.reporting_timezone', 'Asia/Makassar')"
                    :timezone-label="$timezoneLabel ?? 'WITA'"
                />

                <x-admin.action-queue
                    :pending-leave="$pendingLeave"
                    :pending-overtime="$pendingOvertime"
                    :pending-corrections="$pendingCorrections ?? 0"
                    :pending-password-resets="$pendingPasswordResets ?? 0"
                />
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.15fr)_minmax(19rem,0.85fr)]">
                <section aria-labelledby="recent-attendance-heading" class="min-w-0">
                    <x-ui.card padding="p-0" class="overflow-hidden rounded-xl border border-sanmal-border dark:border-sanmal-border-dark">
                        <div class="flex flex-col gap-2 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 id="recent-attendance-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Aktivitas absensi terbaru') }}</h2>
                                <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Catatan masuk, lembur, dan pulang yang tercatat hari ini') }}</p>
                            </div>
                            <a href="{{ route('admin.kehadiran', ['dateFrom' => $todayDate, 'dateTo' => $todayDate]) }}" wire:navigate class="sanmal-link shrink-0 text-sm font-semibold">
                                {{ __('Buka daftar') }}
                            </a>
                        </div>

                        <div class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                            @forelse ($recentAttendance as $record)
                                @php
                                    $recordPlace = $record->project?->name ?? $record->location?->name;
                                    $recordIcon = match ($record->type->value) {
                                        'clock_in' => 'arrow-right-start-on-rectangle',
                                        'clock_out' => 'arrow-left-start-on-rectangle',
                                        'overtime_start' => 'bolt',
                                        default => 'clock',
                                    };
                                    $recordIconStyle = match ($record->type->value) {
                                        'clock_in' => 'bg-sanmal-success-surface text-sanmal-success-text',
                                        'overtime_start' => 'bg-sanmal-warning-surface text-sanmal-warning-text',
                                        default => 'bg-sanmal-icon-surface text-sanmal-icon-neutral',
                                    };
                                @endphp
                                <div class="flex min-w-0 items-center justify-between gap-3 px-5 py-3.5">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $recordIconStyle }}">
                                            <flux:icon :name="$recordIcon" class="size-4" aria-hidden="true" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="truncate font-semibold text-[var(--sanmal-text-primary)]">{{ $record->employee?->user?->name ?? __('Pegawai tidak ditemukan') }}</p>
                                                <x-ui.badge size="sm" class="shrink-0">{{ $record->work_type->label() }}</x-ui.badge>
                                            </div>
                                            <p class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]">
                                                {{ $record->type->label() }}{{ $recordPlace ? ' · '.$recordPlace : '' }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="sanmal-numeric text-base font-semibold leading-tight text-[var(--sanmal-text-primary)]">
                                            <time datetime="{{ $record->effectiveRecordedAtLocal()->toIso8601String() }}" aria-label="{{ $record->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}">
                                                {{ $record->effectiveRecordedAtLocal()->format('H:i') }}
                                            </time>
                                        </p>
                                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ $timezoneLabel ?? 'WITA' }}</p>
                                    </div>
                                </div>
                            @empty
                                <x-ui.empty-state flat icon="clock" :title="__('Belum ada catatan absensi hari ini.')" class="py-10">
                                    {{ __('Catatan masuk dan pulang akan muncul di sini setelah pegawai melakukan absensi.') }}
                                </x-ui.empty-state>
                            @endforelse
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="attention-employees-heading" class="min-w-0">
                    <x-ui.card padding="p-0" class="overflow-hidden rounded-xl border border-sanmal-border dark:border-sanmal-border-dark">
                        <div class="flex items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark">
                            <div class="min-w-0">
                                <h2 id="attention-employees-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Perlu perhatian hari ini') }}</h2>
                                <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Belum lengkap, perlu tinjau, atau belum absen') }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-sanmal-neutral-surface px-2.5 py-0.5 text-xs font-medium sanmal-numeric text-[var(--sanmal-text-secondary)]">
                                {{ $attentionTotal ?? 0 }}
                            </span>
                        </div>

                        <div class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                            @forelse (($attentionEmployees ?? collect()) as $item)
                                <a
                                    href="{{ route('admin.pegawai.show', $item['employee']) }}"
                                    wire:navigate
                                    class="group flex min-w-0 items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $item['name'] }}</p>
                                        <p class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]">
                                            {{ implode(' · ', array_filter([$item['employeeNumber'], $item['position']])) ?: __('Pegawai aktif') }}
                                        </p>
                                    </div>
                                    <x-ui.status-badge :status="$item['status']" size="sm" class="shrink-0" />
                                </a>
                            @empty
                                <x-ui.empty-state flat icon="check-circle" :title="__('Semua pegawai terpantau.')" class="py-10">
                                    {{ __('Tidak ada pegawai dengan status belum lengkap atau perlu ditinjau hari ini.') }}
                                </x-ui.empty-state>
                            @endforelse
                        </div>

                        @if (($attentionTotal ?? 0) > 0)
                            <div class="flex items-center justify-between gap-2 border-t border-sanmal-border bg-sanmal-surface-primary px-5 py-3 text-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="sanmal-numeric text-[var(--sanmal-text-muted)]">
                                    {{ __('Menampilkan :shown dari :total pegawai', ['shown' => ($attentionEmployees ?? collect())->count(), 'total' => $attentionTotal ?? 0]) }}
                                </span>
                                <a href="{{ route('admin.rekap-harian', ['date' => $todayDate, 'activity' => 'needs_attention']) }}" wire:navigate class="sanmal-link font-semibold">
                                    {{ __('Lihat rekap') }}
                                </a>
                            </div>
                        @endif
                    </x-ui.card>
                </section>
            </div>
        @else
            @if (! $employeeDashboard)
                <x-ui.page-header
                    :title="__('Selamat datang, :name', ['name' => auth()->user()->name])"
                    :description="$today"
                />

                <x-ui.empty-state icon="user-circle" :title="__('Profil pegawai belum tersedia')">
                    {{ __('Akun ini belum terhubung dengan profil pegawai. Hubungi administrator untuk melanjutkan.') }}
                </x-ui.empty-state>
            @else
                @php
                    $dashboardUser = auth()->user();
                    $todayStatus = $employeeDashboard['todayStatus'];
                    $monthly = $employeeDashboard['monthly'];
                    $pending = $employeeDashboard['pending'];
                    $todayStatusEnum = \App\Enums\DailyAttendanceStatus::tryFrom($todayStatus['status']);
                    $statusPresentation = match ($todayStatus['status']) {
                        'present' => [
                            'headline' => __('Absensi selesai'),
                            'message' => __('Jam masuk dan pulang Anda sudah tercatat. Terima kasih!'),
                        ],
                        'incomplete' => [
                            'headline' => $employeeDashboard['todayIsRunning'] ? __('Anda masih bekerja') : __('Absensi belum lengkap'),
                            'message' => $employeeDashboard['todayIsRunning']
                                ? __('Jangan lupa absen pulang setelah selesai bekerja.')
                                : __('Periksa kembali catatan absensi hari ini.'),
                        ],
                        'needs_review' => [
                            'headline' => __('Absensi perlu ditinjau'),
                            'message' => $todayStatus['reason'] ?: __('Ada catatan yang perlu diperiksa.'),
                        ],
                        'permission' => [
                            'headline' => __('Izin hari ini'),
                            'message' => __('Izin Anda sudah tercatat.'),
                        ],
                        'sick' => [
                            'headline' => __('Sakit hari ini'),
                            'message' => __('Semoga lekas pulih.'),
                        ],
                        'leave' => [
                            'headline' => __('Anda sedang cuti'),
                            'message' => __('Cuti Anda sudah tercatat.'),
                        ],
                        'absent' => [
                            'headline' => __('Tidak hadir hari ini'),
                            'message' => __('Periksa detail kehadiran jika ada yang tidak sesuai.'),
                        ],
                        default => [
                            'headline' => __('Belum ada absensi hari ini'),
                            'message' => __('Mulai catat kehadiran saat Anda siap.'),
                        ],
                    };
                    $showTimeDetails = in_array($todayStatus['status'], ['present', 'incomplete', 'needs_review'], true)
                        || $employeeDashboard['todayClockIn']
                        || $employeeDashboard['todayClockOut'];
                    $formatDuration = fn (int $minutes) => intdiv($minutes, 60).'j '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
                    $identityMeta = array_filter([
                        $employeeDashboard['today'],
                        $employeeDashboard['employeeCode'] ?? null,
                        $employeeDashboard['employeePosition'] ?? null,
                    ]);
                @endphp

                <x-employee.identity-header
                    :name="$dashboardUser->name"
                    :initials="$dashboardUser->initials()"
                    :src="$dashboardUser->profilePhotoUrl()"
                    :greeting="__('Selamat datang,')"
                    :description="implode(' · ', $identityMeta)"
                    avatar-size="lg"
                />

                <x-employee.attendance-hero
                    :today-status="$todayStatus"
                    :today-status-enum="$todayStatusEnum"
                    :status-presentation="$statusPresentation"
                    :today-clock-in="$employeeDashboard['todayClockIn']"
                    :today-clock-out="$employeeDashboard['todayClockOut']"
                    :today-duration-minutes="$employeeDashboard['todayDurationMinutes']"
                    :today-is-running="$employeeDashboard['todayIsRunning']"
                    :today-place="$employeeDashboard['todayPlace'] ?? null"
                    :today-work-type="$employeeDashboard['todayWorkType'] ?? null"
                    :timezone="$employeeDashboard['timezone']"
                    :timezone-label="$employeeDashboard['timezoneLabel'] ?? 'WITA'"
                    :show-time-details="$showTimeDetails"
                />

                <section aria-labelledby="monthly-summary-heading">
                    <x-ui.card padding="p-4 sm:p-6" class="rounded-2xl border border-sanmal-border dark:border-sanmal-border-dark">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                    <flux:icon.chart-no-axes-column-increasing class="size-5" aria-hidden="true" />
                                </span>
                                <div class="min-w-0">
                                    <h2 id="monthly-summary-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Ringkasan bulan ini') }}</h2>
                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ $employeeDashboard['monthLabel'] ?? '' }}</p>
                                </div>
                            </div>

                            <a href="{{ route('riwayat-absensi.index') }}" wire:navigate class="sanmal-link text-sm font-semibold">
                                {{ __('Lihat rekap') }}
                            </a>
                        </div>

                        @if (! empty($employeeDashboard['weekRhythm']))
                            <div class="mt-4">
                                <x-employee.week-rhythm :days="$employeeDashboard['weekRhythm']" />
                            </div>
                        @endif

                        <div class="mt-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-4 text-center dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)]">
                                    <flux:icon name="calendar-days" class="size-3.5 text-[var(--sanmal-link)]" aria-hidden="true" />
                                    <span>{{ __('Hari hadir') }}</span>
                                </span>
                                <p class="mt-1.5 text-2xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['presentDays'] }}</p>
                                <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('hari tercatat') }}</p>
                            </div>

                            <div class="flex min-w-0 flex-col items-center justify-center rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-4 text-center dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)]">
                                    <flux:icon name="clock" class="size-3.5 text-sanmal-info-text" aria-hidden="true" />
                                    <span>{{ __('Jam kerja') }}</span>
                                </span>
                                <p class="mt-1.5 text-2xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['workMinutes']) }}</p>
                                @if ($monthly['workIsProvisional'])
                                    <x-ui.badge color="warning" size="sm" icon="clock" class="mt-1.5 max-w-full !whitespace-normal text-center leading-snug">{{ __('Perkiraan sementara') }}</x-ui.badge>
                                @else
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('total jam bersih') }}</p>
                                @endif
                            </div>

                            @if ($monthly['incompleteDays'] > 0)
                                <a
                                    href="{{ route('riwayat-absensi.index') }}"
                                    wire:navigate
                                    class="group flex min-w-0 flex-col items-center justify-center rounded-xl border border-sanmal-warning/35 bg-sanmal-warning-surface/65 p-4 text-center transition-colors hover:bg-sanmal-warning-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2 motion-reduce:transition-none"
                                >
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-sanmal-warning-text">
                                        <flux:icon name="exclamation-triangle" class="size-3.5 shrink-0" aria-hidden="true" />
                                        <span>{{ __('Belum lengkap') }}</span>
                                    </span>
                                    <p class="mt-1.5 text-2xl font-semibold tracking-tight sanmal-numeric text-sanmal-warning-text sm:text-3xl">{{ $monthly['incompleteDays'] }}</p>
                                    <span class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-sanmal-warning-text underline decoration-sanmal-warning-text/40 underline-offset-2">
                                        {{ __('Perlu ditindaklanjuti') }}
                                        <flux:icon name="arrow-right" class="size-3 transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
                                    </span>
                                </a>
                            @else
                                <div class="flex min-w-0 flex-col items-center justify-center rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-4 text-center dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)]">
                                        <flux:icon name="check-circle" class="size-3.5 text-sanmal-success-text" aria-hidden="true" />
                                        <span>{{ __('Belum lengkap') }}</span>
                                    </span>
                                    <p class="mt-1.5 text-2xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['incompleteDays'] }}</p>
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Semua lengkap') }}</p>
                                </div>
                            @endif

                            <div class="flex min-w-0 flex-col items-center justify-center rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-4 text-center dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)]">
                                    <flux:icon name="bolt" class="size-3.5 text-sanmal-warning-text" aria-hidden="true" />
                                    <span>{{ __('Lembur') }}</span>
                                </span>
                                <p class="mt-1.5 text-2xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['overtimeMinutes']) }}</p>
                                @if ($monthly['overtimeNeedsReview'])
                                    <x-ui.badge color="danger" size="sm" icon="exclamation-triangle" class="mt-1.5 max-w-full !whitespace-normal text-center leading-snug">{{ __('Lembur perlu ditinjau') }}</x-ui.badge>
                                @elseif ($monthly['overtimeIsProvisional'])
                                    <x-ui.badge color="warning" size="sm" icon="clock" class="mt-1.5 max-w-full !whitespace-normal text-center leading-snug">{{ __('Perkiraan sementara') }}</x-ui.badge>
                                @else
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('disetujui bulan ini') }}</p>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <div class="grid gap-4 lg:grid-cols-[minmax(19rem,0.9fr)_minmax(0,1.1fr)]">
                    <div class="space-y-4">
                        <x-ui.card padding="p-4 sm:p-5" class="rounded-2xl border border-sanmal-border dark:border-sanmal-border-dark">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clipboard-check class="size-5" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Pengajuan Saya') }}</h2>
                                        <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Status menunggu keputusan') }}</p>
                                    </div>
                                </div>
                                <x-ui.badge
                                    :color="$pending['total'] > 0 ? 'warning' : 'neutral'"
                                    :icon="$pending['total'] > 0 ? 'clock' : 'check-circle'"
                                    class="shrink-0 sanmal-numeric"
                                >
                                    {{ $pending['total'] > 0 ? $pending['total'].' '.__('menunggu') : __('0 menunggu') }}
                                </x-ui.badge>
                            </div>

                            <div class="mt-4 grid grid-cols-3 gap-2.5">
                                <a
                                    href="{{ route('riwayat-absensi.index') }}"
                                    wire:navigate
                                    @class([
                                        'sanmal-employee-interactive-tile flex min-w-0 flex-col items-center justify-center rounded-xl px-2.5 py-3 text-center',
                                        'border-sanmal-warning/35 bg-sanmal-warning-surface/55' => $pending['corrections'] > 0,
                                    ])
                                >
                                    <span class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Koreksi') }}</span>
                                    <span class="mt-1 text-xl font-semibold sanmal-numeric {{ $pending['corrections'] > 0 ? 'text-sanmal-warning-text' : 'text-[var(--sanmal-text-primary)]' }}">
                                        {{ $pending['corrections'] }}
                                    </span>
                                </a>

                                <a
                                    href="{{ route('lembur.index') }}"
                                    wire:navigate
                                    @class([
                                        'sanmal-employee-interactive-tile flex min-w-0 flex-col items-center justify-center rounded-xl px-2.5 py-3 text-center',
                                        'border-sanmal-warning/35 bg-sanmal-warning-surface/55' => $pending['overtime'] > 0,
                                    ])
                                >
                                    <span class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Lembur') }}</span>
                                    <span class="mt-1 text-xl font-semibold sanmal-numeric {{ $pending['overtime'] > 0 ? 'text-sanmal-warning-text' : 'text-[var(--sanmal-text-primary)]' }}">
                                        {{ $pending['overtime'] }}
                                    </span>
                                </a>

                                <a
                                    href="{{ $pending['leave'] > 0 ? route('permohonan.index', ['status' => 'pending']) : route('permohonan.index') }}"
                                    wire:navigate
                                    @class([
                                        'sanmal-employee-interactive-tile flex min-w-0 flex-col items-center justify-center rounded-xl px-2.5 py-3 text-center',
                                        'border-sanmal-warning/35 bg-sanmal-warning-surface/55' => $pending['leave'] > 0,
                                    ])
                                >
                                    <span class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Izin/cuti') }}</span>
                                    <span class="mt-1 text-xl font-semibold sanmal-numeric {{ $pending['leave'] > 0 ? 'text-sanmal-warning-text' : 'text-[var(--sanmal-text-primary)]' }}">
                                        {{ $pending['leave'] }}
                                    </span>
                                </a>
                            </div>

                            @if ($pending['leaveBreakdown']->isNotEmpty())
                                <div class="mt-4 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                                    <p class="mb-2 text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Rincian izin/cuti') }}</p>
                                    <ul class="flex flex-wrap gap-2 text-xs">
                                        @foreach ($pending['leaveBreakdown'] as $type => $count)
                                            <li class="rounded-full bg-sanmal-surface-inset px-2.5 py-1 text-xs text-[var(--sanmal-text-secondary)]">
                                                {{ $type }}: <span class="font-semibold sanmal-numeric">{{ $count }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <x-ui.button :href="route('permohonan.index')" variant="outline" icon-trailing="arrow-right" aria-label="{{ __('Lihat semua pengajuan') }}" wire:navigate class="min-h-11 flex-1 justify-center">
                                    {{ __('Lihat semua') }}
                                </x-ui.button>
                                <x-ui.button :href="route('permohonan.create')" variant="ghost" icon="plus" wire:navigate class="min-h-11 justify-center">
                                    {{ __('Ajukan') }}
                                </x-ui.button>
                            </div>
                        </x-ui.card>

                        <x-ui.card padding="p-4 sm:p-5" class="rounded-2xl border border-sanmal-border dark:border-sanmal-border-dark">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                    <flux:icon.layout-grid class="size-5" aria-hidden="true" />
                                </span>
                                <div class="min-w-0">
                                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Akses cepat') }}</h2>
                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Navigasi tugas harian') }}</p>
                                </div>
                            </div>
                            <nav aria-label="{{ __('Akses cepat') }}" class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <x-employee.quick-action-tile
                                    :href="route('riwayat-absensi.index')"
                                    :title="__('Riwayat')"
                                    :subtitle="__('Log & export')"
                                    icon="calendar-days"
                                    aria-label="{{ __('Buka riwayat absensi') }}"
                                />
                                <x-employee.quick-action-tile
                                    :href="route('permohonan.index')"
                                    :title="__('Pengajuan')"
                                    :subtitle="__('Izin & cuti')"
                                    icon="document-text"
                                />
                                <x-employee.quick-action-tile
                                    :href="route('lembur.index')"
                                    :title="__('Lembur')"
                                    :subtitle="__('Jadwal & klaim')"
                                    icon="bolt"
                                />
                                <x-employee.quick-action-tile
                                    :href="route('profile.edit')"
                                    :title="__('Profil')"
                                    :subtitle="__('Akun & foto')"
                                    icon="user"
                                    aria-label="{{ __('Buka profil pegawai') }}"
                                />
                            </nav>
                        </x-ui.card>
                    </div>

                    <div class="min-w-0">
                        <x-ui.card padding="p-4 sm:p-5" class="flex flex-col rounded-2xl border border-sanmal-border dark:border-sanmal-border-dark">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clock class="size-5" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aktivitas terbaru') }}</h2>
                                        <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('5 catatan absensi terakhir') }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('riwayat-absensi.index') }}" wire:navigate aria-label="{{ __('Buka riwayat absensi') }}" class="sanmal-link shrink-0 text-sm font-semibold">
                                    {{ __('Riwayat') }}
                                </a>
                            </div>

                            <div class="mt-4 flex-1 divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                                @forelse ($employeeDashboard['recentAttendance'] as $record)
                                    @php
                                        $recordPlace = $record->project?->name ?? $record->location?->name;
                                        $recordIcon = match ($record->type->value) {
                                            'clock_in' => 'arrow-right-start-on-rectangle',
                                            'clock_out' => 'arrow-left-start-on-rectangle',
                                            'overtime_start' => 'bolt',
                                            default => 'clock',
                                        };
                                        $recordIconStyle = match ($record->type->value) {
                                            'clock_in' => 'bg-sanmal-success-surface text-sanmal-success-text',
                                            'overtime_start' => 'bg-sanmal-warning-surface text-sanmal-warning-text',
                                            default => 'bg-sanmal-icon-surface text-sanmal-icon-neutral',
                                        };
                                    @endphp
                                    <div class="flex min-w-0 items-center justify-between gap-3 py-3.5 first:pt-1 last:pb-1">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $recordIconStyle }}">
                                                <flux:icon :name="$recordIcon" class="size-4.5" aria-hidden="true" />
                                            </span>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="font-semibold text-[var(--sanmal-text-primary)]">{{ $record->type->label() }}</p>
                                                    <x-ui.badge size="sm" class="shrink-0">{{ $record->work_type->label() }}</x-ui.badge>
                                                </div>
                                                <p class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]">
                                                    {{ $recordPlace ?: __('Lokasi tercatat pada sistem') }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="shrink-0 text-right">
                                            <p class="sanmal-numeric text-base font-semibold leading-tight text-[var(--sanmal-text-primary)]">
                                                <time datetime="{{ $record->effectiveRecordedAtLocal()->toIso8601String() }}">
                                                    {{ $record->effectiveRecordedAtLocal()->format('H:i') }}
                                                </time>
                                            </p>
                                            <p class="mt-0.5 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                                {{ $record->effectiveRecordedAtLocal()->locale('id')->translatedFormat('d M Y') }}
                                            </p>
                                        </div>
                                    </div>
                                @empty
                                    <x-ui.empty-state flat icon="calendar" :title="__('Belum ada aktivitas.')" class="py-10">
                                        {{ __('Catatan masuk, mulai lembur, dan pulang Anda akan tampil di sini.') }}
                                        <x-slot:action>
                                            <x-ui.button :href="route('absensi')" variant="outline" icon="clock" wire:navigate>
                                                {{ __('Catat absensi') }}
                                            </x-ui.button>
                                        </x-slot:action>
                                    </x-ui.empty-state>
                                @endforelse
                            </div>

                            @if ($employeeDashboard['recentAttendance']->isNotEmpty())
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border pt-3 text-xs text-[var(--sanmal-text-muted)] dark:border-sanmal-border-dark">
                                    <span>{{ __('Menampilkan :count catatan terbaru', ['count' => $employeeDashboard['recentAttendance']->count()]) }}</span>
                                    <a href="{{ route('riwayat-absensi.index') }}" wire:navigate class="sanmal-link font-semibold">
                                        {{ __('Lihat semua & export') }}
                                    </a>
                                </div>
                            @endif
                        </x-ui.card>
                    </div>
                </div>
            @endif
        @endif
    </x-ui.page>
</x-layouts::app>
