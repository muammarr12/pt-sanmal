<?php

namespace App\Presentation;

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\ViewErrorBag;

/**
 * Merangkai state modal koreksi kontekstual harian untuk blade.
 *
 * Memetakan event kehadiran seorang pegawai pada satu tanggal menjadi:
 * tab yang tersedia (tabel keputusan kontekstual), event yang dapat
 * diedit, ringkasan "sebelum", dan konfigurasi awal Alpine (termasuk
 * redisplay old() setelah validasi gagal — kontrak buka-ulang modal).
 * Tidak memiliki logika transisi bisnis dan tidak mengambil keputusan
 * otorisasi.
 */
final class AttendanceCorrectionModalPresentation
{
    /**
     * @param  array<string, string>  $tabs
     * @param  array<string, string>  $tabActionUrls
     * @param  array<int|string, array<string, string>>  $editableEvents
     * @param  array{status: string, clockIn: string, clockOut: string}  $beforeSummary
     * @param  array<string, mixed>  $alpineConfig
     */
    private function __construct(
        public readonly ?DailyAttendanceStatus $statusEnum,
        public readonly string $employeeName,
        public readonly string $modalName,
        public readonly ?AttendanceRecord $clockIn,
        public readonly ?OvertimeRequest $blockingOvertime,
        public readonly array $tabs,
        public readonly array $tabActionUrls,
        public readonly string $initialFormAction,
        public readonly array $editableEvents,
        public readonly array $beforeSummary,
        public readonly array $alpineConfig,
        public readonly bool $reopenModal,
    ) {}

    /**
     * @param  array{status: string, label: string, events: mixed, overtimeRequests: mixed, ...<string, mixed>}  $daily
     */
    public static function for(
        Employee $employee,
        array $daily,
        string $date,
        string $variant,
        ?string $rowKey = null,
    ): self {
        $statusEnum = DailyAttendanceStatus::tryFrom($daily['status']);
        // Relasi user pada Employee tidak nullable (FK wajib), jadi fallback
        // 'Pegawai #id' pada blade lama adalah kode mati.
        $employeeName = $employee->user->name;
        $resolvedRowKey = $rowKey ?? $employee->id;
        $modalName = 'daily-correction-'.$variant.'-'.$resolvedRowKey;

        /** @var Collection<int, AttendanceRecord> $events */
        $events = ($daily['events'] ?? collect())->values();
        /** @var Collection<int, OvertimeRequest> $overtimeRequests */
        $overtimeRequests = ($daily['overtimeRequests'] ?? collect())->values();
        $blockingOvertime = $overtimeRequests->first(
            fn ($ot): bool => $ot->state !== OvertimeState::Cancelled
                && ($ot->approval_status === OvertimeApprovalStatus::Pending || $ot->state === OvertimeState::NeedsReview)
        );
        $clockIn = $events->first(fn ($event) => $event->type === AttendanceType::ClockIn);
        $clockOut = $events->first(fn ($event) => $event->type === AttendanceType::ClockOut);
        $latestEvent = $events->sortByDesc(fn ($event) => $event->effectiveRecordedAt()->getTimestamp())->first();

        $hasClockIn = $clockIn !== null;
        $hasClockOut = $clockOut !== null;
        $hasValidPair = $hasClockIn && $hasClockOut && $clockOut->effectiveRecordedAt()->gt($clockIn->effectiveRecordedAt());

        $tabs = [];
        if (! $hasClockIn && ! $hasClockOut) {
            $tabs['forgot_full_day'] = __('Input Lupa Absen (1 Hari)');
            $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
        } elseif ($hasClockIn && ! $hasClockOut) {
            $tabs['complete_clock_out'] = __('Lengkapi Clock Out');
            $tabs['edit_event'] = __('Edit Event');
            $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
        } elseif ($hasValidPair && $daily['status'] !== DailyAttendanceStatus::Present->value) {
            $tabs['edit_event'] = __('Edit Event');
            $tabs['confirm_present'] = __('Konfirmasi Hadir');
            $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
        } else {
            $tabs['edit_event'] = __('Edit Event');
            $tabs['change_status'] = __('Ubah Status Non-Kehadiran');
        }

        $defaultTab = array_key_first($tabs);
        $isThisModalOld = old('correction_modal') === $modalName;
        $oldTab = $isThisModalOld ? old('correction_tab') : null;
        $initialTab = is_string($oldTab) && array_key_exists($oldTab, $tabs)
            ? $oldTab
            : $defaultTab;
        // Pada blade, $errors adalah kantong error yang dibagikan ke semua view
        // oleh ViewServiceProvider. Di luar konteks view, baca kantong bersama
        // yang sama agar perilaku redisplay tetap identik.
        $errors = app('view')->shared('errors', new ViewErrorBag);
        $reopenModal = $isThisModalOld && $errors->any();

        $editableEvents = $events->mapWithKeys(function ($event): array {
            $local = $event->effectiveRecordedAtLocal();

            return [
                (string) $event->id => [
                    'id' => (string) $event->id,
                    'label' => $event->type->label().' — '.$local->locale('id')->translatedFormat('d M Y, H:i').' '.AppTimezone::abbreviationFor($event->effectiveTimezone()).' ('.$event->effectiveWorkType()->label().')',
                    'typeLabel' => $event->type->label(),
                    'localValue' => $local->format('Y-m-d\TH:i'),
                    'timezone' => $event->effectiveTimezone(),
                    'workType' => $event->effectiveWorkType()->value,
                    'actionUrl' => route('admin.kehadiran.correct-timestamp', $event),
                ],
            ];
        })->all();

        $firstEventId = array_key_first($editableEvents) ?? '';
        $oldRecordId = $isThisModalOld ? old('edit_record_id') : null;
        $initialEditRecordId = is_string($oldRecordId) && array_key_exists($oldRecordId, $editableEvents)
            ? $oldRecordId
            : (string) $firstEventId;
        $initialEditEvent = $editableEvents[$initialEditRecordId] ?? null;

        $defaultOutTz = $latestEvent ? $latestEvent->effectiveTimezone() : AppTimezone::Wita->value;
        if (! in_array($defaultOutTz, AppTimezone::indonesianValues(), true)) {
            $defaultOutTz = AppTimezone::Wita->value;
        }
        $defaultOutWorkType = $latestEvent ? $latestEvent->effectiveWorkType()->value : WorkType::Office->value;

        $beforeSummary = [
            'status' => $statusEnum?->label() ?? $daily['label'],
            'clockIn' => $clockIn ? $clockIn->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockIn->effectiveTimezone()).' ('.$clockIn->effectiveWorkType()->label().')' : '—',
            'clockOut' => $clockOut ? $clockOut->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockOut->effectiveTimezone()).' ('.$clockOut->effectiveWorkType()->label().')' : '—',
        ];

        $statusLabels = collect(DailyAttendanceStatus::correctionOptions())
            ->mapWithKeys(fn (DailyAttendanceStatus $opt): array => [$opt->value => $opt->label()])
            ->all();

        $tzLabels = collect(AppTimezone::indonesian())
            ->mapWithKeys(fn (AppTimezone $tz): array => [$tz->value => AppTimezone::abbreviationFor($tz->value)])
            ->all();

        $workLabels = [
            WorkType::Office->value => WorkType::Office->label(),
            WorkType::Onsite->value => WorkType::Onsite->label(),
        ];

        $nonPresentDefault = in_array($daily['status'], array_keys($statusLabels), true)
            ? $daily['status']
            : DailyAttendanceStatus::Permission->value;

        $tabActionUrls = [
            'forgot_full_day' => route('admin.rekap-harian.forgot-full-day'),
            'complete_clock_out' => route('admin.rekap-harian.complete-clock-out'),
            'edit_event' => $initialEditEvent['actionUrl'] ?? '',
            'confirm_present' => route('admin.rekap-harian.confirm-present'),
            'change_status' => route('admin.rekap-harian.correct'),
        ];
        $initialFormAction = $tabActionUrls[$initialTab];

        $alpineConfig = [
            'modalName' => $modalName,
            'step' => 1,
            'submitting' => false,
            'activeTab' => $initialTab,
            'clientError' => '',
            'reason' => self::oldOrDefault('reason', '', $isThisModalOld),
            'before' => $beforeSummary,
            'tabLabels' => $tabs,
            'statusLabels' => $statusLabels,
            'tzLabels' => $tzLabels,
            'workLabels' => $workLabels,
            'events' => $editableEvents,
            'routes' => [
                'forgot_full_day' => route('admin.rekap-harian.forgot-full-day'),
                'complete_clock_out' => route('admin.rekap-harian.complete-clock-out'),
                'confirm_present' => route('admin.rekap-harian.confirm-present'),
                'change_status' => route('admin.rekap-harian.correct'),
            ],
            'forgot' => [
                'clockInLocal' => self::oldOrDefault('clock_in_local', $date.'T08:00', $isThisModalOld),
                'clockInTz' => self::oldOrDefault('clock_in_timezone', AppTimezone::Wita->value, $isThisModalOld),
                'clockInWork' => self::oldOrDefault('clock_in_work_type', WorkType::Office->value, $isThisModalOld),
                'clockOutLocal' => self::oldOrDefault('clock_out_local', $date.'T17:00', $isThisModalOld),
                'clockOutTz' => self::oldOrDefault('clock_out_timezone', AppTimezone::Wita->value, $isThisModalOld),
                'clockOutWork' => self::oldOrDefault('clock_out_work_type', WorkType::Office->value, $isThisModalOld),
                'includeOvertime' => self::oldBoolOrDefault('include_overtime', false, $isThisModalOld),
                'overtimeStartLocal' => self::oldOrDefault('overtime_start_local', $date.'T17:00', $isThisModalOld),
                'overtimeStartTz' => self::oldOrDefault('overtime_start_timezone', AppTimezone::Wita->value, $isThisModalOld),
                'overtimeStartWork' => self::oldOrDefault('overtime_start_work_type', WorkType::Onsite->value, $isThisModalOld),
            ],
            'completeOut' => [
                'clockOutLocal' => self::oldOrDefault('clock_out_local', $date.'T17:00', $isThisModalOld),
                'clockOutTz' => self::oldOrDefault('clock_out_timezone', $defaultOutTz, $isThisModalOld),
                'clockOutWork' => self::oldOrDefault('clock_out_work_type', $defaultOutWorkType, $isThisModalOld),
            ],
            'edit' => [
                'recordId' => $initialEditRecordId,
                'recordedAtLocal' => self::oldOrDefault('recorded_at_local', $initialEditEvent['localValue'] ?? '', $isThisModalOld),
                'timezone' => self::oldOrDefault('timezone', $initialEditEvent['timezone'] ?? AppTimezone::Wita->value, $isThisModalOld),
                'workType' => self::oldOrDefault('work_type', $initialEditEvent['workType'] ?? WorkType::Office->value, $isThisModalOld),
            ],
            'newStatus' => self::oldOrDefault('status', $nonPresentDefault, $isThisModalOld),
        ];

        return new self(
            statusEnum: $statusEnum,
            employeeName: $employeeName,
            modalName: $modalName,
            clockIn: $clockIn,
            blockingOvertime: $blockingOvertime,
            tabs: $tabs,
            tabActionUrls: $tabActionUrls,
            initialFormAction: $initialFormAction,
            editableEvents: $editableEvents,
            beforeSummary: $beforeSummary,
            alpineConfig: $alpineConfig,
            // Kondisi yang sama membuka kembali modal dan menampilkan kotak
            // error validasi inline di dalamnya.
            reopenModal: $reopenModal,
        );
    }

    /**
     * old() bertipe array|string|Model|null, sedangkan seluruh field modal ini
     * skalar string — nilai non-string dikembalikan ke default.
     */
    private static function oldOrDefault(string $key, string $default, bool $useOld): string
    {
        $value = $useOld ? old($key, $default) : $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Checkbox disimpan sebagai '1'/'' pada old input; nilai string lain
     * dikonversi ke bool seperti (bool) pada blade lama.
     */
    private static function oldBoolOrDefault(string $key, bool $default, bool $useOld): bool
    {
        $value = $useOld ? old($key, $default ? '1' : '0') : null;

        return $value === null ? $default : (bool) $value;
    }
}
