<x-layouts::app :title="__('Dashboard')">
    <x-ui.page
        :gap="$isManager ? '4' : '4'"
        x-data="{ 
            presentToday: {{ $presentToday ?? 0 }},
            activeEmployees: {{ $activeEmployees ?? 0 }},
            incompleteToday: {{ $incompleteToday ?? 0 }},
            needsReviewToday: {{ $needsReviewToday ?? 0 }},
            noRecordToday: {{ $noRecordToday ?? 0 }},
            pendingLeave: {{ $pendingLeave ?? 0 }},
            pendingOvertime: {{ $pendingOvertime ?? 0 }},
        }"
        x-init="
            const userId = {{ auth()->id() ?? 0 }};
            const role = '{{ auth()->user()->role }}';
            const isManager = {{ $isManager ? 'true' : 'false' }};

            if (! window.Echo) {
                return;
            }

            // Manager: dengar event kehadiran dari semua pegawai via wildcard channel.
            if (isManager) {
                window.Echo.private('attendance.*')
                    .listen('.AttendanceRecorded', (e) => {
                        this.presentToday = this.presentToday + 1;
                        this.incompleteToday = Math.max(0, this.incompleteToday - 1);
                    })
                    .listen('.AttendanceCorrected', (e) => {
                        if (e.status === 'approved') {
                            this.needsReviewToday = Math.max(0, this.needsReviewToday - 1);
                        }
                    });

                window.Echo.private('overtime.*')
                    .listen('.OvertimeApproved', (e) => {
                        if (e.state === 'completed' || e.state === 'cancelled') {
                            this.pendingOvertime = Math.max(0, this.pendingOvertime - 1);
                            this.pendingLeave = Math.max(0, this.pendingLeave - 1);
                        }
                    });
            }

            // Karyawan: dengar event atas pengajuan milik sendiri.
            if (userId && ! isManager) {
                window.Echo.private(`attendance.${userId}`)
                    .listen('.AttendanceRecorded', (e) => {
                        // Status diupdate oleh halaman sendiri, tidak perlu ubah counter dashboard.
                    });

                window.Echo.private(`overtime.${userId}`)
                    .listen('.OvertimeApproved', (e) => {
                        // Status diupdate oleh halaman sendiri, tidak perlu ubah counter dashboard.
                    });
            }
        "
    >
        @if ($isManager)
            <x-ui.page-header :title="__('Dashboard Administrasi')" :description="$today">
                <x-ui.button
                    :href="route('admin.rekap-harian', ['date' => $todayDate])"
                    variant="outline"
                    icon="calendar"
                >
                    {{ __('Lihat kehadiran hari ini') }}
                </x-ui.button>
            </x-ui.page-header>

            <div class="grid gap-4 xl:items-stretch xl:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.85fr)]">
                <section aria-labelledby="attendance-overview-heading" data-test="admin-operational-hero" class="xl:h-full">
                    <x-ui.card padding="p-0" class="flex h-full flex-col overflow-hidden rounded-lg border border-sanmal-border dark:border-sanmal-border-dark shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                        <div class="bg-sanmal-surface-sidebar px-5 py-5 text-[var(--sanmal-text-primary)] dark:bg-sanmal-surface-sidebar-dark sm:px-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Kehadiran hari ini') }}</p>
                                    <h2 id="attendance-overview-heading" class="mt-1 text-3xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                                        <span x-text="presentToday"></span> <span class="text-lg font-medium text-[var(--sanmal-text-secondary)]">/ <span x-text="activeEmployees"></span></span>
                                    </h2>
                                    <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('pegawai aktif telah hadir') }}</p>
                                    <div
                                        class="mt-3 h-2 w-full overflow-hidden rounded-full bg-white/70 dark:bg-sanmal-surface-elevated-dark"
                                        role="progressbar"
                                        aria-label="{{ __('Persentase kehadiran hari ini') }}"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                        aria-valuenow="{{ $activeEmployees > 0 ? (int) round(($presentToday / $activeEmployees) * 100) : 0 }}"
                                    >
                                        <div
                                            class="h-full rounded-full bg-sanmal-brand-blue transition-[width] motion-reduce:transition-none"
                                            style="width: {{ $activeEmployees > 0 ? min(100, ($presentToday / $activeEmployees) * 100) : 0 }}%"
                                        ></div>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2 text-sm text-[var(--sanmal-text-secondary)]">
                                    <flux:icon name="users" class="size-4" />
                                    <span>{{ __('Pegawai aktif') }}: <span x-text="activeEmployees"></span></span>
                                </div>
                            </div>
                        </div>

                        <dl class="grid grid-cols-1 divide-y divide-sanmal-border/50 px-5 py-2 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:px-4">
                            <div class="flex items-center justify-between gap-4 py-3 first:pt-2 sm:flex-col sm:items-start sm:px-4 sm:py-2 sm:first:pl-0">
                                <dt class="text-sm font-medium text-sanmal-warning-text">{{ __('Belum lengkap') }}</dt>
                                <dd class="text-2xl font-semibold sanmal-numeric text-sanmal-warning" x-text="incompleteToday"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-3 sm:flex-col sm:items-start sm:px-4 sm:py-2">
                                <dt class="text-sm font-medium text-sanmal-danger-text">{{ __('Perlu ditinjau') }}</dt>
                                <dd class="text-2xl font-semibold sanmal-numeric text-sanmal-danger" x-text="needsReviewToday"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 py-3 last:pb-2 sm:flex-col sm:items-start sm:px-4 sm:py-2 sm:last:pr-0">
                                <dt class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Belum ada catatan') }}</dt>
                                <dd class="text-2xl font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]" x-text="noRecordToday"></dd>
                            </div>
                        </dl>
                    </x-ui.card>
                </section>

                <section aria-labelledby="admin-queue-heading" class="space-y-3 xl:flex xl:h-full xl:flex-col">
                    <div class="flex items-baseline justify-between gap-3 px-1">
                        <h2 id="admin-queue-heading" class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
                    </div>

                    <x-ui.card padding="p-0" class="xl:flex-1 rounded-lg border border-sanmal-border dark:border-sanmal-border-dark shadow-[var(--shadow-sanmal-card)] dark:shadow-none overflow-hidden">
                        <nav aria-label="{{ __('Antrean tindakan') }}" class="divide-y divide-sanmal-border/40">
                            <a href="{{ route('admin.permohonan.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue shadow-sm">
                                    <flux:icon name="document-text" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Permohonan menunggu') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $pendingLeave > 0 ? 'text-sanmal-warning' : '' }}" x-text="pendingLeave"></span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                            <a href="{{ route('admin.lembur.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue shadow-sm">
                                    <flux:icon name="clock" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Persetujuan lembur menunggu') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $pendingOvertime > 0 ? 'text-sanmal-warning' : '' }}" x-text="pendingOvertime"></span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                            <a href="{{ route('admin.rekap-harian', ['date' => $todayDate]) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-warning-surface text-sanmal-warning-text shadow-sm">
                                    <flux:icon name="exclamation-triangle" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Catatan perlu ditinjau') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $needsReviewToday > 0 ? 'text-sanmal-danger' : '' }}" x-text="needsReviewToday"></span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                        </nav>
                    </x-ui.card>
                </section>
            </div>

            <section aria-labelledby="recent-attendance-heading">
                <x-ui.card padding="p-0" class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none overflow-hidden">
                    <div class="flex flex-col gap-2 border-b border-sanmal-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="recent-attendance-heading" class="text-lg font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aktivitas absensi terbaru') }}</h2>
                            <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('Catatan masuk dan pulang yang tercatat hari ini') }}</p>
                        </div>
                        <x-ui.button :href="route('admin.rekap-harian', ['date' => $todayDate])" variant="ghost" icon-trailing="chevron-right">
                            {{ __('Buka daftar') }}
                        </x-ui.button>
                    </div>

                    <div class="divide-y divide-sanmal-border">
                        @forelse ($recentAttendance as $record)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon :name="$record->type->value === 'clock_in' ? 'arrow-right' : 'arrow-left'" class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-[var(--sanmal-text-primary)]">{{ $record->employee?->user?->name ?? __('Pegawai tidak ditemukan') }}</p>
                                        <p class="mt-0.5 text-sm text-[var(--sanmal-text-secondary)]">
                                            {{ $record->type->label() }} · <time datetime="{{ $record->recordedAtLocal()->toIso8601String() }}" aria-label="{{ $record->recordedAtLocal()->translatedFormat('d M Y, H:i') }}">{{ $record->recordedAtLocal()->format('H:i') }}</time>
                                        </p>
                                    </div>
                                </div>

                                <x-ui.badge>{{ $record->work_type->label() }}</x-ui.badge>
                            </div>
                        @empty
                            <x-ui.empty-state flat icon="clock" :title="__('Belum ada catatan absensi hari ini.')">
                                {{ __('Catatan masuk dan pulang akan muncul di sini setelah pegawai melakukan absensi.') }}
                            </x-ui.empty-state>
                        @endforelse
                    </div>
                </x-ui.card>
            </section>
        @else
            @if (! $employeeDashboard)
                <x-ui.page-header
                    :title="__('Selamat datang, :name', ['name' => auth()->user()->name])"
                    :description="$today"
                />

                <x-ui.empty-state>
                    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Profil pegawai belum tersedia') }}</h2>
                    <p class="mt-1">{{ __('Akun ini belum terhubung dengan profil pegawai. Hubungi administrator untuk melanjutkan.') }}</p>
                </x-ui.empty-state>
            @else
                @php
                    $dashboardUser = auth()->user();
                    $todayStatus = $employeeDashboard['todayStatus'];
                    $monthly = $employeeDashboard['monthly'];
                    $pending = $employeeDashboard['pending'];
                    $todayStatusEnum = \App\Enums\DailyAttendanceStatus::tryFrom($todayStatus['status']);
                    $statusColor = $todayStatusEnum?->badgeColor() ?? 'neutral';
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
                @endphp

                <x-employee.identity-header
                    :name="$dashboardUser->name"
                    :initials="$dashboardUser->initials()"
                    :src="$dashboardUser->profilePhotoUrl()"
                    :greeting="__('Selamat datang,')"
                    :description="$employeeDashboard['today']"
                    avatar-size="lg"
                >
                </x-employee.identity-header>

                <section aria-labelledby="today-attendance-heading" data-test="employee-attendance-hero">
                    <x-ui.card padding="p-0" class="overflow-hidden rounded-lg border border-sanmal-border dark:border-sanmal-border-dark shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6 border-b border-sanmal-border/40 dark:border-sanmal-border-dark/60 bg-sanmal-surface-card/60">
                            <div class="flex items-center gap-2.5">
                                @if ($employeeDashboard['todayIsRunning'])
                                    <span class="relative flex size-3">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex size-3 rounded-full bg-emerald-500"></span>
                                    </span>
                                @endif
                                <h2 id="today-attendance-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">
                                    {{ __('Absensi hari ini') }}
                                </h2>
                            </div>
                            <x-ui.badge :color="$statusColor" :data-status-token="$todayStatusEnum?->presentationToken()" class="shrink-0 px-3.5 py-1 text-xs font-semibold rounded-full">{{ $todayStatus['label'] }}</x-ui.badge>
                        </div>

                        <div class="space-y-4 px-4 py-4 sm:px-6 sm:py-5">
                            <div class="rounded-lg bg-sanmal-surface-secondary/70 p-4 sm:p-5">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-lg font-semibold leading-snug tracking-tight text-[var(--sanmal-text-primary)] sm:text-xl">
                                            {{ $statusPresentation['headline'] }}
                                        </h3>
                                        <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                                            {{ $statusPresentation['message'] }}
                                        </p>
                                    </div>
                                    <a
                                        href="{{ route('absensi') }}"
                                        class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-sanmal-brand-blue px-6 text-sm font-semibold text-white shadow-md transition-all sanmal-press hover:bg-sanmal-brand-blue-dark hover:shadow-lg active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue focus-visible:ring-offset-2 motion-reduce:transition-none"
                                    >
                                        <flux:icon name="clock" class="size-5" />
                                        <span>{{ __('Buka Absensi') }}</span>
                                    </a>
                                </div>
                            </div>

                            @if ($showTimeDetails)
                                <x-attendance.time-summary
                                    :clock-in-time="$employeeDashboard['todayClockIn']?->effectiveRecordedAtLocal()->format('H:i') ?? '—:—'"
                                    :clock-out-time="$employeeDashboard['todayClockOut']?->effectiveRecordedAtLocal()->format('H:i') ?? '—:—'"
                                    :worked-minutes="$employeeDashboard['todayDurationMinutes']"
                                    :clock-in-datetime="$employeeDashboard['todayClockIn']?->effectiveRecordedAtLocal()->toIso8601String()"
                                    :clock-out-datetime="$employeeDashboard['todayClockOut']?->effectiveRecordedAtLocal()->toIso8601String()"
                                    :clock-in-label="__('Jam masuk')"
                                    :clock-out-label="__('Jam pulang')"
                                    :worked-label="__('Durasi')"
                                    :clock-in-caption="$employeeDashboard['todayClockIn'] ? __('Tercatat') : __('Belum tercatat')"
                                    :clock-out-caption="$employeeDashboard['todayClockOut'] ? __('Tercatat') : __('Belum tercatat')"
                                    :worked-caption="$employeeDashboard['todayIsRunning'] ? __('Berjalan') : __('Selesai')"
                                    :show-duration="$employeeDashboard['todayDurationMinutes'] !== null && $todayStatus['status'] !== 'needs_review'"
                                />
                            @endif
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="monthly-summary-heading">
                    <x-ui.card class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                <flux:icon.chart-no-axes-column-increasing class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <h2 id="monthly-summary-heading" class="text-base font-semibold tracking-tight">{{ __('Ringkasan bulan ini') }}</h2>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-lg bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Hari hadir') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['presentDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-lg bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Jam kerja') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['workMinutes']) }}</p>
                                @if ($monthly['workIsProvisional'])
                                    <p class="mt-1 text-xs font-medium text-sanmal-warning-text">{{ __('Perkiraan sementara') }}</p>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-lg bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Belum lengkap') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['incompleteDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-lg bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Lembur') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['overtimeMinutes']) }}</p>
                                @if ($monthly['overtimeIsProvisional'])
                                    <p class="mt-1 text-xs font-medium text-sanmal-warning-text">{{ __('Perkiraan sementara') }}</p>
                                @endif
                                @if ($monthly['overtimeNeedsReview'])
                                    <p class="mt-1 text-xs font-medium text-sanmal-danger-text">{{ __('Lembur perlu ditinjau') }}</p>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <div class="grid gap-4 lg:grid-cols-[minmax(18rem,0.85fr)_minmax(0,1.15fr)]">
                    <div class="space-y-4">
                        <x-ui.card class="border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clipboard-check class="size-5" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold">{{ __('Pengajuan Saya') }}</h2>
                                    </div>
                                </div>
                                <x-ui.badge :color="$pending['total'] > 0 ? 'amber' : 'zinc'" class="shrink-0 px-3 py-1 text-xs font-semibold">{{ $pending['total'] }}</x-ui.badge>
                            </div>

                            <div class="mt-5 grid grid-cols-3 gap-2">
                                <div class="min-w-0 rounded-xl bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/30 p-3 text-center border border-sanmal-border/20 dark:border-white/[0.04]">
                                    <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Koreksi') }}</p>
                                    <p class="mt-1 text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $pending['corrections'] }}</p>
                                </div>
                                <div class="min-w-0 rounded-xl bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/30 p-3 text-center border border-sanmal-border/20 dark:border-white/[0.04]">
                                    <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Lembur') }}</p>
                                    <p class="mt-1 text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $pending['overtime'] }}</p>
                                </div>
                                <div class="min-w-0 rounded-xl bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/30 p-3 text-center border border-sanmal-border/20 dark:border-white/[0.04]">
                                    <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Izin/cuti') }}</p>
                                    <p class="mt-1 text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $pending['leave'] }}</p>
                                </div>
                            </div>

                            @if ($pending['leaveBreakdown']->isNotEmpty())
                                <div class="mt-4 border-t border-sanmal-border pt-3">
                                    <p class="mb-2 text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Rincian') }}</p>
                                    <ul class="flex flex-wrap gap-2 text-xs">
                                        @foreach ($pending['leaveBreakdown'] as $type => $count)
                                            <li class="rounded-full bg-sanmal-surface-inset px-3 py-1.5 text-[var(--sanmal-text-secondary)]">
                                                {{ $type }}: <span class="font-semibold sanmal-numeric">{{ $count }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-5">
                                <x-ui.button :href="route('permohonan.index')" variant="outline" icon-trailing="external-link" aria-label="{{ __('Lihat semua pengajuan') }}" class="min-h-11 w-full justify-center">
                                    {{ __('Lihat semua') }}
                                </x-ui.button>
                            </div>
                        </x-ui.card>

                        <x-ui.card>
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                    <flux:icon.layout-grid class="size-5" aria-hidden="true" />
                                </span>
                                <h2 class="font-semibold">{{ __('Akses cepat') }}</h2>
                            </div>
                            <nav aria-label="{{ __('Akses cepat') }}" class="mt-4 grid grid-cols-2 gap-2">
                                <x-ui.button :href="route('riwayat-absensi.index')" variant="outline" icon="calendar-days" aria-label="{{ __('Buka riwayat absensi') }}" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Riwayat') }}</x-ui.button>
                                <x-ui.button :href="route('permohonan.index')" variant="outline" icon="file-text" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Pengajuan') }}</x-ui.button>
                                <x-ui.button :href="route('lembur.index')" variant="outline" icon="clock" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Lembur') }}</x-ui.button>
                                <x-ui.button :href="route('profile.edit')" variant="outline" icon="user" aria-label="{{ __('Buka profil pegawai') }}" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Profil') }}</x-ui.button>
                            </nav>
                        </x-ui.card>
                    </div>

                    <div class="min-w-0">
                        <x-ui.card class="h-full">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clock class="size-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <h2 class="font-semibold">{{ __('Aktivitas terbaru') }}</h2>
                                    </div>
                                </div>
                                <a href="{{ route('riwayat-absensi.index') }}" aria-label="{{ __('Buka riwayat absensi') }}" class="sanmal-link shrink-0 text-sm font-semibold">
                                    {{ __('Riwayat') }}
                                </a>
                            </div>

                            <div class="mt-4 divide-y divide-sanmal-border">
                                @forelse ($employeeDashboard['recentAttendance'] as $record)
                                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                                <flux:icon :name="match ($record->type->value) { 'clock_in' => 'log-in', 'clock_out' => 'log-out', default => 'clock' }" class="size-5" aria-hidden="true" />
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-[var(--sanmal-text-primary)]">{{ $record->type->label() }}</p>
                                                <p class="text-sm text-[var(--sanmal-text-muted)]">
                                                    <time datetime="{{ $record->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $record->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i') }}</time>
                                                </p>
                                            </div>
                                        </div>
                                        <x-ui.badge class="shrink-0 whitespace-nowrap px-1.5 py-0.5 text-xs leading-4 sm:px-2 sm:py-1">{{ $record->work_type->label() }}</x-ui.badge>
                                    </div>
                                @empty
                                    <div class="flex flex-col items-center justify-center py-10 text-center">
                                        <span class="flex size-12 items-center justify-center rounded-full bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]">
                                            <flux:icon.calendar class="size-6" aria-hidden="true" />
                                        </span>
                                        <p class="mt-3 text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Belum ada aktivitas.') }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </x-ui.card>
                    </div>
                </div>
            @endif
        @endif
    </x-ui.page>
</x-layouts::app>
