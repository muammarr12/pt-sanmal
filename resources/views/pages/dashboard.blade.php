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
                <section aria-labelledby="attendance-overview-heading" class="xl:h-full">
                    <x-ui.card padding="p-0" class="flex h-full flex-col overflow-hidden">
                        <div class="bg-sanmal-surface-sidebar px-5 py-5 text-[var(--sanmal-text-primary)] sm:px-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Kehadiran hari ini') }}</p>
                                    <h2 id="attendance-overview-heading" class="mt-1 text-3xl font-semibold tracking-tight tabular-nums font-mono text-[var(--sanmal-text-primary)]">
                                        {{ number_format($presentToday) }} <span class="text-lg font-medium text-[var(--sanmal-text-secondary)]">/ {{ number_format($activeEmployees) }}</span>
                                    </h2>
                                    <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('pegawai aktif telah hadir') }}</p>
                                    <div
                                        class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-white/70"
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

                        <div class="grid flex-1 grid-cols-3 divide-x divide-sanmal-border">
                            <div class="min-w-0 p-3 sm:p-4">
                                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Belum lengkap') }}</p>
                                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-sanmal-warning sm:text-2xl">{{ number_format($incompleteToday) }}</p>
                            </div>
                            <div class="min-w-0 p-3 sm:p-4">
                                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Perlu ditinjau') }}</p>
                                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-sanmal-danger sm:text-2xl">{{ number_format($needsReviewToday) }}</p>
                            </div>
                            <div class="min-w-0 p-3 sm:p-4">
                                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Belum ada catatan') }}</p>
                                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)] sm:text-2xl">{{ number_format($noRecordToday) }}</p>
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="admin-queue-heading" class="space-y-3 xl:flex xl:h-full xl:flex-col">
                    <div class="flex items-baseline justify-between gap-3 px-1">
                        <h2 id="admin-queue-heading" class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
                        <p class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
                    </div>

                    <x-ui.card padding="p-0" class="xl:flex-1">
                        <nav aria-label="{{ __('Antrean tindakan') }}" class="divide-y divide-sanmal-border ">
                            <a href="{{ route('admin.leave-requests.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 rounded-t-[var(--sanmal-dialect-radius-lg)] px-4 py-3 transition-colors hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue  ">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-inset text-sanmal-brand-blue  ">
                                    <flux:icon name="document-text" class="size-4" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Permohonan menunggu') }}</span>
                                <span class="text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)]">{{ number_format($pendingLeave) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" />
                            </a>
                            <a href="{{ route('admin.overtime-requests.index', ['status' => 'pending']) }}" class="group flex min-h-20 items-center gap-3 px-4 py-3 transition-colors hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue  ">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-inset text-sanmal-brand-blue  ">
                                    <flux:icon name="clock" class="size-4" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Persetujuan lembur menunggu') }}</span>
                                <span class="text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)]">{{ number_format($pendingOvertime) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" />
                            </a>
                            <a href="{{ route('admin.daily-attendance', ['date' => $todayDate]) }}" class="group flex min-h-20 items-center gap-3 rounded-b-[var(--sanmal-dialect-radius-lg)] px-4 py-3 transition-colors hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sanmal-brand-blue  ">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-inset text-sanmal-brand-blue  ">
                                    <flux:icon name="exclamation-triangle" class="size-4" />
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium leading-5 text-[var(--sanmal-text-primary)]">{{ __('Catatan perlu ditinjau') }}</span>
                                <span class="text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)]">{{ number_format($needsReviewToday) }}</span>
                                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" />
                            </a>
                        </nav>
                    </x-ui.card>
                </section>
            </div>

            <section aria-labelledby="recent-attendance-heading">
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-col gap-2 border-b border-sanmal-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between ">
                        <div>
                            <h2 id="recent-attendance-heading" class="text-lg font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aktivitas absensi terbaru') }}</h2>
                            <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('Catatan masuk dan pulang yang tercatat hari ini') }}</p>
                        </div>
                        <x-ui.button :href="route('admin.daily-attendance', ['date' => $todayDate])" variant="ghost" icon-trailing="chevron-right">
                            {{ __('Buka daftar') }}
                        </x-ui.button>
                    </div>

                    <div class="divide-y divide-sanmal-border ">
                        @forelse ($recentAttendance as $record)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-sanmal-surface-inset text-sanmal-brand-blue  ">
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
                    $statusColor = match ($todayStatus['status']) {
                        'present' => 'green',
                        'incomplete' => 'amber',
                        'leave' => 'purple',
                        'sick' => 'amber',
                        'permission' => 'sky',
                        'needs_review', 'absent' => 'red',
                        default => 'zinc',
                    };
                    $statusPresentation = match ($todayStatus['status']) {
                        'present' => [
                            'icon' => 'check-circle',
                            'headline' => __('Absensi hari ini sudah selesai'),
                            'message' => __('Clock-in dan clock-out Anda sudah tercatat. Terima kasih sudah menyelesaikan absensi hari ini.'),
                        ],
                        'incomplete' => [
                            'icon' => 'clock',
                            'headline' => $employeeDashboard['todayIsRunning'] ? __('Sesi kerja Anda masih berlangsung') : __('Catatan absensi belum lengkap'),
                            'message' => $employeeDashboard['todayIsRunning']
                                ? __('Jangan lupa melakukan clock-out setelah selesai bekerja.')
                                : __('Periksa kembali catatan absensi hari ini melalui halaman absensi.'),
                        ],
                        'needs_review' => [
                            'icon' => 'exclamation-triangle',
                            'headline' => __('Absensi perlu ditinjau'),
                            'message' => $todayStatus['reason'] ?: __('Ada catatan absensi yang memerlukan pemeriksaan administrator.'),
                        ],
                        'permission' => [
                            'icon' => 'document-text',
                            'headline' => __('Hari ini tercatat sebagai izin'),
                            'message' => __('Status izin Anda tercatat untuk hari ini.'),
                        ],
                        'sick' => [
                            'icon' => 'heart',
                            'headline' => __('Hari ini tercatat sebagai sakit'),
                            'message' => __('Status sakit Anda tercatat untuk hari ini.'),
                        ],
                        'leave' => [
                            'icon' => 'calendar-days',
                            'headline' => __('Anda sedang cuti'),
                            'message' => __('Status cuti Anda tercatat untuk hari ini.'),
                        ],
                        'absent' => [
                            'icon' => 'exclamation-circle',
                            'headline' => __('Status hari ini: tidak hadir'),
                            'message' => __('Periksa detail kehadiran atau hubungi administrator jika status ini tidak sesuai.'),
                        ],
                        default => [
                            'icon' => 'calendar',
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
                    <x-slot:actions>
                        <a
                            href="{{ route('notifications.index') }}"
                            aria-label="{{ __('Buka notifikasi') }}"
                            class="flex size-12 shrink-0 items-center justify-center rounded-full border border-sanmal-border bg-white text-sanmal-brand-blue transition-colors hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2"
                        >
                            <flux:icon.bell class="size-5" aria-hidden="true" />
                        </a>
                    </x-slot:actions>
                </x-employee.identity-header>

                <section aria-labelledby="today-attendance-heading">
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-sanmal-surface-inset text-sanmal-brand-blue">
                                    <flux:icon :name="$statusPresentation['icon']" class="size-5" aria-hidden="true" />
                                </span>
                                <div class="min-w-0">
                                    <h2 id="today-attendance-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">
                                        {{ __('Status absensi hari ini') }}
                                    </h2>
                                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Ringkasan aktivitas kehadiran Anda') }}</p>
                                </div>
                            </div>
                            <x-ui.badge :color="$statusColor" class="shrink-0 px-3 py-1 text-xs font-semibold">{{ $todayStatus['label'] }}</x-ui.badge>
                        </div>

                        <div class="px-5 pb-5 sm:px-6">
                            <div class="flex flex-col gap-2 border-b border-sanmal-border pb-5 sm:flex-row sm:items-end sm:justify-between">
                                <div class="min-w-0">
                                    @if ($employeeDashboard['todayClockIn'])
                                        <p class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Jam masuk hari ini') }}</p>
                                        <p class="mt-1 text-4xl font-semibold tracking-tight tabular-nums text-sanmal-brand-blue sm:text-5xl">
                                            <time datetime="{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                        </p>
                                    @else
                                        <p class="text-sm font-medium text-[var(--sanmal-text-secondary)]">{{ __('Status kehadiran') }}</p>
                                        <p class="mt-1 text-xl font-semibold tracking-tight text-[var(--sanmal-text-primary)] sm:text-2xl">{{ $statusPresentation['headline'] }}</p>
                                    @endif
                                    <p class="mt-1 max-w-2xl text-sm leading-6 text-[var(--sanmal-text-secondary)]">
                                        @if ($employeeDashboard['todayClockIn'])
                                            {{ __('Anda sudah melakukan clock-in hari ini.') }}
                                        @else
                                            {{ $statusPresentation['message'] }}
                                        @endif
                                    </p>
                                </div>
                                @if ($employeeDashboard['todayIsRunning'])
                                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-sanmal-surface-inset px-3 py-2 text-xs font-medium text-sanmal-brand-blue">
                                        <span class="size-2 rounded-full bg-sanmal-success" aria-hidden="true"></span>
                                        {{ __('Sesi sedang berjalan') }}
                                    </span>
                                @endif
                            </div>

                            @if ($showTimeDetails)
                                <dl class="mt-5 grid grid-cols-2">
                                    <div class="min-w-0 border-r border-sanmal-border pr-4 sm:pr-6">
                                        <dt class="flex items-center gap-2 text-sm font-medium text-[var(--sanmal-text-secondary)]">
                                            <flux:icon.arrow-right-on-rectangle class="size-4 text-sanmal-success" aria-hidden="true" />
                                            {{ __('Jam masuk') }}
                                        </dt>
                                        <dd class="mt-2 text-2xl font-semibold tabular-nums tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
                                            @if ($employeeDashboard['todayClockIn'])
                                                <time datetime="{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $employeeDashboard['todayClockIn']->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                            @else
                                                <span class="text-[var(--sanmal-text-muted)]">— — : — —</span>
                                            @endif
                                        </dd>
                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ $employeeDashboard['todayClockIn'] ? __('Tercatat') : __('Belum tercatat') }}</p>
                                    </div>
                                    <div class="min-w-0 pl-4 sm:pl-6">
                                        <dt class="flex items-center gap-2 text-sm font-medium text-[var(--sanmal-text-secondary)]">
                                            <flux:icon.arrow-left-on-rectangle class="size-4 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                                            {{ __('Jam pulang') }}
                                        </dt>
                                        <dd class="mt-2 text-2xl font-semibold tabular-nums tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
                                            @if ($employeeDashboard['todayClockOut'])
                                                <time datetime="{{ $employeeDashboard['todayClockOut']->effectiveRecordedAtLocal()->toIso8601String() }}">{{ $employeeDashboard['todayClockOut']->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                            @else
                                                <span class="text-[var(--sanmal-text-muted)]">— — : — —</span>
                                            @endif
                                        </dd>
                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ $employeeDashboard['todayClockOut'] ? __('Tercatat') : __('Belum tercatat') }}</p>
                                    </div>
                                </dl>
                            @endif

                            @if ($employeeDashboard['todayDurationMinutes'] !== null && $todayStatus['status'] !== 'needs_review')
                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-sanmal-surface-secondary px-4 py-4">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-sanmal-brand-blue">
                                            <flux:icon.clock class="size-5" aria-hidden="true" />
                                        </span>
                                        <div>
                                            <p class="text-sm text-[var(--sanmal-text-secondary)]">{{ __('Durasi kerja hari ini') }}</p>
                                            <p class="mt-0.5 text-2xl font-semibold tabular-nums tracking-tight text-[var(--sanmal-text-primary)]">{{ $formatDuration($employeeDashboard['todayDurationMinutes']) }}</p>
                                        </div>
                                    </div>
                                    @if ($employeeDashboard['todayIsRunning'])
                                        <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-sanmal-brand-blue">{{ __('Sedang berjalan') }}</span>
                                    @else
                                        <span class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-[var(--sanmal-text-secondary)]">{{ __('Durasi final') }}</span>
                                    @endif
                                </div>
                            @endif

                            <div class="mt-4 flex items-start gap-3 rounded-2xl bg-sanmal-surface-inset/70 px-4 py-3.5">
                                <flux:icon.information-circle class="mt-0.5 size-5 shrink-0 text-sanmal-brand-blue" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ __('Informasi') }}</p>
                                    <p class="mt-1 text-sm leading-6 text-[var(--sanmal-text-secondary)]">
                                        @if ($employeeDashboard['todayClockIn'] && $employeeDashboard['todayIsRunning'])
                                            {{ __('Sesi kerja Anda masih berlangsung. Jangan lupa melakukan clock-out setelah selesai bekerja.') }}
                                        @elseif ($todayStatus['status'] === 'needs_review')
                                            {{ $statusPresentation['message'] }}
                                        @else
                                            {{ $statusPresentation['message'] }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5">
                                <x-ui.button
                                    :href="route('attendance')"
                                    variant="primary"
                                    icon-trailing="arrow-up-right"
                                    class="min-h-12 w-full justify-center sm:w-auto"
                                >
                                    {{ __('Buka halaman absensi') }}
                                </x-ui.button>
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                <section aria-labelledby="monthly-summary-heading">
                    <x-ui.card>
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2 id="monthly-summary-heading" class="text-base font-semibold tracking-tight">{{ __('Ringkasan bulan ini') }}</h2>
                                <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Rekap kehadiran dan waktu kerja Anda') }}</p>
                            </div>
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-surface-inset text-sanmal-brand-blue">
                                <flux:icon.chart-bar class="size-5" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-x-4 gap-y-6 text-center xl:grid-cols-4">
                            <div class="flex min-w-0 flex-col items-center">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-success">
                                    <flux:icon.calendar-days class="size-5" aria-hidden="true" />
                                </span>
                                <p class="mt-2 text-sm leading-5 text-[var(--sanmal-text-secondary)]">{{ __('Hari hadir') }}</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl">{{ $monthly['presentDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue">
                                    <flux:icon.clock class="size-5" aria-hidden="true" />
                                </span>
                                <p class="mt-2 text-sm leading-5 text-[var(--sanmal-text-secondary)]">{{ __('Total jam kerja') }}</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl">{{ $formatDuration($monthly['workMinutes']) }}</p>
                                @if ($monthly['workIsProvisional'])
                                    <p class="mt-1 text-xs text-sanmal-warning-text">{{ __('Termasuk sesi berjalan') }}</p>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-col items-center">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-warning-text">
                                    <flux:icon.exclamation-circle class="size-5" aria-hidden="true" />
                                </span>
                                <p class="mt-2 text-sm leading-5 text-[var(--sanmal-text-secondary)]">{{ __('Belum lengkap') }}</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl">{{ $monthly['incompleteDays'] }}</p>
                            </div>
                            <div class="flex min-w-0 flex-col items-center">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-info-text">
                                    <flux:icon.clock class="size-5" aria-hidden="true" />
                                </span>
                                <p class="mt-2 text-sm leading-5 text-[var(--sanmal-text-secondary)]">{{ __('Total lembur') }}</p>
                                <p class="mt-1 text-2xl font-semibold tabular-nums sm:text-3xl">{{ $formatDuration($monthly['overtimeMinutes']) }}</p>
                                @if ($monthly['overtimeIsProvisional'])
                                    <p class="mt-1 text-xs text-sanmal-warning-text">{{ __('Termasuk lembur berjalan') }}</p>
                                @endif
                                @if ($monthly['overtimeNeedsReview'])
                                    <p class="mt-1 text-xs font-medium text-sanmal-danger-text">{{ __('Ada interval lembur yang perlu ditinjau admin') }}</p>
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
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-surface-inset text-sanmal-brand-blue">
                                        <flux:icon.clipboard-document-check class="size-5" aria-hidden="true" />
                                    </span>
                                    <div class="min-w-0">
                                        <h2 class="font-semibold">{{ __('Pengajuan Saya') }}</h2>
                                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ __('Pengajuan yang masih menunggu keputusan') }}</p>
                                    </div>
                                </div>
                                <x-ui.badge :color="$pending['total'] > 0 ? 'amber' : 'zinc'" class="shrink-0 px-3 py-1 text-xs font-semibold">{{ $pending['total'] }}</x-ui.badge>
                            </div>

                            <div class="mt-5 grid grid-cols-3 gap-2">
                                <div class="min-w-0 text-center">
                                    <flux:icon.document-text class="mx-auto size-5 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                                    <p class="mt-2 text-xs leading-4 text-[var(--sanmal-text-secondary)]">{{ __('Koreksi') }}</p>
                                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $pending['corrections'] }}</p>
                                </div>
                                <div class="min-w-0 text-center">
                                    <flux:icon.clock class="mx-auto size-5 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                                    <p class="mt-2 text-xs leading-4 text-[var(--sanmal-text-secondary)]">{{ __('Lembur') }}</p>
                                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $pending['overtime'] }}</p>
                                </div>
                                <div class="min-w-0 text-center">
                                    <flux:icon.calendar-days class="mx-auto size-5 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                                    <p class="mt-2 text-xs leading-4 text-[var(--sanmal-text-secondary)]">{{ __('Izin/cuti/sakit') }}</p>
                                    <p class="mt-1 text-xl font-semibold tabular-nums">{{ $pending['leave'] }}</p>
                                </div>
                            </div>

                            @if ($pending['leaveBreakdown']->isNotEmpty())
                                <div class="mt-4 border-t border-sanmal-border pt-3">
                                    <p class="mb-2 text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Rincian permohonan') }}</p>
                                    <ul class="flex flex-wrap gap-2 text-xs">
                                        @foreach ($pending['leaveBreakdown'] as $type => $count)
                                            <li class="rounded-full bg-sanmal-surface-inset px-3 py-1.5 text-[var(--sanmal-text-secondary)]">
                                                {{ $type }}: <span class="font-semibold tabular-nums">{{ $count }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-5">
                                <x-ui.button :href="route('leave-requests.index')" variant="outline" icon-trailing="arrow-up-right" class="min-h-11 w-full justify-center">
                                    {{ __('Lihat pengajuan') }}
                                </x-ui.button>
                            </div>
                        </x-ui.card>

                        <x-ui.card>
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-surface-inset text-sanmal-brand-blue">
                                    <flux:icon.squares-2x2 class="size-5" aria-hidden="true" />
                                </span>
                                <h2 class="font-semibold">{{ __('Akses cepat') }}</h2>
                            </div>
                            <nav aria-label="{{ __('Akses cepat') }}" class="mt-4 grid grid-cols-2 gap-2">
                                <x-ui.button :href="route('attendance-history.index')" variant="outline" icon="calendar-days" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Riwayat absensi') }}</x-ui.button>
                                <x-ui.button :href="route('leave-requests.index')" variant="outline" icon="document-text" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Pengajuan') }}</x-ui.button>
                                <x-ui.button :href="route('overtime-requests.index')" variant="outline" icon="clock" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Lembur') }}</x-ui.button>
                                <x-ui.button :href="route('profile.edit')" variant="outline" icon="user" class="min-h-12 justify-center text-xs sm:text-sm">{{ __('Profil pegawai') }}</x-ui.button>
                            </nav>
                        </x-ui.card>
                    </div>

                    <div class="min-w-0">
                        <x-ui.card class="h-full">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-sanmal-surface-inset text-sanmal-brand-blue">
                                        <flux:icon.clock class="size-5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <h2 class="font-semibold">{{ __('Aktivitas absensi terbaru') }}</h2>
                                        <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Lima aktivitas terakhir') }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('attendance-history.index') }}" class="shrink-0 text-sm font-semibold text-sanmal-brand-blue hover:underline focus-visible:rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]">
                                    {{ __('Lihat riwayat') }}
                                </a>
                            </div>

                            <div class="mt-4 divide-y divide-sanmal-border">
                                @forelse ($employeeDashboard['recentAttendance'] as $record)
                                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-sanmal-surface-secondary text-sanmal-brand-blue">
                                                <flux:icon :name="match ($record->type->value) { 'clock_in' => 'arrow-right', 'clock_out' => 'arrow-left', default => 'clock' }" class="size-5" aria-hidden="true" />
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
