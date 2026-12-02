<?php
use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceType;
use App\Enums\OvertimeState;
use Illuminate\Support\Carbon;
?>
<section class="w-full" wire:poll.30s
    x-data="{}"
    x-init="
        const userId = {{ auth()->id() ?? 0 }};
        if (userId && window.Echo) {
            window.Echo.private(`attendance.${userId}`)
                .listen('.AttendanceRecorded', () => {
                    $wire.refresh();
                });
        }
    "
>
    <x-ui.page gap="4" class="md:max-w-5xl">
        <x-employee.identity-header
            :name="$this->employeeUser->name"
            :initials="$this->employeeUser->initials()"
            :src="$this->employeeUser->profilePhotoUrl()"
            :greeting="__('Selamat datang,')"
            :description="$this->employeeDescription"
            avatar-size="lg"
        >
        </x-employee.identity-header>


        <x-attendance.calendar
            :week-days="$this->weekCalendarDays"
            :month-days="$this->monthDays"
            :selected-date="$selectedDate"
            :selected-month-label="Carbon::parse($selectedDate)->locale('id')->translatedFormat('F Y')"
            :calendar-month-label="Carbon::parse($calendarMonth)->locale('id')->translatedFormat('F Y')"
            :today-date="$todayDate"
            :show-monthly-calendar="$showMonthlyCalendar"
        />

        {{-- Ringkasan waktu kerja --}}

        {{-- Ringkasan jam --}}
        <x-attendance.time-summary
            :clock-in-time="$this->clockInForDisplay?->effectiveRecordedAtLocal()->format('H:i')"
            :clock-out-time="$this->clockOutRecord?->effectiveRecordedAtLocal()->format('H:i')"
            :worked-minutes="$this->workedMinutes"
        />

        <div class="grid grid-cols-1 items-stretch gap-3 sm:grid-cols-2">
            <x-attendance.info-card class="min-w-0 flex-1 basis-64"
                :title="__('Status kehadiran')"
                :status="$this->attendanceStatus"
                :status-color="$this->attendanceStatusColor"
            >
                <p>{{ Carbon::parse($selectedDate)->translatedFormat('d M Y') }}</p>
                @if ($this->attendancePlace)
                    <p class="mt-1 text-sm text-[var(--sanmal-text-muted)]">{{ $this->attendancePlace }}</p>
                @else
                    <p class="mt-1 text-sm text-[var(--sanmal-text-muted)]">{{ __('Lokasi belum tercatat') }}</p>
                @endif
                @if ($this->attendanceAddress)
                    <p class="mt-1 break-words text-sm text-[var(--sanmal-text-muted)]">{{ $this->attendanceAddress }}</p>
                @endif
                @if ($this->clockInForDisplay)
                    <dl class="mt-3 space-y-3 text-sm">
                        <div class="flex flex-col gap-1">
                            <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Masuk') }}</dt>
                            <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                {{ $this->clockInForDisplay->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Pulang') }}</dt>
                            <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                {{ $this->clockOutRecord?->effectiveRecordedAtLocal()->format('d M Y · H:i T') ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                @endif
            </x-attendance.info-card>

            <x-attendance.info-card class="min-w-0 flex-1 basis-64"
                :title="__('Lembur')"
                :status="$this->overtimeStatus"
                :status-color="$this->overtimeStatusColor"
            >
                <x-slot:header>
                    <div class="flex w-full min-w-0 items-center gap-1.5">
                        <flux:text class="shrink-0 text-sm">{{ __('Lembur') }}</flux:text>
                        @if ($this->latestOvertimeForHeader)
                            <div class="ml-auto flex shrink-0 items-center gap-1">
                                <x-ui.badge
                                    size="sm"
                                    :color="$this->latestOvertimeForHeader->state->badgeColor()"
                                    class="shrink-0"
                                >{{ $this->overtimeHeaderStateLabel }}</x-ui.badge>
                                <x-ui.badge
                                    size="sm"
                                    :color="$this->latestOvertimeForHeader->approval_status->badgeColor()"
                                    class="shrink-0"
                                >{{ $this->latestOvertimeForHeader->approval_status->label() }}</x-ui.badge>
                            </div>
                        @endif
                    </div>
                </x-slot:header>
                @if ($this->selectedDateOvertimeRequests->count() > 1)
                    <p class="mb-3 text-sm text-sanmal-warning-text ">
                        {{ __('Ditemukan :count pengajuan lembur pada sesi ini. Seluruh riwayat ditampilkan.', ['count' => $this->selectedDateOvertimeRequests->count()]) }}
                    </p>
                @endif
                @forelse ($this->selectedDateOvertimeRequests as $overtimeItem)
                    <div
                        x-data="{ cancelOvertimeOpen: false }"
                        @class(['border-b border-sanmal-border pb-3 ' => ! $loop->last, 'pt-2' => ! $loop->first])
                    >
                        <dl class="space-y-3 text-sm">
                            <div class="flex flex-col gap-1">
                                <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Mulai terjadwal') }}</dt>
                                <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                    {{ $overtimeItem->scheduledStartLocal()->format('d M Y · H:i T') }}
                                </dd>
                            </div>
                            @if ($overtimeItem->scheduledEndLocal())
                                <div class="flex flex-col gap-1">
                                    <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Selesai terjadwal (riwayat)') }}</dt>
                                    <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                        {{ $overtimeItem->scheduledEndLocal()->format('d M Y · H:i T') }}
                                    </dd>
                                </div>
                            @endif
                            <div class="flex flex-col gap-1">
                                <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Mulai aktual') }}</dt>
                                <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                    {{ $overtimeItem->startRecord?->effectiveRecordedAtLocal()->format('d M Y · H:i T') ?? '—' }}
                                </dd>
                            </div>
                            @if ($overtimeItem->clockOutRecord)
                                <div class="flex flex-col gap-1">
                                    <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Selesai aktual') }}</dt>
                                    <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                        {{ $overtimeItem->clockOutRecord->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}
                                    </dd>
                                </div>
                            @endif
                        </dl>
                        @if ($this->openSession && $overtimeItem->id === $this->overtimeRequest?->id && $overtimeItem->isInProgress() && ! $overtimeItem->clockOutRecord)
                            @php
                                $actualOvertimeSeconds = max(0, (int) $overtimeItem->startRecord->recorded_at->copy()->setTimezone($overtimeItem->timezone)->diffInSeconds(now($overtimeItem->timezone)));
                            @endphp
                            <p class="mt-2 text-sm font-medium text-sanmal-info-text ">
                                {{ __('Durasi aktual') }}: {{ intdiv($actualOvertimeSeconds, 3600) }}j {{ intdiv($actualOvertimeSeconds % 3600, 60) }}m
                            </p>
                        @endif
                        @if ($overtimeItem->finalized_at)
                            <div class="mt-3 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-inset p-3 text-sm ">
                                <p class="font-medium">{{ __('Waktu final admin') }}</p>
                                <p class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                    {{ $overtimeItem->final_start_at?->copy()->setTimezone($overtimeItem->timezone)->format('d M Y · H:i T') ?? '—' }}
                                    – {{ $overtimeItem->final_end_at?->copy()->setTimezone($overtimeItem->timezone)->format('d M Y · H:i T') ?? '—' }}
                                </p>
                                <p class="mt-1 text-[var(--sanmal-text-muted)]">{{ __('Sumber') }}: {{ $overtimeItem->finalization_source }}</p>
                                @if ($overtimeItem->finalization_reason)
                                    <p class="mt-1 text-[var(--sanmal-text-muted)]">{{ __('Alasan final admin') }}: {{ $overtimeItem->finalization_reason }}</p>
                                @endif
                            </div>
                        @endif
                        @if ($this->openSession && $overtimeItem->id === $this->overtimeRequest?->id && $overtimeItem->start_record_id === null && $overtimeItem->scheduled_start_at->lte(now()) && $overtimeItem->state !== OvertimeState::NeedsReview)
                            <p class="mt-2 text-sm text-sanmal-warning-text ">{{ __('Waktu sejak jadwal mulai') }}: {{ intdiv(max(0, (int) $overtimeItem->scheduledStartLocal()->diffInSeconds(now($overtimeItem->timezone))), 3600) }}j {{ intdiv(max(0, (int) $overtimeItem->scheduledStartLocal()->diffInSeconds(now($overtimeItem->timezone))) % 3600, 60) }}m. {{ __('Segera konfirmasi lembur dengan foto.') }}</p>
                        @endif
                        <div class="mt-3 flex flex-nowrap items-center gap-2">
                            @if (in_array($overtimeItem->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true) && $overtimeItem->start_record_id === null)
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    color="red"
                                    size="sm"
                                    icon="x-circle"
                                    x-on:click="cancelOvertimeOpen = true"
                                >{{ __('Batalkan Lembur') }}</x-ui.button>
                            @endif
                            <a
                                href="{{ route('lembur.index') }}"
                                class="sanmal-link ml-auto inline-flex min-h-11 shrink-0 items-center gap-1 whitespace-nowrap rounded-[var(--sanmal-dialect-radius)] px-2 text-sm font-medium hover:bg-sanmal-surface-secondary"
                            >
                                {{ __('Lihat detail') }}
                                <flux:icon name="chevron-right" class="size-4" />
                            </a>
                        </div>
                        @if (in_array($overtimeItem->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true) && $overtimeItem->start_record_id === null)
                            <x-ui.modal
                                id="cancel-overtime-{{ $overtimeItem->id }}"
                                :title="__('Konfirmasi pembatalan lembur')"
                                model="cancelOvertimeOpen"
                                max-width="max-w-md"
                            >
                                <p class="text-sm text-[var(--sanmal-text-secondary)]">
                                    {{ __('Batalkan jadwal lembur ini?') }}
                                </p>
                                <x-slot:actions>
                                    <x-ui.button
                                        type="button"
                                        variant="outline"
                                        x-on:click="cancelOvertimeOpen = false"
                                    >{{ __('Kembali') }}</x-ui.button>
                                    <form method="POST" action="{{ route('lembur.cancel', $overtimeItem) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button type="submit" variant="primary" color="red">
                                            {{ __('Konfirmasi') }}
                                        </x-ui.button>
                                    </form>
                                </x-slot:actions>
                            </x-ui.modal>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[var(--sanmal-text-muted)]">{{ __('Belum ada pengajuan lembur untuk tanggal ini.') }}</p>
                @endforelse
                @if (
                    $selectedDate >= now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString()
                    && ! $this->overtimeForDate
                    && (! $this->openSession || ! $this->overtimeRequest)
                    && ($this->openSession || ! app(\App\Queries\Attendance\AttendanceSessionQuery::class)->hasClockInOnDate($this->employee, $selectedDate))
                )
                    <flux:modal.trigger name="request-overtime">
                        <button type="button" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-sanmal-link underline underline-offset-4 hover:text-sanmal-link-hover  ">
                            {{ __('Ajukan lembur') }} <span aria-hidden="true">↗</span>
                        </button>
                    </flux:modal.trigger>
                @endif
            </x-attendance.info-card>
        </div>

        {{-- Form absensi --}}
        <form id="attendance-form" wire:submit="confirm('{{ $this->mode }}')" class="flex flex-col gap-5 rounded-lg border border-sanmal-border bg-sanmal-surface-card p-5 sm:p-6 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark dark:shadow-none {{ $selectedDate !== now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() ? 'hidden' : '' }}">
            <div class="space-y-1">
                <flux:heading size="sm">
                    {{ match ($this->mode) {
                        'clock_in' => __('Mulai absensi'),
                        'clock_out' => __('Selesaikan sesi kerja'),
                        'overtime_start' => __('Konfirmasi mulai lembur'),
                        'overtime_locked' => __('Jadwal lembur belum dimulai'),
                        'clock_in_blocked' => __('Absensi hari ini sudah digunakan'),
                        default => __('Absensi'),
                    } }}
                </flux:heading>
                <flux:text class="text-sm">
                    {{ match ($this->mode) {
                        'clock_in' => __('Pilih lokasi kerja, ambil foto, lalu konfirmasi absensi masuk.'),
                        'clock_out' => __('Ambil foto dan konfirmasi untuk mengakhiri sesi kerja.'),
                        'overtime_start' => __('Ambil foto untuk mencatat konfirmasi mulai lembur.'),
                        'overtime_locked' => __('Konfirmasi lembur tersedia setelah waktu jadwal dimulai.'),
                        'clock_in_blocked' => __('Sesi absensi untuk tanggal ini sudah digunakan.'),
                        default => __('Ikuti langkah berikut untuk melanjutkan absensi.'),
                    } }}
                </flux:text>
            </div>

            @if ($this->mode === 'clock_in_blocked')
                <flux:callout variant="info" icon="lock-closed">
                    <flux:callout.heading>{{ __('Absensi hari ini sudah digunakan') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('Anda sudah melakukan Clock In pada tanggal ini. Sesi kedua tidak dapat dibuat setelah Clock Out.') }}
                    </flux:callout.text>
                </flux:callout>
            @elseif ($this->mode === 'overtime_locked')
                <flux:callout variant="warning" icon="lock-closed">
                    <flux:callout.heading>{{ __('Menunggu jadwal lembur') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('Konfirmasi Lembur tersedia setelah jadwal mulai:') }}
                        <strong>{{ $this->overtimeRequest->scheduledStartLocal()->format('d M Y, H:i') }}</strong>.
                        {{ __('Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.') }}
                    </flux:callout.text>
                </flux:callout>
            @elseif ($this->mode === 'clock_in')
                <x-ui.select name="workType" wire:model.live="workType" :label="__('Jenis lokasi kerja')">
                    <flux:select.option value="office">{{ __('Kantor') }}</flux:select.option>
                    <flux:select.option value="onsite">{{ __('Onsite (Proyek)') }}</flux:select.option>
                </x-ui.select>

                @if ($workType === 'office')
                    @if ($this->officeLocations->isEmpty())
                        <flux:text class="text-sanmal-danger-text">{{ __('Belum ada lokasi kantor aktif. Hubungi admin.') }}</flux:text>
                    @elseif ($this->officeLocations->count() === 1)
                        @php($office = $this->officeLocations->first())
                        <div class="space-y-1.5 rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                            <p>
                                <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Lokasi kantor') }}:</span>
                                <span class="text-[var(--sanmal-text-secondary)]">{{ $office->name }}</span>
                            </p>
                            @if ($office->address || $office->mapsUrl())
                                <div class="flex flex-wrap items-start gap-1.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">
                                    <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Alamat') }}:</span>
                                    <x-admin.location-map-link
                                        :address="$office->address"
                                        :google-maps-url="$office->google_maps_url"
                                        :latitude="$office->latitude"
                                        :longitude="$office->longitude"
                                        :maps-label="__('Buka di Google Maps')"
                                    />
                                </div>
                            @endif
                        </div>
                    @else
                        <x-ui.select name="locationId" wire:model.live="locationId" :label="__('Kantor')">
                            @foreach ($this->officeLocations as $office)
                                <flux:select.option value="{{ $office->id }}">{{ $office->name }}</flux:select.option>
                            @endforeach
                        </x-ui.select>
                        @if (($selectedOffice = $this->officeLocations->firstWhere('id', (int) $locationId)) && ($selectedOffice->address || $selectedOffice->mapsUrl()))
                            <div class="rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/60">
                                <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Alamat kantor') }}:</span>
                                <x-admin.location-map-link
                                    :address="$selectedOffice->address"
                                    :google-maps-url="$selectedOffice->google_maps_url"
                                    :latitude="$selectedOffice->latitude"
                                    :longitude="$selectedOffice->longitude"
                                    :maps-label="__('Buka di Google Maps')"
                                />
                            </div>
                        @endif
                    @endif
                @else
                    @if ($this->projects->isEmpty())
                        <flux:text class="text-sanmal-danger-text">{{ __('Belum ada proyek aktif yang tersedia untuk absensi. Hubungi admin.') }}</flux:text>
                    @else
                        <x-ui.select name="projectId" wire:model.live="projectId" :label="__('Proyek')">
                            @foreach ($this->projects as $project)
                                <flux:select.option value="{{ $project->id }}">
                                    {{ $project->code }} — {{ $project->name }} ({{ $project->client->name }})
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                        @if ($selectedProject = $this->projects->firstWhere('id', (int) $projectId))
                            @php($resolvedProjectLocation = $selectedProject->resolvedLocationData())
                            <div class="space-y-1.5 rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Client') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->client->name }}</span></p>
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Lokasi Site') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->location->name }}</span></p>
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Jenis layanan') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->project_type->label() }}</span></p>
                                @if ($resolvedProjectLocation['address'] || $resolvedProjectLocation['maps_url'])
                                    <div class="flex flex-wrap items-start gap-1.5 pt-0.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">
                                        <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Alamat Lokasi') }}:</span>
                                        <x-admin.location-map-link
                                            :address="$resolvedProjectLocation['address']"
                                            :google-maps-url="$resolvedProjectLocation['google_maps_url']"
                                            :latitude="$resolvedProjectLocation['latitude']"
                                            :longitude="$resolvedProjectLocation['longitude']"
                                            :maps-label="__('Buka di Google Maps')"
                                        />
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                 @endif
            @elseif ($this->mode === 'overtime_start')
                <flux:text>{{ __('Konfirmasi mulai lembur memerlukan foto dan lokasi terbaru. Sesi kerja utama tetap berjalan.') }}</flux:text>
            @endif

            @if (! in_array($this->mode, ['overtime_locked', 'clock_in_blocked'], true))
                <x-attendance.camera
                    :name="Auth::user()->name"
                    :event-label="$this->mode === 'overtime_start' ? 'Lembur' : ($this->mode === 'clock_in' ? 'Clock In' : 'Clock Out')"
                />

                <x-attendance.photo-preview :selfie="$selfie" />
            @endif

            @error('form') <flux:text class="text-sanmal-danger-text">{{ $message }}</flux:text> @enderror
            @error('workType') <flux:text class="text-sanmal-danger-text">{{ $message }}</flux:text> @enderror

            <div class="flex w-full items-center gap-2 pt-1" x-data="{ cameraStarting: false }" x-on:attendance-camera-starting.window="cameraStarting = $event.detail.starting === true">
                        @if ($this->mode === 'overtime_locked')
                            <x-ui.button type="button" variant="primary" class="min-h-14 min-w-0 flex-1 rounded-xl text-base font-semibold" disabled icon="lock-closed">
                                {{ __('Konfirmasi Lembur') }}
                            </x-ui.button>
                        @elseif ($this->mode === 'clock_in_blocked')
                            <x-ui.button type="button" variant="primary" class="min-h-14 min-w-0 flex-1 rounded-xl text-base font-semibold" disabled icon="lock-closed">
                                {{ __('Sesi hari ini sudah digunakan') }}
                            </x-ui.button>
                        @else
                            @if ($selfie)
                                <button
                                        type="submit"
                                        class="sanmal-press inline-flex min-h-14 min-w-0 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-5 text-base font-semibold shadow-lg transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-55 {{ $this->btnTheme }}"
                                        wire:loading.attr="disabled"
                                        wire:target="confirm,submit,selfie"
                                >
                                    {{ __('Lanjutkan') }}
                                </button>
                            @else
                                <button
                                        type="button"
                                        class="sanmal-press inline-flex min-h-14 min-w-0 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-5 text-base font-semibold shadow-lg transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-55 {{ $this->btnTheme }}"
                                        wire:loading.attr="disabled"
                                        wire:target="confirm,submit,selfie"
                                        x-bind:disabled="cameraStarting"
                                        x-bind:aria-busy="cameraStarting"
                                        x-on:click="$dispatch('attendance-camera-open')"
                                >
                                    <span x-show="! cameraStarting" x-cloak>
                                        {{ match ($this->mode) { 'clock_in' => __('Absen Masuk'), 'overtime_start' => __('Konfirmasi Lembur'), default => __('Absen Pulang') } }}
                                    </span>
                                    <span x-show="cameraStarting" x-cloak class="inline-flex items-center gap-2">
                                        <span
                                            aria-hidden="true"
                                            class="size-5 shrink-0 animate-spin rounded-full border-2 border-current border-r-transparent motion-reduce:hidden"
                                        ></span>
                                        {{ __('Menyiapkan kamera...') }}
                                    </span>
                                </button>
                            @endif
                        @endif
            </div>
        </form>

        {{-- Modal konfirmasi sebelum absensi dikirim --}}
        <flux:modal name="confirm-attendance" class="max-w-md">
            <div class="space-y-5 animate-in fade-in slide-in-from-top-2 duration-150">
                <div>
                    <flux:heading size="lg">
                        {{ match ($this->mode) { 'clock_in' => __('Konfirmasi Absen Masuk'), 'overtime_start' => __('Konfirmasi Lembur'), 'overtime_locked' => __('Konfirmasi Lembur'), default => __('Konfirmasi Absen Pulang') } }}
                    </flux:heading>
                    <flux:subheading>{{ __('Periksa data berikut sebelum mengirim absensi.') }}</flux:subheading>
                </div>

                <dl class="space-y-2 text-sm border-b border-sanmal-border pb-4">
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Jenis absensi') }}</dt>
                        <dd class="font-medium">{{ match ($this->mode) { 'clock_in' => __('Masuk'), 'overtime_start' => __('Mulai lembur'), 'overtime_locked' => __('Mulai lembur'), default => __('Pulang') } }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Lokasi kerja') }}</dt>
                        <dd class="font-medium">{{ $this->confirmWork ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Tempat / proyek') }}</dt>
                        <dd class="font-medium">{{ $this->confirmPlace ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Akurasi GPS') }}</dt>
                        <dd class="font-medium">
                            @if ($accuracy !== null) &plusmn;{{ round((float) $accuracy) }} m @else — @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Alamat') }}</dt>
                        <dd class="break-words font-medium">{{ filled($addressSnapshot ?? null) ? $addressSnapshot : __('Alamat belum tersedia untuk koordinat ini.') }}</dd>
                    </div>
                </dl>

                @if ($selfie && $selfie->isPreviewable())
                    <div class="space-y-1.5">
                        <flux:text class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Pratinjau Foto') }}</flux:text>
                        <img src="{{ $selfie->temporaryUrl() }}" alt="Pratinjau selfie" class="h-58 w-full max-w-xs rounded-xl object-contain border border-sanmal-border" />
                    </div>
                @endif

                <flux:text class="text-sm text-[var(--sanmal-text-muted)]">
                    {{ __('Waktu absensi dicatat otomatis oleh sistem saat Anda menekan tombol konfirmasi.') }}
                </flux:text>

                <div class="flex flex-row flex-nowrap items-center justify-end gap-2 pt-2">
                    <flux:modal.close>
                        <x-ui.button variant="outline" class="min-h-12 shrink-0 whitespace-nowrap">{{ __('Batal') }}</x-ui.button>
                    </flux:modal.close>

                    <x-ui.button
                        variant="primary"
                        wire:click="submit('{{ $this->mode }}')"
                        wire:loading.attr="disabled"
                        wire:target="submit"
                        class="min-h-12 shrink-0 whitespace-nowrap"
                    >
                        {{ match ($this->mode) { 'clock_in' => __('Ya, Absen Masuk'), 'overtime_start' => __('Ya, Konfirmasi Lembur'), default => __('Ya, Absen Pulang') } }}
                    </x-ui.button>
                </div>
            </div>
        </flux:modal>
        <flux:modal name="request-overtime" class="max-w-lg">
            <form wire:submit="requestOvertime" class="flex flex-col gap-5">
                <div>
                    <flux:heading size="lg">{{ __('Ajukan lembur') }}</flux:heading>
                    <flux:subheading>{{ __('Pengajuan dapat dibuat sebelum clock-in. Tentukan waktu mulai; alasan bersifat opsional. Waktu selesai dicatat dari clock-out aktual. Jika jadwal tiba sebelum admin menyetujui, Anda tetap harus mengambil foto konfirmasi lembur.') }}</flux:subheading>
                </div>
                <x-ui.input
                    name="overtimeStartAt"
                    wire:model="overtimeStartAt"
                    :label="__('Waktu mulai lembur')"
                    type="datetime-local"
                    required
                />
                <x-ui.textarea
                    name="overtimeReason"
                    wire:model="overtimeReason"
                    :label="__('Alasan lembur (opsional)')"
                    rows="3"
                    :placeholder="__('Jika diperlukan, jelaskan pekerjaan yang perlu diselesaikan...')"
                />
                @error('form') <flux:text class="text-sm text-sanmal-danger-text ">{{ $message }}</flux:text> @enderror
                <div class="flex justify-end gap-2">
                    <flux:modal.close><x-ui.button variant="ghost">{{ __('Batal') }}</x-ui.button></flux:modal.close>
                    <x-ui.button type="submit" variant="primary" class="min-h-12" wire:loading.attr="disabled" wire:target="requestOvertime">{{ __('Kirim pengajuan') }}</x-ui.button>
                </div>
            </form>
        </flux:modal>
    </x-ui.page>
</section>
