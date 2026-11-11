<x-layouts::app :title="__('Dashboard')">
    <x-ui.page :gap="$isManager ? '4' : '4'">
        @if ($isManager)
            <x-ui.page-header :title="__('Dashboard Administrasi')" :description="$today">
                <x-ui.button
                    :href="route('admin.daily-attendance', ['date' => $todayDate])"
                    variant="outline"
                    icon="calendar"
                >
                    {{ __('Lihat kehadiran hari ini') }}
                </x-ui.button>
            </x-ui.page-header>

            <div class="grid gap-4 xl:items-stretch xl:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.85fr)]">
                <section aria-labelledby="attendance-overview-heading" data-test="admin-operational-hero" class="xl:h-full">
                    <x-ui.card padding="p-0" class="flex h-full flex-col overflow-hidden rounded-3xl shadow-[var(--shadow-sanmal-card)]">
                        <div class="bg-sanmal-surface-sidebar px-5 py-5 text-[var(--sanmal-text-primary)] dark:bg-sanmal-surface-sidebar-dark sm:px-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Kehadiran hari ini') }}</p>
                                    <h2 id="attendance-overview-heading" class="mt-1 text-3xl font-semibold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                                        {{ number_format($presentToday) }} <span class="text-lg font-medium text-[var(--sanmal-text-secondary)]">/ {{ number_format($activeEmployees) }}</span>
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
                                    <span>{{ __('Pegawai aktif') }}: {{ number_format($activeEmployees) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid flex-1 grid-cols-1 sm:grid-cols-3 gap-3 p-4 bg-sanmal-surface-card">
                            <div class="min-w-0 p-4 rounded-2xl bg-sanmal-warning-surface/30 dark:bg-sanmal-warning-surface/10 border border-sanmal-warning/15">
                                <p class="text-xs font-medium leading-4 text-sanmal-warning-text sm:text-sm">{{ __('Belum lengkap') }}</p>
                                <p class="mt-1 text-2xl font-bold sanmal-numeric text-sanmal-warning">{{ number_format($incompleteToday) }}</p>
                            </div>
                            <div class="min-w-0 p-4 rounded-2xl bg-sanmal-danger-surface/30 dark:bg-sanmal-danger-surface/10 border border-sanmal-danger/15">
                                <p class="text-xs font-medium leading-4 text-sanmal-danger-text sm:text-sm">{{ __('Perlu ditinjau') }}</p>
                                <p class="mt-1 text-2xl font-bold sanmal-numeric text-sanmal-danger">{{ number_format($needsReviewToday) }}</p>
                            </div>
                            <div class="min-w-0 p-4 rounded-2xl bg-sanmal-surface-secondary/60 dark:bg-sanmal-surface-secondary-dark/60 border border-sanmal-border/30">
                                <p class="text-xs font-medium leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Belum ada catatan') }}</p>
                                <p class="mt-1 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ number_format($noRecordToday) }}</p>
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="admin-queue-heading" class="space-y-3 xl:flex xl:h-full xl:flex-col">
                    <div class="flex items-baseline justify-between gap-3 px-1">
                        <h2 id="admin-queue-heading" class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
                    </div>

                    <x-ui.card padding="p-0" class="xl:flex-1 rounded-3xl shadow-[var(--shadow-sanmal-card)] overflow-hidden">
                        <nav aria-label="{{ __('Antrean tindakan') }}" class="divide-y divide-sanmal-border/40">
                            <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue shadow-sm">
                                    <flux:icon name="document-text" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Permohonan menunggu') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $pendingLeave > 0 ? 'text-sanmal-warning' : '' }}">{{ number_format($pendingLeave) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                            <a href="{{ route('admin.overtime-requests.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue shadow-sm">
                                    <flux:icon name="clock" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Persetujuan lembur menunggu') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $pendingOvertime > 0 ? 'text-sanmal-warning' : '' }}">{{ number_format($pendingOvertime) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                            <a href="{{ route('admin.daily-attendance', ['date' => $todayDate]) }}" class="group flex min-h-20 items-center gap-3 px-5 py-4 transition-all hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-warning-surface text-sanmal-warning-text shadow-sm">
                                    <flux:icon name="exclamation-triangle" class="size-5" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Catatan perlu ditinjau') }}</span>
                                <span class="text-xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] {{ $needsReviewToday > 0 ? 'text-sanmal-danger' : '' }}">{{ number_format($needsReviewToday) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-1" />
                            </a>
                        </nav>
                    </x-ui.card>
                </section>
            </div>

            <section aria-labelledby="recent-attendance-heading">
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-col gap-2 border-b border-sanmal-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="recent-attendance-heading" class="text-lg font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aktivitas absensi terbaru') }}</h2>
                            <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('Catatan masuk dan pulang yang tercatat hari ini') }}</p>
                        </div>
                        <x-ui.button :href="route('admin.daily-attendance', ['date' => $todayDate])" variant="ghost" icon-trailing="chevron-right">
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
                                            {{ $record->type->label() }} · <time datetime="{{ $record->recordedAtLocal()->toIso8601String() }}">{{ $record->recordedAtLocal()->format('d M Y, H:i') }}</time>
                                        </p>
                                    </div>
                                </div>

                                <x-ui.badge>{{ $record->work_type->label() }}</x-ui.badge>
                            </div>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-[var(--sanmal-text-muted)]">
                                {{ __('Belum ada catatan absensi hari ini.') }}
                            </p>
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
                            'headline' => __('Absensi hari ini sudah selesai'),
                            'message' => __('Clock-in dan clock-out Anda sudah tercatat. Terima kasih sudah menyelesaikan absensi hari ini.'),
                        ],
                        'incomplete' => [
                            'headline' => $employeeDashboard['todayIsRunning'] ? __('Sesi kerja Anda masih berlangsung') : __('Catatan absensi belum lengkap'),
                            'message' => $employeeDashboard['todayIsRunning']
                                ? __('Jangan lupa melakukan clock-out setelah selesai bekerja.')
                                : __('Periksa kembali catatan absensi hari ini melalui halaman absensi.'),
                        ],
                        'needs_review' => [
                            'headline' => __('Absensi perlu ditinjau'),
                            'message' => $todayStatus['reason'] ?: __('Ada catatan absensi yang memerlukan pemeriksaan administrator.'),
                        ],
                        'permission' => [
                            'headline' => __('Hari ini tercatat sebagai izin'),
                            'message' => __('Status izin Anda tercatat untuk hari ini.'),
                        ],
                        'sick' => [
                            'headline' => __('Hari ini tercatat sebagai sakit'),
                            'message' => __('Status sakit Anda tercatat untuk hari ini.'),
                        ],
                        'leave' => [
                            'headline' => __('Anda sedang cuti'),
                            'message' => __('Status cuti Anda tercatat untuk hari ini.'),
                        ],
                        'absent' => [
                            'headline' => __('Status hari ini: tidak hadir'),
                            'message' => __('Periksa detail kehadiran atau hubungi administrator jika status ini tidak sesuai.'),
                        ],
                        default => [
                            'headline' => __('Belum ada catatan absensi hari ini'),
                            'message' => __('Jika Anda bekerja hari ini, silakan buka halaman absensi untuk memulai pencatatan.'),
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
                    <x-ui.card padding="p-0" class="overflow-hidden rounded-3xl shadow-[var(--shadow-sanmal-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6 border-b border-sanmal-border/40 dark:border-sanmal-border-dark/60 bg-sanmal-surface-card/60">
                            <div class="flex items-center gap-2.5">
                                @if ($employeeDashboard['todayIsRunning'])
                                    <span class="relative flex size-3">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                        <span class="relative inline-flex size-3 rounded-full bg-emerald-500"></span>
                                    </span>
                                @endif
                                <h2 id="today-attendance-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">
                                    {{ __('Status absensi hari ini') }}
                                </h2>
                            </div>
                            <x-ui.badge :color="$statusColor" :data-status-token="$todayStatusEnum?->presentationToken()" class="shrink-0 px-3.5 py-1 text-xs font-semibold rounded-full">{{ $todayStatus['label'] }}</x-ui.badge>
                        </div>

                        <div class="space-y-5 px-5 py-5 sm:px-6">
                            <div class="rounded-2xl bg-sanmal-surface-secondary/70 p-4 sm:p-5">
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
                                        href="{{ route('attendance') }}"
                                        class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-sanmal-brand-blue px-6 text-sm font-semibold text-white shadow-md transition-all sanmal-press hover:bg-sanmal-brand-blue-dark hover:shadow-lg active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue focus-visible:ring-offset-2 motion-reduce:transition-none"
                                    >
                                        <flux:icon name="clock" class="size-5" />
                                        <span>{{ __('Buka Absensi') }}</span>
                                    </a>
                                </div>
                            </div>

                            @if ($showTimeDetails)
                                <dl class="grid {{ $employeeDashboard['todayDurationMinutes'] !== null && $todayStatus['status'] !== 'needs_review' ? 'grid-cols-1 sm:grid-cols-3' : 'grid-cols-1 sm:grid-cols-2' }} gap-3">
                                    <div class="rounded-2xl bg-sanmal-surface-primary/70 dark:bg-sanmal-surface-secondary-dark/60 p-4 shadow-sm border border-sanmal-border/30 dark:border-sanmal-border-dark/40">
                                        <dt class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Jam masuk') }}</dt>
                                        <dd class="mt-1.5 text-2xl font-bold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                                            @if ($employeeDashboard['todayClockIn'])
                                                <time datetime="{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                            @else
                                                <span class="text-xl font-normal text-[var(--sanmal-text-muted)]">—:—</span>
                                            @endif
                                        </dd>
                                        <p class="mt-1 text-[11px] text-[var(--sanmal-text-muted)]">{{ $employeeDashboard['todayClockIn'] ? __('Tercatat') : __('Belum tercatat') }}</p>
                                    </div>
                                    <div class="rounded-2xl bg-sanmal-surface-primary/70 dark:bg-sanmal-surface-secondary-dark/60 p-4 shadow-sm border border-sanmal-border/30 dark:border-sanmal-border-dark/40">
                                        <dt class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Jam pulang') }}</dt>
                                        <dd class="mt-1.5 text-2xl font-bold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                                            @if ($employeeDashboard['todayClockOut'])
                                                <time datetime="{{ $employeeDashboard['todayClockOut']->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $employeeDashboard['todayClockOut']->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                            @else
                                                <span class="text-xl font-normal text-[var(--sanmal-text-muted)]">—:—</span>
                                            @endif
                                        </dd>
                                        <p class="mt-1 text-[11px] text-[var(--sanmal-text-muted)]">{{ $employeeDashboard['todayClockOut'] ? __('Tercatat') : __('Belum tercatat') }}</p>
                                    </div>
                                    @if ($employeeDashboard['todayDurationMinutes'] !== null && $todayStatus['status'] !== 'needs_review')
                                        <div class="rounded-2xl bg-sanmal-surface-primary/70 dark:bg-sanmal-surface-secondary-dark/60 p-4 shadow-sm border border-sanmal-border/30 dark:border-sanmal-border-dark/40">
                                            <dt class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Durasi kerja') }}</dt>
                                            <dd class="mt-1.5 text-2xl font-bold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                                                {{ $formatDuration($employeeDashboard['todayDurationMinutes']) }}
                                            </dd>
                                            <p class="mt-1 text-[11px] text-[var(--sanmal-text-muted)]">
                                                {{ $employeeDashboard['todayIsRunning'] ? __('Sedang berjalan') : __('Durasi final') }}
                                            </p>
                                        </div>
                                    @endif
                                </dl>
                            @endif
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="monthly-summary-heading">
                    <x-ui.card>
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                <flux:icon.chart-no-axes-column-increasing class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <h2 id="monthly-summary-heading" class="text-base font-semibold tracking-tight">{{ __('Ringkasan bulan ini') }}</h2>
                                <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Rekap kehadiran dan waktu kerja Anda') }}</p>
                            </div>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-2xl bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Hari hadir') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['presentDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-2xl bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Total jam kerja') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['workMinutes']) }}</p>
                                @if ($monthly['workIsProvisional'])
                                    <p class="mt-1 text-[11px] font-medium text-sanmal-warning-text">{{ __('Termasuk sesi berjalan') }}</p>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-2xl bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Belum lengkap') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $monthly['incompleteDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center justify-center rounded-2xl bg-sanmal-surface-secondary/50 p-4 text-center border border-sanmal-border/30 dark:border-white/[0.06] dark:bg-sanmal-surface-secondary-dark/40 transition-all hover:shadow-xs">
                                <p class="text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ __('Total lembur') }}</p>
                                <p class="mt-1.5 text-2xl font-bold sanmal-numeric text-[var(--sanmal-text-primary)] sm:text-3xl">{{ $formatDuration($monthly['overtimeMinutes']) }}</p>
                                @if ($monthly['overtimeIsProvisional'])
                                    <p class="mt-1 text-[11px] font-medium text-sanmal-warning-text">{{ __('Termasuk lembur berjalan') }}</p>
                                @endif
                                @if ($monthly['overtimeNeedsReview'])
                                    <p class="mt-1 text-[11px] font-medium text-sanmal-danger-text">{{ __('Ada lembur perlu review') }}</p>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <div class="grid gap-4 lg:grid-cols-[minmax(18rem,0.85fr)_minmax(0,1.15fr)]">
                    <div class="space-y-4">
                        <x-ui.card>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clipboard-check class="size-5" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold">{{ __('Pengajuan Saya') }}</h2>
                                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('Pengajuan yang masih menunggu keputusan') }}</p>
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
                                    <p class="mb-2 text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Rincian permohonan') }}</p>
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
                                <x-ui.button :href="route('leave-requests.index')" variant="outline" icon-trailing="external-link" class="min-h-11 w-full justify-center">
                                    {{ __('Lihat pengajuan') }}
                                </x-ui.button>
                            </div>
                        </x-ui.card>

                        <x-ui.card>
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                    <flux:icon.layout-grid class="size-5" aria-hidden="true" />
                                </span>
                                <h2 class="font-semibold">{{ __('Akses cepat') }}</h2>
                            </div>
                            <nav aria-label="{{ __('Akses cepat') }}" class="mt-4 grid grid-cols-2 gap-2">
                                <x-ui.button :href="route('attendance-history.index')" variant="outline" icon="calendar-days" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Riwayat absensi') }}</x-ui.button>
                                <x-ui.button :href="route('leave-requests.index')" variant="outline" icon="file-text" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Pengajuan') }}</x-ui.button>
                                <x-ui.button :href="route('overtime-requests.index')" variant="outline" icon="clock" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Lembur') }}</x-ui.button>
                                <x-ui.button :href="route('profile.edit')" variant="outline" icon="user" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Profil pegawai') }}</x-ui.button>
                            </nav>
                        </x-ui.card>
                    </div>

                    <div class="min-w-0">
                        <x-ui.card class="h-full">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-icon-surface text-sanmal-icon-neutral">
                                        <flux:icon.clock class="size-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <h2 class="font-semibold">{{ __('Aktivitas absensi terbaru') }}</h2>
                                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Lima aktivitas terakhir') }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('attendance-history.index') }}" class="sanmal-link shrink-0 text-sm font-semibold">
                                    {{ __('Lihat riwayat') }}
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
                                        <x-ui.badge class="shrink-0">{{ $record->work_type->label() }}</x-ui.badge>
                                    </div>
                                @empty
                                    <div class="flex flex-col items-center justify-center py-10 text-center">
                                        <span class="flex size-12 items-center justify-center rounded-full bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]">
                                            <flux:icon.calendar class="size-6" aria-hidden="true" />
                                        </span>
                                        <p class="mt-3 text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Belum ada aktivitas absensi.') }}</p>
                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Aktivitas clock-in dan clock-out akan muncul di sini.') }}</p>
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
