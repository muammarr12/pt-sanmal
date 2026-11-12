<?php

use App\Actions\ConfirmOvertimeStart;
use App\Actions\CreateOvertimeRequest;
use App\Actions\RecordAttendance;
use App\Enums\AttendanceType;
use App\Enums\OvertimeState;
use App\Enums\SelfieSource;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\OvertimeRequest;
use App\Services\AttendanceCalendarService;
use App\Services\DailyAttendanceStatusService;
use App\Support\AttendanceEvidence;
use Flux\Flux;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Json;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Absensi')] class extends Component
{
    use WithFileUploads;

    public string $workType = 'office';

    public $locationId = null;

    public $projectId = null;

    public $latitude = null;

    public $longitude = null;

    public $accuracy = null;

    public $addressSnapshot = null;

    public $capturedAt = null;

    public $selfie = null;

    public string $selfieSource = 'camera';

    public string $selectedDate = '';

    public string $todayDate = '';

    public string $calendarMonth = '';

    public bool $showMonthlyCalendar = false;

    public string $overtimeReason = '';

    public string $overtimeStartAt = '';

    public ?int $selectedOvertimeId = null;

    public function showOvertimeDetails(int $overtimeId): void
    {
        abort_unless($this->selectedDateOvertimeRequests->contains('id', $overtimeId), 404);

        $this->selectedOvertimeId = $overtimeId;
        Flux::modal('overtime-details')->show();
    }

    public function mount(): void
    {
        $user = Auth::user();

        // Superadmin (tanpa profil pegawai) dan akun nonaktif tidak boleh absen.
        abort_unless($user->is_active && $user->employee, 403);

        $this->todayDate = now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString();
        $this->selectedDate = $this->todayDate;
        $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        $this->locationId = $this->officeLocations->first()?->id;
        $this->projectId = $this->projects->first()?->id;
    }

    public function hydrate(): void
    {
        $this->todayDate = now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString();
    }

    #[Computed]
    public function employee()
    {
        return Auth::user()->employee;
    }

    #[Computed]
    public function openSession(): ?AttendanceRecord
    {
        return RecordAttendance::openSession($this->employee);
    }

    #[Computed]
    public function hasClockInToday(): bool
    {
        return RecordAttendance::hasClockInOnDate(
            $this->employee,
            now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString(),
        );
    }

    #[Computed]
    public function officeLocations()
    {
        return RecordAttendance::officeLocations()->get();
    }

    #[Computed]
    public function projects()
    {
        return RecordAttendance::availableForAttendance()->get();
    }

    #[Computed]
    public function overtimeRequest(): ?OvertimeRequest
    {
        $session = $this->openSession;

        if (! $session) {
            return null;
        }

        return $this->employee->overtimeRequests()
            ->where('clock_in_record_id', $session->id)
            ->latest('scheduled_start_at')
            ->first();
    }

    #[Computed]
    public function weekDays(): array
    {
        $today = now(RecordAttendance::DEFAULT_TIMEZONE)->startOfDay();
        $start = Carbon::parse($this->selectedDate ?: $today->toDateString())->startOfWeek(Carbon::MONDAY);

        return collect(range(0, 6))->map(fn (int $offset) => [
            'date' => $start->copy()->addDays($offset)->toDateString(),
            'label' => $start->copy()->addDays($offset)->locale('id')->translatedFormat('D'),
            'day' => $start->copy()->addDays($offset)->format('j'),
            'today' => $start->copy()->addDays($offset)->isSameDay($today),
        ])->all();
    }

    private function attendanceIndicatorsForRange(string $startDate, string $endDate): array
    {
        return app(AttendanceCalendarService::class)->indicatorsForRange(
            $this->employee,
            $startDate,
            $endDate,
        );
    }

    private function parseStrictCalendarValue(string $value, string $format): ?Carbon
    {
        try {
            $date = Carbon::createFromFormat('!'.$format, $value, RecordAttendance::DEFAULT_TIMEZONE);
        } catch (\InvalidArgumentException|\ValueError) {
            return null;
        }

        $errors = Carbon::getLastErrors();

        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format($format) !== $value
        ) {
            return null;
        }

        return $date;
    }

    #[Json]
    public function calendarIndicatorsForMonth(string $month): array
    {
        $monthDate = $this->parseStrictCalendarValue($month, 'Y-m');
        abort_unless($monthDate !== null, 422);

        $start = $monthDate->copy()
            ->startOfMonth()
            ->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addDays(41);

        return $this->attendanceIndicatorsForRange(
            $start->toDateString(),
            $end->toDateString(),
        );
    }

    #[Computed]
    public function weekCalendarDays(): array
    {
        $days = $this->weekDays;
        $indicators = $this->attendanceIndicatorsForRange($days[0]['date'], $days[6]['date']);

        return collect($days)->map(fn (array $day) => [
            ...$day,
            'indicator' => $indicators[$day['date']] ?? null,
        ])->all();
    }

    #[Computed]
    public function monthDays(): array
    {
        $month = Carbon::parse($this->calendarMonth ?: $this->selectedDate)->startOfMonth();
        $start = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->addDays(41);
        $indicators = $this->attendanceIndicatorsForRange($start->toDateString(), $end->toDateString());

        return collect(range(0, 41))->map(function (int $offset) use ($start, $month, $indicators): array {
            $date = $start->copy()->addDays($offset);

            return [
                'date' => $date->toDateString(),
                'day' => $date->format('j'),
                'inMonth' => $date->month === $month->month,
                'today' => $date->isSameDay(now(RecordAttendance::DEFAULT_TIMEZONE)),
                'indicator' => $indicators[$date->toDateString()] ?? null,
            ];
        })->all();
    }

    public function openMonthlyCalendar(): void
    {
        $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        $this->showMonthlyCalendar = true;
        unset($this->monthDays);
    }

    public function closeMonthlyCalendar(): void
    {
        $this->showMonthlyCalendar = false;
    }

    public function shiftCalendarMonth(int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);

        $this->calendarMonth = Carbon::parse($this->calendarMonth)
            ->startOfMonth()
            ->addMonths($direction)
            ->toDateString();

        unset($this->monthDays);
    }

    public function selectCalendarDate(string $date): void
    {
        $selectedDate = $this->parseStrictCalendarValue($date, 'Y-m-d');
        abort_unless($selectedDate !== null, 422);

        $this->selectedDate = $selectedDate->toDateString();
        $this->calendarMonth = $selectedDate->copy()->startOfMonth()->toDateString();
        $this->showMonthlyCalendar = false;

        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function selectDate(string $date): void
    {
        $selectedDate = $this->parseStrictCalendarValue($date, 'Y-m-d');
        abort_unless(
            $selectedDate !== null
                && collect($this->weekDays)->contains(fn ($day) => $day['date'] === $date),
            422,
        );

        $this->selectedDate = $date;
        $this->calendarMonth = Carbon::parse($date)->startOfMonth()->toDateString();
        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function shiftWeek(int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);
        $current = Carbon::parse($this->selectedDate ?: now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString());
        $nextWeekStart = $current->copy()->addWeeks($direction)->startOfWeek(Carbon::MONDAY);

        $this->selectedDate = $nextWeekStart->toDateString();
        $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function requestOvertime(): void
    {
        $validated = $this->validate([
            'overtimeReason' => ['nullable', 'string', 'max:2000'],
            'overtimeStartAt' => ['required', 'date_format:Y-m-d\\TH:i'],
        ]);

        try {
            app(CreateOvertimeRequest::class)->handle(
                employee: $this->employee,
                reason: $validated['overtimeReason'] ?: null,
                scheduledStartLocal: $validated['overtimeStartAt'],
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $componentField = $field === 'scheduled_start_at' ? 'overtimeStartAt' : $field;

                foreach ($messages as $message) {
                    $this->addError($componentField, $message);
                }
            }

            return;
        }

        $this->reset('overtimeReason', 'overtimeStartAt');
        unset($this->overtimeRequest, $this->selectedDateOvertimeRequests);
        Flux::modal('request-overtime')->close();
        Flux::toast(variant: 'success', text: 'Pengajuan lembur berhasil disimpan.');
    }

    #[Computed]
    public function selectedDateOvertimeRequests()
    {
        $dayStart = Carbon::createFromFormat('!Y-m-d', $this->selectedDate, RecordAttendance::DEFAULT_TIMEZONE)->utc();
        $dayEnd = $dayStart->copy()->addDay();

        return $this->employee->overtimeRequests()
            ->where(function ($query) use ($dayStart, $dayEnd): void {
                $query->whereDate('session_date', $this->selectedDate)
                    ->orWhere(function ($legacy) use ($dayStart, $dayEnd): void {
                        $legacy->whereNull('session_date')
                            ->where('scheduled_start_at', '>=', $dayStart)
                            ->where('scheduled_start_at', '<', $dayEnd);
                    });
            })
            ->with(['startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->orderBy('scheduled_start_at')
            ->orderBy('id')
            ->get();
    }

    #[Computed]
    public function history()
    {
        $events = app(DailyAttendanceStatusService::class)
            ->forEmployeeDate($this->employee, $this->selectedDate)['events'];

        $events->each(fn (AttendanceRecord $record) => $record->load(['location', 'project', 'approvedCorrection']));

        return $events->take(50);
    }

    public function retakeSelfie(): void
    {
        $this->reset('selfie', 'selfieSource', 'latitude', 'longitude', 'accuracy', 'addressSnapshot', 'capturedAt');
        $this->resetErrorBag();
    }

    private function attendanceType(string $type): AttendanceType
    {
        $attendanceType = AttendanceType::tryFrom($type);
        abort_if($attendanceType === null, 422);

        return $attendanceType;
    }

    private function validateInput(AttendanceType $type): void
    {
        $rules = [
            ...AttendanceEvidence::rules([
                'latitude' => 'latitude', 'longitude' => 'longitude', 'accuracy' => 'accuracy',
                'address' => 'addressSnapshot', 'selfie' => 'selfie',
            ]),
            'selfieSource' => ['required', Rule::enum(SelfieSource::class)],
            'capturedAt' => ['nullable', 'date'],
        ];

        if ($type === AttendanceType::ClockIn) {
            $rules['workType'] = ['required', Rule::enum(WorkType::class)];
        }

        $this->validate($rules, [
            ...AttendanceEvidence::messages('accuracy', 'selfie'),
            'selfie.required' => 'Foto belum diambil.',
        ]);
    }

    /** Langkah 1: validasi dulu, lalu minta konfirmasi lewat modal. */
    public function confirm(string $type): void
    {
        $this->validateInput($this->attendanceType($type));

        Flux::modal('confirm-attendance')->show();
    }

    /**
     * Langkah 2: dijalankan setelah pegawai menekan "Ya" di modal.
     * Modal hanya kenyamanan; validasi dan aturan absensi tetap ditegakkan di server.
     */
    public function submit(string $type): void
    {
        $attendanceType = $this->attendanceType($type);

        try {
            $this->validateInput($attendanceType);

            if ($attendanceType === AttendanceType::OvertimeStart) {
                $overtime = $this->overtimeRequest;
                abort_unless($overtime, 422, 'Tidak ada pengajuan lembur aktif.');

                app(ConfirmOvertimeStart::class)->handle(
                    employee: $this->employee,
                    overtime: $overtime,
                    latitude: $this->latitude !== null ? (float) $this->latitude : null,
                    longitude: $this->longitude !== null ? (float) $this->longitude : null,
                    accuracy: $this->accuracy !== null ? (float) $this->accuracy : null,
                    addressSnapshot: $this->addressSnapshot,
                    selfie: $this->selfie,
                    selfieSource: SelfieSource::from($this->selfieSource),
                    capturedAt: $this->capturedAt ? Carbon::parse($this->capturedAt)->utc() : null,
                );
            } else {
                app(RecordAttendance::class)->handle(
                    employee: $this->employee,
                    type: $attendanceType,
                    workType: WorkType::tryFrom($this->workType),
                    locationId: $this->locationId,
                    projectId: $this->projectId,
                    latitude: $this->latitude !== null ? (float) $this->latitude : null,
                    longitude: $this->longitude !== null ? (float) $this->longitude : null,
                    accuracy: $this->accuracy !== null ? (float) $this->accuracy : null,
                    addressSnapshot: $this->addressSnapshot,
                    selfie: $this->selfie,
                    selfieSource: SelfieSource::from($this->selfieSource),
                    capturedAt: $this->capturedAt ? Carbon::parse($this->capturedAt)->utc() : null,
                );
            }
        } catch (ValidationException $e) {
            // Tutup modal supaya pesan error terlihat di formulir.
            Flux::modal('confirm-attendance')->close();

            throw $e;
        }

        $this->reset('latitude', 'longitude', 'accuracy', 'addressSnapshot', 'capturedAt', 'selfie', 'selfieSource');
        unset($this->openSession, $this->history, $this->overtimeRequest, $this->selectedDateOvertimeRequests, $this->hasClockInToday);

        if ($attendanceType !== AttendanceType::OvertimeStart) {
            $this->dispatch('attendance-recorded');
        }

        Flux::modal('confirm-attendance')->close();

        Flux::toast(
            variant: 'success',
            text: match ($attendanceType) {
                AttendanceType::ClockIn => 'Absensi masuk tercatat.', AttendanceType::OvertimeStart => 'Foto mulai lembur berhasil dikonfirmasi.', default => 'Absensi pulang tercatat.'
            },
        );
    }
}; ?>

<section class="w-full" wire:poll.30s>
    <x-ui.page gap="4" class="md:max-w-5xl">
        @php
            $attendanceUser = $this->employee->user;
            $employeeDescription = implode(' · ', [
                $this->employee->employee_number ?: __('Kode pegawai belum diatur'),
                $this->employee->title?->name ?? __('Jabatan belum diatur'),
            ]);
        @endphp
        <x-employee.identity-header
            :name="$attendanceUser->name"
            :initials="$attendanceUser->initials()"
            :src="$attendanceUser->profilePhotoUrl()"
            :greeting="__('Selamat datang,')"
            :description="$employeeDescription"
            avatar-size="lg"
        >
        </x-employee.identity-header>

        @php
            $session = $this->openSession;
            $sessionOvertime = $this->overtimeRequest;
            $waitingForOvertimeStart = $sessionOvertime
                && in_array($sessionOvertime->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
                && $sessionOvertime->start_record_id === null;
            $mode = $session
                ? ($waitingForOvertimeStart
                    ? ($sessionOvertime->scheduled_start_at->isFuture() ? 'overtime_locked' : 'overtime_start')
                    : 'clock_out')
                : ($this->hasClockInToday ? 'clock_in_blocked' : 'clock_in');
        @endphp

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
        @php
            $clockInRecord = $this->history->firstWhere('type', AttendanceType::ClockIn);
            $clockOutRecord = $this->history->where('type', AttendanceType::ClockOut)->last();
            $multipleDailySessions = $this->history->where('type', AttendanceType::ClockIn)->count() > 1
                || $this->history->where('type', AttendanceType::ClockOut)->count() > 1;
            $clockInForDisplay = $clockInRecord
                ?? ($selectedDate === now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() ? $session : null);
            $workedMinutes = $multipleDailySessions
                ? null
                : (($clockInForDisplay && $clockOutRecord)
                    ? max(0, (int) $clockInForDisplay->effectiveRecordedAt()->diffInMinutes($clockOutRecord->effectiveRecordedAt()))
                    : (($selectedDate === now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() && $session)
                        ? max(0, (int) $session->recorded_at->diffInMinutes(now(RecordAttendance::DEFAULT_TIMEZONE)))
                        : null));
            $attendanceStatus = $multipleDailySessions
                ? __('Perlu ditinjau')
                : ($clockInForDisplay ? __('Hadir') : __('Belum absen'));
            $attendanceStatusColor = $multipleDailySessions ? 'amber' : ($clockInForDisplay ? 'green' : 'zinc');
            $attendancePlace = $clockInForDisplay?->project?->name
                ?? $clockInForDisplay?->location?->name
                ?? $session?->project?->name
                ?? $session?->location?->name;
            $attendanceAddress = $clockInForDisplay?->address_snapshot
                ?? $this->history->first()?->address_snapshot
                ?? ($selectedDate === now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() ? $session?->address_snapshot : null);
            $overtimeRequestsForDate = $this->selectedDateOvertimeRequests;
            $overtimeForDate = $overtimeRequestsForDate->last();
            $latestOvertimeForHeader = $overtimeRequestsForDate->sortByDesc('created_at')->first();
            $overtimeStatus = $latestOvertimeForHeader?->state->label() ?? __('Tidak mengajukan');
            $overtimeStatusColor = $latestOvertimeForHeader?->state->badgeColor() ?? 'zinc';
            $overtimeHeaderStateLabel = $latestOvertimeForHeader
                ? match ($latestOvertimeForHeader->state) {
                    OvertimeState::Scheduled => __('Terjadwal'),
                    OvertimeState::AwaitingPhoto => __('Menunggu foto'),
                    OvertimeState::InProgress => __('Lembur berjalan'),
                    OvertimeState::Completed => __('Selesai'),
                    OvertimeState::Cancelled => __('Dibatalkan'),
                    OvertimeState::NeedsReview => __('Perlu ditinjau'),
                }
                : null;
        @endphp

        {{-- Ringkasan jam --}}
        <x-attendance.time-summary
            :clock-in-time="$clockInForDisplay?->effectiveRecordedAtLocal()->format('H:i')"
            :clock-out-time="$clockOutRecord?->effectiveRecordedAtLocal()->format('H:i')"
            :worked-minutes="$workedMinutes"
        />

        <div class="grid grid-cols-1 items-stretch gap-3 sm:grid-cols-2">
            <x-attendance.info-card class="min-w-0 flex-1 basis-64"
                :title="__('Status kehadiran')"
                :status="$attendanceStatus"
                :status-color="$attendanceStatusColor"
            >
                <p>{{ Carbon::parse($selectedDate)->translatedFormat('d M Y') }}</p>
                @if ($attendancePlace)
                    <p class="mt-1 text-sm text-[var(--sanmal-text-muted)]">{{ $attendancePlace }}</p>
                @else
                    <p class="mt-1 text-sm text-[var(--sanmal-text-muted)]">{{ __('Lokasi belum tercatat') }}</p>
                @endif
                @if ($attendanceAddress)
                    <p class="mt-1 break-words text-sm text-[var(--sanmal-text-muted)]">{{ $attendanceAddress }}</p>
                @endif
                @if ($clockInForDisplay)
                    <dl class="mt-3 space-y-3 text-sm">
                        <div class="flex flex-col gap-1">
                            <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Masuk') }}</dt>
                            <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                {{ $clockInForDisplay->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}
                            </dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="font-medium text-[var(--sanmal-text-secondary)]">{{ __('Pulang') }}</dt>
                            <dd class="font-semibold tabular-nums text-[var(--sanmal-text-primary)]">
                                {{ $clockOutRecord?->effectiveRecordedAtLocal()->format('d M Y · H:i T') ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                @endif
            </x-attendance.info-card>

            <x-attendance.info-card class="min-w-0 flex-1 basis-64"
                :title="__('Lembur')"
                :status="$overtimeStatus"
                :status-color="$overtimeStatusColor"
            >
                <x-slot:header>
                    <div class="flex w-full min-w-0 items-center gap-1.5">
                        <flux:text class="shrink-0 text-sm">{{ __('Lembur') }}</flux:text>
                        @if ($latestOvertimeForHeader)
                            <div class="ml-auto flex shrink-0 items-center gap-1">
                                <x-ui.badge
                                    :color="$latestOvertimeForHeader->state->badgeColor()"
                                    class="shrink-0 whitespace-nowrap px-1 py-0.5 text-[10px] leading-3 md:px-2 md:text-xs md:leading-4"
                                >{{ $overtimeHeaderStateLabel }}</x-ui.badge>
                                <x-ui.badge
                                    :color="$latestOvertimeForHeader->approval_status->badgeColor()"
                                    class="shrink-0 whitespace-nowrap px-1 py-0.5 text-[10px] leading-3 md:px-2 md:text-xs md:leading-4"
                                >{{ $latestOvertimeForHeader->approval_status->label() }}</x-ui.badge>
                            </div>
                        @endif
                    </div>
                </x-slot:header>
                @if ($overtimeRequestsForDate->count() > 1)
                    <p class="mb-3 text-sm text-sanmal-warning-text ">
                        {{ __('Ditemukan :count pengajuan lembur pada sesi ini. Seluruh riwayat ditampilkan.', ['count' => $overtimeRequestsForDate->count()]) }}
                    </p>
                @endif
                @forelse ($overtimeRequestsForDate as $overtimeItem)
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
                        @if ($session && $overtimeItem->id === $sessionOvertime?->id && $overtimeItem->isInProgress() && ! $overtimeItem->clockOutRecord)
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
                        @if ($session && $overtimeItem->id === $sessionOvertime?->id && $overtimeItem->start_record_id === null && $overtimeItem->scheduled_start_at->lte(now()) && $overtimeItem->state !== OvertimeState::NeedsReview)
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
                            <button
                                type="button"
                                wire:click="showOvertimeDetails({{ $overtimeItem->id }})"
                                class="ml-auto inline-flex min-h-11 shrink-0 items-center gap-1 whitespace-nowrap rounded-[var(--sanmal-dialect-radius)] px-2 text-sm font-medium text-sanmal-link hover:bg-sanmal-surface-secondary"
                            >
                                {{ __('Lihat detail') }}
                            </button>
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
                                    <form method="POST" action="{{ route('overtime-requests.cancel', $overtimeItem) }}">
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
                    && ! $overtimeForDate
                    && (! $session || ! $this->overtimeRequest)
                    && ($session || ! RecordAttendance::hasClockInOnDate($this->employee, $selectedDate))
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
        <form id="attendance-form" wire:submit="confirm('{{ $mode }}')" class="flex flex-col gap-5 rounded-2xl bg-sanmal-surface-card p-5 sm:p-6 shadow-[0_2px_14px_-3px_rgba(14,59,107,0.07),0_1px_3px_rgba(0,0,0,0.04)] dark:bg-sanmal-surface-card-dark dark:shadow-[0_2px_14px_-3px_rgba(0,0,0,0.3),0_1px_3px_rgba(0,0,0,0.15)] {{ $selectedDate !== now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() ? 'hidden' : '' }}">
            <div class="space-y-1">
                <flux:heading size="sm">
                    {{ match ($mode) {
                        'clock_in' => __('Mulai absensi'),
                        'clock_out' => __('Selesaikan sesi kerja'),
                        'overtime_start' => __('Konfirmasi mulai lembur'),
                        'overtime_locked' => __('Jadwal lembur belum dimulai'),
                        'clock_in_blocked' => __('Absensi hari ini sudah digunakan'),
                        default => __('Absensi'),
                    } }}
                </flux:heading>
                <flux:text class="text-sm">
                    {{ match ($mode) {
                        'clock_in' => __('Pilih lokasi kerja, ambil foto, lalu konfirmasi absensi masuk.'),
                        'clock_out' => __('Ambil foto dan konfirmasi untuk mengakhiri sesi kerja.'),
                        'overtime_start' => __('Ambil foto untuk mencatat konfirmasi mulai lembur.'),
                        'overtime_locked' => __('Konfirmasi lembur tersedia setelah waktu jadwal dimulai.'),
                        'clock_in_blocked' => __('Sesi absensi untuk tanggal ini sudah digunakan.'),
                        default => __('Ikuti langkah berikut untuk melanjutkan absensi.'),
                    } }}
                </flux:text>
            </div>

            @if ($mode === 'clock_in_blocked')
                <flux:callout variant="info" icon="lock-closed">
                    <flux:callout.heading>{{ __('Absensi hari ini sudah digunakan') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('Anda sudah melakukan Clock In pada tanggal ini. Sesi kedua tidak dapat dibuat setelah Clock Out.') }}
                    </flux:callout.text>
                </flux:callout>
            @elseif ($mode === 'overtime_locked')
                <flux:callout variant="warning" icon="lock-closed">
                    <flux:callout.heading>{{ __('Menunggu jadwal lembur') }}</flux:callout.heading>
                    <flux:callout.text>
                        {{ __('Konfirmasi Lembur tersedia setelah jadwal mulai:') }}
                        <strong>{{ $sessionOvertime->scheduledStartLocal()->format('d M Y, H:i') }}</strong>.
                        {{ __('Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.') }}
                    </flux:callout.text>
                </flux:callout>
            @elseif ($mode === 'clock_in')
                <x-ui.select name="workType" wire:model.live="workType" :label="__('Jenis lokasi kerja')">
                    <flux:select.option value="office">{{ __('Kantor') }}</flux:select.option>
                    <flux:select.option value="onsite">{{ __('Onsite (Proyek)') }}</flux:select.option>
                </x-ui.select>

                @if ($workType === 'office')
                    @if ($this->officeLocations->isEmpty())
                        <flux:text class="text-sanmal-danger-text">{{ __('Belum ada lokasi kantor aktif. Hubungi admin.') }}</flux:text>
                    @elseif ($this->officeLocations->count() === 1)
                        <div class="rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                            <span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Lokasi kantor') }}:</span>
                            <span class="text-[var(--sanmal-text-secondary)]">{{ $this->officeLocations->first()->name }}</span>
                        </div>
                    @else
                        <x-ui.select name="locationId" wire:model="locationId" :label="__('Kantor')">
                            @foreach ($this->officeLocations as $office)
                                <flux:select.option value="{{ $office->id }}">{{ $office->name }}</flux:select.option>
                            @endforeach
                        </x-ui.select>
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
                            <div class="space-y-1.5 rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60">
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Client') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->client->name }}</span></p>
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Lokasi Site') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->location->name }}</span></p>
                                <p><span class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Jenis layanan') }}:</span> <span class="text-[var(--sanmal-text-secondary)]">{{ $selectedProject->project_type->label() }}</span></p>
                            </div>
                        @endif
                    @endif
                 @endif
            @elseif ($mode === 'overtime_start')
                <flux:text>{{ __('Konfirmasi mulai lembur memerlukan foto dan lokasi terbaru. Sesi kerja utama tetap berjalan.') }}</flux:text>
            @endif

            @if (! in_array($mode, ['overtime_locked', 'clock_in_blocked'], true))
                <x-attendance.camera
                    :name="Auth::user()->name"
                    :event-label="$mode === 'overtime_start' ? 'Lembur' : ($mode === 'clock_in' ? 'Clock In' : 'Clock Out')"
                />

                <x-attendance.photo-preview :selfie="$selfie" />
            @endif

            @error('form') <flux:text class="text-sanmal-danger-text">{{ $message }}</flux:text> @enderror
            @error('workType') <flux:text class="text-sanmal-danger-text">{{ $message }}</flux:text> @enderror

            <div class="flex w-full items-center gap-2 pt-1">
                        @if ($mode === 'overtime_locked')
                            <x-ui.button type="button" variant="primary" class="min-h-14 min-w-0 flex-1 rounded-xl text-base font-semibold" disabled icon="lock-closed">
                                {{ __('Konfirmasi Lembur') }}
                            </x-ui.button>
                        @elseif ($mode === 'clock_in_blocked')
                            <x-ui.button type="button" variant="primary" class="min-h-14 min-w-0 flex-1 rounded-xl text-base font-semibold" disabled icon="lock-closed">
                                {{ __('Sesi hari ini sudah digunakan') }}
                            </x-ui.button>
                        @else
                            @php
                                $btnTheme = match ($mode) {
                                    'clock_in' => 'bg-sanmal-success hover:brightness-95 active:brightness-90 text-white shadow-sanmal-success/20',
                                    'overtime_start' => 'bg-sanmal-warning hover:brightness-95 active:brightness-90 text-white font-bold shadow-sanmal-warning/20',
                                    default => 'bg-sanmal-danger hover:brightness-95 active:brightness-90 text-white shadow-sanmal-danger/20',
                                };
                            @endphp
                            @if ($selfie)
                                <button
                                    type="submit"
                                    class="sanmal-press inline-flex min-h-14 min-w-0 flex-1 items-center justify-center gap-2 rounded-xl px-5 text-base font-semibold shadow-lg transition-all duration-150 {{ $btnTheme }}"
                                    wire:loading.attr="disabled"
                                    wire:target="confirm,submit,selfie"
                                >
                                    {{ __('Lanjutkan') }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    x-data="{ cameraStarting: false }"
                                    x-on:attendance-camera-starting.window="cameraStarting = $event.detail.starting === true"
                                    x-bind:disabled="cameraStarting"
                                    x-bind:aria-busy="cameraStarting"
                                    class="sanmal-press inline-flex min-h-14 min-w-0 flex-1 items-center justify-center gap-2 rounded-xl px-5 text-base font-semibold shadow-lg transition-all duration-150 {{ $btnTheme }}"
                                    x-on:click="$dispatch('attendance-camera-open')"
                                >
                                    <span x-show="! cameraStarting" x-cloak>
                                        {{ match ($mode) { 'clock_in' => __('Absen Masuk'), 'overtime_start' => __('Konfirmasi Lembur'), default => __('Absen Pulang') } }}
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
        @php
            $confirmWork = $session
                ? $session->work_type->label()
                : \App\Enums\WorkType::tryFrom($workType)?->label();

            $confirmPlace = match (true) {
                (bool) $session => $session->project?->name ?? $session->location?->name,
                $workType === 'onsite' => $this->projects->firstWhere('id', (int) $projectId)?->name,
                default => $this->officeLocations->firstWhere('id', (int) $locationId)?->name,
            };
        @endphp
        <flux:modal name="confirm-attendance" class="max-w-md">
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">
                        {{ match ($mode) { 'clock_in' => __('Konfirmasi Absen Masuk'), 'overtime_start' => __('Konfirmasi Lembur'), 'overtime_locked' => __('Konfirmasi Lembur'), default => __('Konfirmasi Absen Pulang') } }}
                    </flux:heading>
                    <flux:subheading>{{ __('Periksa data berikut sebelum mengirim absensi.') }}</flux:subheading>
                </div>

                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Jenis absensi') }}</dt>
                        <dd class="font-medium">{{ match ($mode) { 'clock_in' => __('Masuk'), 'overtime_start' => __('Mulai lembur'), 'overtime_locked' => __('Mulai lembur'), default => __('Pulang') } }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Lokasi kerja') }}</dt>
                        <dd class="font-medium">{{ $confirmWork ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Tempat / proyek') }}</dt>
                        <dd class="text-right font-medium">{{ $confirmPlace ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Akurasi GPS') }}</dt>
                        <dd class="font-medium">
                            @if ($accuracy !== null) &plusmn;{{ round((float) $accuracy) }} m @else — @endif
                        </dd>
                    </div>
                    <div class="grid gap-1 border-t border-sanmal-border pt-2 ">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Alamat pada watermark dan bukti yang akan disimpan') }}</dt>
                        <dd class="break-words font-medium">{{ filled($addressSnapshot ?? null) ? $addressSnapshot : __('Alamat belum tersedia untuk koordinat ini.') }}</dd>
                        <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Alamat yang ditampilkan di sini adalah snapshot yang sama dengan yang dikirim bersama foto.') }}</p>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-[var(--sanmal-text-muted)]">{{ __('Sumber foto') }}</dt>
                        <dd class="font-medium">{{ $selfieSource === 'upload' ? __('Unggah manual') : __('Kamera') }}</dd>
                    </div>
                </dl>

                @if ($selfie && $selfie->isPreviewable())
                    <img src="{{ $selfie->temporaryUrl() }}" alt="Pratinjau selfie" class="h-32 w-32 rounded-[var(--sanmal-dialect-radius)] object-cover" />
                @endif

                <flux:text class="text-sm">
                    {{ __('Waktu absensi dicatat otomatis oleh sistem saat Anda menekan tombol konfirmasi.') }}
                </flux:text>

                <div class="flex justify-end gap-2">
                    <flux:modal.close>
                        <x-ui.button variant="outline">{{ __('Batal') }}</x-ui.button>
                    </flux:modal.close>

                    <x-ui.button
                        variant="primary"
                        wire:click="submit('{{ $mode }}')"
                        wire:loading.attr="disabled"
                        wire:target="submit"
                        class="min-h-12"
                    >
                        {{ match ($mode) { 'clock_in' => __('Ya, Absen Masuk'), 'overtime_start' => __('Ya, Konfirmasi Lembur'), default => __('Ya, Absen Pulang') } }}
                    </x-ui.button>
                </div>
            </div>
        </flux:modal>
        @php
            $selectedOvertime = $overtimeRequestsForDate->firstWhere('id', $selectedOvertimeId);
        @endphp
        <flux:modal name="overtime-details" class="max-w-lg">
            @if ($selectedOvertime)
                <div class="space-y-4">
                    <div>
                        <flux:heading size="lg">{{ __('Detail lembur') }}</flux:heading>
                        <flux:subheading>{{ __('Rincian pengajuan pada :date', ['date' => $selectedOvertime->scheduledStartLocal()->translatedFormat('d M Y')]) }}</flux:subheading>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge :color="$selectedOvertime->state->badgeColor()">{{ $selectedOvertime->state->label() }}</x-ui.badge>
                        <x-ui.badge :color="$selectedOvertime->approval_status->badgeColor()">{{ $selectedOvertime->approval_status->label() }}</x-ui.badge>
                    </div>
                    <dl class="grid gap-3 rounded-[var(--sanmal-dialect-radius-lg)] bg-sanmal-surface-inset p-4 text-sm ">
                        <div>
                            <dt class="text-[var(--sanmal-text-muted)]">{{ __('Mulai terjadwal') }}</dt>
                            <dd class="mt-1 font-medium">{{ $selectedOvertime->scheduledStartLocal()->format('d M Y, H:i T') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[var(--sanmal-text-muted)]">{{ __('Mulai aktual') }}</dt>
                            <dd class="mt-1 font-medium">{{ $selectedOvertime->startRecord?->effectiveRecordedAtLocal()->format('d M Y, H:i T') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[var(--sanmal-text-muted)]">{{ __('Selesai aktual') }}</dt>
                            <dd class="mt-1 font-medium">{{ $selectedOvertime->clockOutRecord?->effectiveRecordedAtLocal()->format('d M Y, H:i T') ?? '—' }}</dd>
                        </div>
                        @if ($selectedOvertime->reason)
                            <div>
                                <dt class="text-[var(--sanmal-text-muted)]">{{ __('Alasan') }}</dt>
                                <dd class="mt-1 whitespace-pre-line">{{ $selectedOvertime->reason }}</dd>
                            </div>
                        @endif
                        @if ($selectedOvertime->decision_note)
                            <div>
                                <dt class="text-[var(--sanmal-text-muted)]">{{ __('Catatan admin') }}</dt>
                                <dd class="mt-1 whitespace-pre-line">{{ $selectedOvertime->decision_note }}</dd>
                            </div>
                        @endif
                        @if ($selectedOvertime->finalized_at)
                            <div>
                                <dt class="text-[var(--sanmal-text-muted)]">{{ __('Waktu final admin') }}</dt>
                                <dd class="mt-1 font-medium">
                                    {{ $selectedOvertime->final_start_at?->copy()->setTimezone($selectedOvertime->timezone)->format('d M Y, H:i') ?? '—' }}
                                    – {{ $selectedOvertime->final_end_at?->copy()->setTimezone($selectedOvertime->timezone)->format('d M Y, H:i') ?? '—' }}
                                </dd>
                                <dd class="mt-1 text-[var(--sanmal-text-muted)]">{{ __('Sumber') }}: {{ $selectedOvertime->finalization_source }}</dd>
                                @if ($selectedOvertime->finalization_reason)
                                    <dd class="mt-1 whitespace-pre-line text-[var(--sanmal-text-muted)]">{{ $selectedOvertime->finalization_reason }}</dd>
                                @endif
                            </div>
                        @endif
                    </dl>
                    <div class="flex justify-end">
                        <flux:modal.close>
                            <x-ui.button variant="primary">{{ __('Tutup') }}</x-ui.button>
                        </flux:modal.close>
                    </div>
                </div>
            @endif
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
