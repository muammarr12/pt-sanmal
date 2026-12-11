<?php

namespace App\Livewire\Employee;

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Overtime\CancelOvertimeRequest;
use App\Actions\Overtime\ConfirmOvertimeStart;
use App\Actions\Overtime\CreateOvertimeRequest;
use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\AttendanceCalendarService;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Support\Attendance\AttendanceEvidence;
use App\Support\IndonesianDate;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Json;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * @property-read Employee $employee
 * @property-read AttendanceRecord|null $openSession
 * @property-read bool $hasClockInToday
 * @property-read OvertimeRequest|null $overtimeRequest
 * @property-read OvertimeRequest|null $overtimeForDate
 * @property-read array<int, array{date: string, label: string, day: string, today: bool}> $weekDays
 * @property-read \Illuminate\Support\Collection<int, AttendanceRecord> $history
 * @property-read Collection<int, OvertimeRequest> $selectedDateOvertimeRequests
 * @property-read OvertimeRequest|null $latestOvertimeForHeader
 * @property-read string|null $mode
 */
#[Title('Absensi')] class AttendancePage extends Component
{
    use WithFileUploads;

    public string $workType = 'office';

    public string $timezone = AppTimezone::Wita->value;

    public float|string|null $latitude = null;

    public float|string|null $longitude = null;

    public float|string|null $accuracy = null;

    public ?string $addressSnapshot = null;

    public ?string $capturedAt = null;

    public mixed $selfie = null;

    public string $selectedDate = '';

    #[Locked]
    public string $todayDate = '';

    public string $calendarMonth = '';

    public bool $showMonthlyCalendar = false;

    public string $overtimeReason = '';

    public string $overtimeStartAt = '';

    /** ID pengajuan yang sedang dikonfirmasi pembatalannya (satu modal untuk seluruh halaman). */
    public ?int $cancellingOvertimeId = null;

    public function mount(): void
    {
        $user = Auth::user();

        abort_unless($user->is_active && $user->employee, 403);

        $this->syncDefaultsFromOpenSession();

        $this->todayDate = $this->today();
        $this->selectedDate = $this->todayDate;
        $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
    }

    private function syncDefaultsFromOpenSession(): void
    {
        $session = $this->openSession;

        if ($session === null) {
            $this->workType = WorkType::Office->value;
            $this->timezone = AppTimezone::Wita->value;

            return;
        }

        $latest = app(AttendanceSessionQuery::class)->latestStartEvent($session);

        $this->workType = $latest->effectiveWorkType()->value;

        $resolvedTimezone = AppTimezone::tryFromString($latest->effectiveTimezone());
        $this->timezone = ($resolvedTimezone !== null && in_array($resolvedTimezone, AppTimezone::indonesian(), true))
            ? $resolvedTimezone->value
            : AppTimezone::Wita->value;
    }

    public function hydrate(): void
    {
        $this->todayDate = $this->today();
    }

    public function updatedSelectedDate(string $value): void
    {
        $selectedDate = $this->parseStrictCalendarValue($value, 'Y-m-d');
        abort_unless($selectedDate !== null, 422);

        $this->calendarMonth = $selectedDate->copy()->startOfMonth()->toDateString();
        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function updatedCalendarMonth(string $value): void
    {
        $calendarMonth = $this->parseStrictCalendarValue($value, 'Y-m-d');
        abort_unless($calendarMonth !== null && $calendarMonth->day === 1, 422);

        $this->calendarMonth = $calendarMonth->startOfMonth()->toDateString();
        unset($this->monthDays);
    }

    public function updatedTimezone(): void
    {
        $mustRetakeSelfie = $this->selfie !== null;

        if ($mustRetakeSelfie) {
            $this->reset('selfie', 'latitude', 'longitude', 'accuracy', 'addressSnapshot', 'capturedAt');
            Flux::toast(
                variant: 'warning',
                text: 'Zona waktu berubah. Ambil ulang foto agar waktu pada watermark sesuai.',
            );
        }

        $this->dispatch(
            'attendance-timezone-changed',
            timezone: $this->activeTimezone(),
            retake: $mustRetakeSelfie,
        );

        $previousToday = $this->todayDate;
        $newToday = $this->today();
        $this->todayDate = $newToday;

        if ($this->selectedDate === '' || $this->selectedDate === $previousToday) {
            $this->selectedDate = $newToday;
            $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        }

        unset(
            $this->hasClockInToday,
            $this->weekDays,
            $this->weekCalendarDays,
            $this->monthDays,
            $this->history,
            $this->selectedDateOvertimeRequests,
        );
    }

    private function activeTimezone(): string
    {
        $selectedTimezone = AppTimezone::tryFromString($this->timezone);

        if ($selectedTimezone !== null && in_array($selectedTimezone, AppTimezone::indonesian(), true)) {
            return $selectedTimezone->value;
        }

        if ($this->openSession) {
            $sessionTimezone = AppTimezone::tryFromString($this->openSession->effectiveTimezone());

            if ($sessionTimezone !== null && in_array($sessionTimezone, AppTimezone::indonesian(), true)) {
                return $sessionTimezone->value;
            }
        }

        return AppTimezone::Wita->value;
    }

    #[Computed]
    public function employee(): Employee
    {
        return Auth::user()->employee;
    }

    #[Computed]
    public function openSession(): ?AttendanceRecord
    {
        return app(AttendanceSessionQuery::class)->openSession($this->employee);
    }

    #[Computed]
    public function hasClockInToday(): bool
    {
        return app(AttendanceSessionQuery::class)->hasClockInOnDate(
            $this->employee,
            $this->today(),
        );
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

    /**
     * Ajukan-lembur hanya boleh muncul untuk tanggal hari ini atau mendatang, tanpa
     * pengajuan yang sudah ada di tanggal tersebut, dan bila pegawai belum melakukan
     * clock-in di hari itu (atau memang sedang ada sesi terbuka).
     */
    #[Computed]
    public function canRequestOvertime(): bool
    {
        if ($this->selectedDate < $this->todayDate) {
            return false;
        }

        if ($this->overtimeForDate !== null) {
            return false;
        }

        if ($this->openSession !== null && $this->overtimeRequest !== null) {
            return false;
        }

        return $this->openSession !== null
            || ! app(AttendanceSessionQuery::class)->hasClockInOnDate($this->employee, $this->selectedDate);
    }

    /**
     * @return array<int, array{date: string, label: string, day: string, today: bool}>
     */
    #[Computed]
    public function weekDays(): array
    {
        $today = now($this->activeTimezone())->startOfDay();
        $start = Carbon::parse($this->selectedDate ?: $today->toDateString())->startOfWeek(Carbon::MONDAY);

        return collect(range(0, 6))->map(fn (int $offset) => [
            'date' => $start->copy()->addDays($offset)->toDateString(),
            'label' => IndonesianDate::format($start->copy()->addDays($offset), 'D'),
            'day' => $start->copy()->addDays($offset)->format('j'),
            'today' => $start->copy()->addDays($offset)->isSameDay($today),
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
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
            $date = Carbon::createFromFormat('!'.$format, $value, $this->activeTimezone());
        } catch (\InvalidArgumentException|\ValueError) {
            return null;
        }

        $errors = Carbon::getLastErrors();

        if (
            $date === null
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format($format) !== $value
        ) {
            return null;
        }

        return $date;
    }

    /**
     * @return array<string, mixed>
     */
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

    /**
     * @return array<int, array{date: string, label: string, day: string, today: bool, indicator: mixed}>
     */
    #[Computed]
    public function weekCalendarDays(): array
    {
        $days = $this->weekDays;
        $indicators = $this->attendanceIndicatorsForRange($days[0]['date'], $days[6]['date']);

        return collect($days)->map(fn (array $day) => [
            ...$day,
            'indicator' => $indicators[$day['date']] ?? null,
        ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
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
                'today' => $date->isSameDay(now($this->activeTimezone())),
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
        abort_unless($selectedDate !== null, 422);

        $this->selectedDate = $date;
        $this->calendarMonth = Carbon::parse($date)->startOfMonth()->toDateString();
        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function shiftWeek(int $direction): void
    {
        abort_unless(in_array($direction, [-1, 1], true), 422);
        $current = Carbon::parse($this->selectedDate ?: $this->today());
        $nextWeekStart = $current->copy()->addWeeks($direction)->startOfWeek(Carbon::MONDAY);

        $this->selectedDate = $nextWeekStart->toDateString();
        $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        unset($this->weekDays, $this->weekCalendarDays, $this->monthDays, $this->history, $this->selectedDateOvertimeRequests);
    }

    public function confirmCancel(int $overtimeId): void
    {
        $this->cancellingOvertimeId = $overtimeId;
    }

    public function cancel(): void
    {
        if ($this->cancellingOvertimeId === null) {
            return;
        }

        app(CancelOvertimeRequest::class)->handle($this->cancellingOvertimeId, Auth::user());

        $this->cancellingOvertimeId = null;
        unset($this->overtimeRequest, $this->selectedDateOvertimeRequests);
        Flux::modal('cancel-overtime')->close();
        Flux::toast(variant: 'success', text: 'Pengajuan lembur dibatalkan.');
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

    /**
     * @return Collection<int, OvertimeRequest>
     */
    #[Computed]
    public function selectedDateOvertimeRequests(): Collection
    {
        $dayStart = Carbon::createFromFormat('!Y-m-d', $this->selectedDate, $this->activeTimezone())->utc();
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

    /**
     * @return \Illuminate\Support\Collection<int, AttendanceRecord>
     */
    #[Computed]
    public function history(): \Illuminate\Support\Collection
    {
        $events = app(DailyAttendanceStatusService::class)
            ->forEmployeeDate($this->employee, $this->selectedDate)['events'];

        $events->each(fn (AttendanceRecord $record) => $record->load(['approvedCorrection']));

        return $events->take(50);
    }

    #[Computed]
    public function employeeUser(): ?User
    {
        return $this->employee->user;
    }

    #[Computed]
    public function employeeDescription(): string
    {
        return implode(' · ', [
            $this->employee->employee_number ?: __('Kode pegawai belum diatur'),
            $this->employee->positionLabel() ?? __('Jabatan belum diatur'),
        ]);
    }

    #[Computed]
    public function mode(): string
    {
        $session = $this->openSession;
        $sessionOvertime = $this->overtimeRequest;
        $waitingForOvertimeStart = $sessionOvertime
            && in_array($sessionOvertime->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
            && $sessionOvertime->start_record_id === null
            && $sessionOvertime->approval_status !== OvertimeApprovalStatus::Rejected;

        return $session
            ? ($waitingForOvertimeStart
                ? ($sessionOvertime->scheduled_start_at->isFuture() ? 'overtime_locked' : 'overtime_start')
                : 'clock_out')
            : ($this->hasClockInToday ? 'clock_in_blocked' : 'clock_in');
    }

    private function today(): string
    {
        return now($this->activeTimezone())->toDateString();
    }

    #[Computed]
    public function multipleDailySessions(): bool
    {
        return $this->history->where('type', AttendanceType::ClockIn)->count() > 1
            || $this->history->where('type', AttendanceType::ClockOut)->count() > 1;
    }

    #[Computed]
    public function clockInForDisplay(): ?AttendanceRecord
    {
        $clockInRecord = $this->history->firstWhere('type', AttendanceType::ClockIn);

        return $clockInRecord
            ?? ($this->selectedDate === $this->today() ? $this->openSession : null);
    }

    #[Computed]
    public function clockOutRecord(): ?AttendanceRecord
    {
        return $this->history->where('type', AttendanceType::ClockOut)->last();
    }

    #[Computed]
    public function workedMinutes(): ?int
    {
        if ($this->multipleDailySessions()) {
            return null;
        }

        $clockInForDisplay = $this->clockInForDisplay();
        $clockOutRecord = $this->history->where('type', AttendanceType::ClockOut)->last();

        if ($clockInForDisplay && $clockOutRecord) {
            return max(0, (int) $clockInForDisplay->effectiveRecordedAt()->diffInMinutes($clockOutRecord->effectiveRecordedAt()));
        }

        if ($this->selectedDate === $this->today() && $this->openSession) {
            return max(0, (int) $this->openSession->recorded_at->diffInMinutes(now($this->activeTimezone())));
        }

        return null;
    }

    #[Computed]
    public function attendanceStatus(): string
    {
        return $this->multipleDailySessions()
            ? __('Perlu ditinjau')
            : ($this->clockInForDisplay() ? __('Hadir') : __('Belum absen'));
    }

    #[Computed]
    public function attendanceStatusColor(): string
    {
        return $this->multipleDailySessions() ? 'amber' : ($this->clockInForDisplay() ? 'green' : 'zinc');
    }

    #[Computed]
    public function attendancePlace(): ?string
    {
        $clockInForDisplay = $this->clockInForDisplay();
        $session = $this->openSession;

        return $clockInForDisplay?->effectiveWorkType()->label()
            ?? $session?->effectiveWorkType()->label();
    }

    #[Computed]
    public function attendanceAddress(): ?string
    {
        $clockInForDisplay = $this->clockInForDisplay();
        $today = $this->today();
        $session = $this->openSession;

        return $clockInForDisplay->address_snapshot
            ?? $this->history->first()->address_snapshot
            ?? ($this->selectedDate === $today ? $session?->address_snapshot : null);
    }

    #[Computed]
    public function overtimeForDate(): ?OvertimeRequest
    {
        return $this->selectedDateOvertimeRequests->last();
    }

    #[Computed]
    public function latestOvertimeForHeader(): ?OvertimeRequest
    {
        return $this->selectedDateOvertimeRequests->sortByDesc('created_at')->first();
    }

    #[Computed]
    public function overtimeStatus(): string
    {
        return $this->latestOvertimeForHeader?->state->label() ?? __('Tidak mengajukan');
    }

    #[Computed]
    public function overtimeStatusColor(): string
    {
        return $this->latestOvertimeForHeader?->state->badgeColor() ?? 'zinc';
    }

    #[Computed]
    public function overtimeHeaderStateLabel(): ?string
    {
        return $this->latestOvertimeForHeader
            ? (string) match ($this->latestOvertimeForHeader->state) {
                OvertimeState::Scheduled => __('Terjadwal'),
                OvertimeState::AwaitingPhoto => __('Menunggu foto'),
                OvertimeState::InProgress => __('Lembur berjalan'),
                OvertimeState::Completed => __('Selesai'),
                OvertimeState::Cancelled => __('Dibatalkan'),
                OvertimeState::NeedsReview => __('Perlu ditinjau'),
            }
        : null;
    }

    #[Computed]
    public function btnTheme(): string
    {
        return match ($this->mode) {
            'clock_in' => 'bg-sanmal-success hover:brightness-95 active:brightness-90 text-white shadow-sanmal-success/20',
            'overtime_start' => 'bg-sanmal-warning hover:brightness-95 active:brightness-90 text-white font-bold shadow-sanmal-warning/20',
            default => 'bg-sanmal-danger hover:brightness-95 active:brightness-90 text-white shadow-sanmal-danger/20',
        };
    }

    #[Computed]
    public function confirmWork(): ?string
    {
        return WorkType::tryFrom($this->workType)?->label();
    }

    #[Computed]
    public function confirmTimezone(): string
    {
        return AppTimezone::abbreviationFor($this->activeTimezone());
    }

    public function retakeSelfie(): void
    {
        $this->reset('selfie', 'latitude', 'longitude', 'accuracy', 'addressSnapshot', 'capturedAt');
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
            'capturedAt' => ['nullable', 'date'],
        ];

        if (in_array($type, [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut], true)) {
            $rules['workType'] = ['required', Rule::enum(WorkType::class)];
            $rules['timezone'] = ['required', 'string', Rule::in(AppTimezone::indonesianValues())];
        }

        $this->validate($rules, [
            ...AttendanceEvidence::messages('accuracy', 'selfie'),
            'selfie.required' => 'Foto belum diambil.',
            'workType.required' => 'Jenis lokasi kerja wajib dipilih.',
            'timezone.required' => 'Zona waktu wajib dipilih.',
            'timezone.in' => 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.',
        ]);
    }

    public function confirm(string $type): void
    {
        $this->validateInput($this->attendanceType($type));

        Flux::modal('confirm-attendance')->show();
    }

    public function submit(string $type): void
    {
        $attendanceType = $this->attendanceType($type);

        try {
            $this->validateInput($attendanceType);

            if ($attendanceType === AttendanceType::OvertimeStart) {
                $overtime = $this->overtimeRequest;
                abort_unless($overtime !== null, 422, 'Tidak ada pengajuan lembur aktif.');

                app(ConfirmOvertimeStart::class)->handle(
                    employee: $this->employee,
                    overtime: $overtime,
                    latitude: $this->latitude !== null ? (float) $this->latitude : null,
                    longitude: $this->longitude !== null ? (float) $this->longitude : null,
                    accuracy: $this->accuracy !== null ? (float) $this->accuracy : null,
                    addressSnapshot: $this->addressSnapshot,
                    selfie: $this->selfie,
                    capturedAt: $this->capturedAt ? Carbon::parse($this->capturedAt)->utc() : null,
                    workType: WorkType::tryFrom($this->workType),
                    timezone: AppTimezone::tryFromString($this->timezone),
                );
            } else {
                app(RecordAttendance::class)->handle(
                    employee: $this->employee,
                    type: $attendanceType,
                    workType: WorkType::tryFrom($this->workType),
                    latitude: $this->latitude !== null ? (float) $this->latitude : null,
                    longitude: $this->longitude !== null ? (float) $this->longitude : null,
                    accuracy: $this->accuracy !== null ? (float) $this->accuracy : null,
                    selfie: $this->selfie,
                    addressSnapshot: $this->addressSnapshot,
                    capturedAt: $this->capturedAt ? Carbon::parse($this->capturedAt)->utc() : null,
                    timezone: AppTimezone::tryFromString($this->timezone),
                );
            }
        } catch (ValidationException $e) {
            Flux::modal('confirm-attendance')->close();

            throw $e;
        }

        $this->reset('latitude', 'longitude', 'accuracy', 'addressSnapshot', 'capturedAt', 'selfie');
        unset(
            $this->openSession,
            $this->history,
            $this->overtimeRequest,
            $this->selectedDateOvertimeRequests,
            $this->hasClockInToday,
            $this->mode,
            $this->confirmWork,
            $this->confirmTimezone,
            $this->clockInForDisplay,
            $this->clockOutRecord,
            $this->workedMinutes,
            $this->attendanceStatus,
            $this->attendanceStatusColor,
            $this->attendancePlace,
            $this->attendanceAddress,
            $this->btnTheme,
        );

        $previousToday = $this->todayDate;
        $this->syncDefaultsFromOpenSession();
        $newToday = $this->today();
        $this->todayDate = $newToday;

        if ($this->selectedDate === '' || $this->selectedDate === $previousToday) {
            $this->selectedDate = $newToday;
            $this->calendarMonth = Carbon::parse($this->selectedDate)->startOfMonth()->toDateString();
        }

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
}
