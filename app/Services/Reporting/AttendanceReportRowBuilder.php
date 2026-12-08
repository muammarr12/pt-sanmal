<?php

namespace App\Services\Reporting;

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Exports\ReportDateCell;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Support\Attendance\AttendanceSelfie;
use App\Support\Reporting\ReportCell as Cell;
use App\Support\Reporting\ReportPhotoThumbnail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use Throwable;

final class AttendanceReportRowBuilder
{
    public const MAX_ROWS = 10000;

    public const MAX_EMBEDDED_PHOTOS = 200;

    /** @var list<list<string|ReportDateCell>> */
    private array $summaryRows = [];

    /** @var list<list<string|ReportDateCell>> */
    private array $detailRows = [];

    /** @var list<BaseDrawing> */
    private array $drawings = [];

    /** @var list<string> */
    private array $detailHeadings = [];

    private int $photoCount = 0;

    private int $photoAttempts = 0;

    private float $photoProcessingDurationMs = 0;

    private bool $includePhotos = true;

    private bool $collectDetail = true;

    private bool $inlinePhotos = false;

    /** @param list<string> $detailHeadings */
    public function begin(array $detailHeadings, bool $includePhotos = true, bool $collectDetail = true, bool $inlinePhotos = false): void
    {
        $this->summaryRows = [];
        $this->detailRows = [];
        $this->drawings = [];
        $this->detailHeadings = $detailHeadings;
        $this->photoCount = 0;
        $this->photoAttempts = 0;
        $this->photoProcessingDurationMs = 0;
        $this->includePhotos = $includePhotos;
        $this->collectDetail = $collectDetail;
        $this->inlinePhotos = $inlinePhotos;
    }

    /** @return list<list<string|ReportDateCell>> */
    public function summaryRows(): array
    {
        return $this->summaryRows;
    }

    /** @return list<list<string|ReportDateCell>> */
    public function detailRows(): array
    {
        return $this->detailRows;
    }

    /** @return list<BaseDrawing> */
    public function drawings(): array
    {
        return $this->drawings;
    }

    public function photoCount(): int
    {
        return $this->photoCount;
    }

    public function photoAttempts(): int
    {
        return $this->photoAttempts;
    }

    public function photoProcessingDurationMs(): float
    {
        return $this->photoProcessingDurationMs;
    }

    /**
     * @param  array{status:string,label:string,events:Collection<int, AttendanceRecord>,leaveRequests:Collection<int, LeaveRequest>,correction:?DailyStatusCorrection,needs_review:bool,reason:?string}  $daily
     * @param  list<string>  $summaryHeadings
     */
    public function appendDay(Employee $employee, string $date, array $daily, ?int $overtimeMinutes, bool $includeOvertime, array $summaryHeadings): ?int
    {
        if (count($this->summaryRows) >= self::MAX_ROWS) {
            abort(422, 'Export melebihi '.number_format(self::MAX_ROWS, 0, ',', '.').' baris. Persempit rentang tanggal atau filter lalu coba lagi.');
        }

        /** @var Collection<int, AttendanceRecord> $allEvents */
        $allEvents = $daily['events'];
        $sessions = $allEvents->groupBy(fn (AttendanceRecord $event) => $event->session_anchor_id ?? $event->id);

        $clockIns = [];
        $clockOuts = [];
        $adminClockIns = [];
        $adminClockOuts = [];
        $originalIns = [];
        $originalOuts = [];
        $sessionDetails = [];
        $correctionNotes = [];
        $totalMinutes = null;

        foreach ($sessions as $sessionEvents) {
            $sessionClockIns = $sessionEvents->filter(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockIn);
            $sessionClockOuts = $sessionEvents->filter(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockOut);
            $in = $sessionClockIns->first();
            $out = $sessionClockOuts->first();

            if ($in) {
                $inLocal = $this->effectiveEventLocal($in);
                $clockIns[] = $inLocal->format('H:i:s');
                $adminClockIns[] = sprintf(
                    '%s %s · %s',
                    $inLocal->format('H:i'),
                    AppTimezone::abbreviationFor($in->effectiveTimezone()),
                    $in->effectiveWorkType()->label(),
                );
                $originalIns[] = $this->originalEventLocal($in)->locale('id')->translatedFormat('d F Y, H:i:s');

                if ($in->approvedCorrection) {
                    $correctionNotes[] = 'Clock In: '.$in->approvedCorrection->reason;
                }
            }

            if ($out) {
                $outLocal = $this->effectiveEventLocal($out);
                $crossDaySuffix = $outLocal->toDateString() > $date ? ' (+1h)' : '';
                $clockOuts[] = $outLocal->format('H:i:s');
                $adminClockOuts[] = sprintf(
                    '%s %s%s · %s',
                    $outLocal->format('H:i'),
                    AppTimezone::abbreviationFor($out->effectiveTimezone()),
                    $crossDaySuffix,
                    $out->effectiveWorkType()->label(),
                );
                $originalOuts[] = $this->originalEventLocal($out)->locale('id')->translatedFormat('d F Y, H:i:s');

                if ($out->approvedCorrection) {
                    $correctionNotes[] = 'Clock Out: '.$out->approvedCorrection->reason;
                }
            }

            if ($in && $out) {
                // Durasi hanya dihitung untuk pasangan waktu efektif yang berurutan dan valid tanpa duplikasi.
                if ($sessionClockIns->count() === 1 && $sessionClockOuts->count() === 1) {
                    $minutes = $in->effectiveRecordedAt()->diffInMinutes($out->effectiveRecordedAt(), false);

                    if ($minutes > 0) {
                        $totalMinutes = ($totalMinutes ?? 0) + (int) $minutes;
                    }
                }

                $sessionDetails[] = $this->effectiveEventLocal($in)->locale('id')->translatedFormat('d F Y, H:i:s').' – '.$this->effectiveEventLocal($out)->locale('id')->translatedFormat('d F Y, H:i:s');
            } elseif ($in) {
                $sessionDetails[] = $this->effectiveEventLocal($in)->locale('id')->translatedFormat('d F Y, H:i:s').' – belum Clock Out';
            } elseif ($out) {
                $sessionDetails[] = 'Clock Out '.$this->effectiveEventLocal($out)->locale('id')->translatedFormat('d F Y, H:i:s').' (tanpa Clock In)';
            }
        }

        $otherEvents = [];
        $attendanceNotes = [];
        $correctionStatuses = [];

        foreach ($allEvents as $event) {
            if (! in_array($event->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true)) {
                $correctionId = filled($event->attendance_correction_id) ? $event->attendance_correction_id : ($event->approvedCorrection?->id ?? null);
                if ($correctionId !== null) {
                    $otherEvents[] = $event->type->label().': '.$this->effectiveEventLocal($event)->locale('id')->translatedFormat('d F Y, H:i:s')
                        .' (Dibuat melalui koreksi #'.$correctionId.')';
                } else {
                    $otherEvents[] = $event->type->label().': '.$this->effectiveEventLocal($event)->locale('id')->translatedFormat('d F Y, H:i:s')
                        .' (asli: '.$this->originalEventLocal($event)->locale('id')->translatedFormat('d F Y, H:i:s').')';
                }

                if ($event->approvedCorrection) {
                    $correctionNotes[] = $event->type->label().': '.$event->approvedCorrection->reason;
                }
            }

            if ($event->notes) {
                $attendanceNotes[] = $event->type->label().': '.$event->notes;
            }

            /** @var Collection<int, AttendanceCorrection> $corrections */
            $corrections = $event->corrections->merge($event->sessionCorrections)->unique('id');

            foreach ($corrections as $correction) {
                $correctionStatuses[] = $correction->status->label();
                $correctionNotes[] = $event->type->label().': '.$correction->reason;

                if ($correction->review_note) {
                    $correctionNotes[] = 'Catatan peninjau: '.$correction->review_note;
                }
            }
        }

        if ($daily['correction']) {
            $correctionStatuses[] = 'Koreksi status harian';
            $correctionNotes[] = $daily['correction']->reason;
        }

        $leaveLabels = $daily['leaveRequests']
            ->map(fn ($request) => $request->leaveType?->name)
            ->filter()
            ->unique()
            ->implode('; ');
        $notes = collect([$daily['reason'], $leaveLabels !== '' ? 'Permohonan: '.$leaveLabels : null])
            ->merge($attendanceNotes)
            ->merge($correctionNotes)
            ->filter()
            ->unique()
            ->implode(' | ');

        $firstIn = $allEvents->first(fn (AttendanceRecord $event) => $event->type === AttendanceType::ClockIn);
        $firstOut = $allEvents->first(fn (AttendanceRecord $event) => $event->type === AttendanceType::ClockOut);
        $summaryRowNumber = count($this->summaryRows) + 2;
        $detailRowNumber = count($this->detailRows) + 2;

        $inMapUrl = $firstIn !== null ? Cell::mapUrl($firstIn->latitude, $firstIn->longitude) : null;
        $outMapUrl = $firstOut !== null ? Cell::mapUrl($firstOut->latitude, $firstOut->longitude) : null;

        $timezones = $allEvents->map(
            fn (AttendanceRecord $event): string => AppTimezone::abbreviationFor($event->effectiveTimezone()),
        );

        $inAddress = filled($firstIn?->address_snapshot) ? trim((string) $firstIn->address_snapshot) : null;
        $outAddress = filled($firstOut?->address_snapshot) ? trim((string) $firstOut->address_snapshot) : null;
        $combinedAddress = ($inAddress === null && $outAddress === null)
            ? Cell::BLANK
            : Cell::text('Masuk: '.($inAddress ?? Cell::BLANK)."\nPulang: ".($outAddress ?? Cell::BLANK));

        $employeeName = $employee->user->name;

        $values = [
            'Nomor Pegawai' => Cell::text($employee->employee_number),
            'Nama Pegawai' => Cell::text($employeeName),
            'Tanggal' => new ReportDateCell(Carbon::parse($date)),
            'Status' => Cell::text($daily['label']),
            'Masuk' => Cell::joined($adminClockIns),
            'Pulang' => Cell::joined($adminClockOuts),
            'Durasi' => Cell::duration($totalMinutes),
            'Lembur' => Cell::duration($includeOvertime ? $overtimeMinutes : null),
            'Alamat' => $combinedAddress,
            'Catatan' => Cell::text($notes),
            'Tanggal Laporan' => new ReportDateCell(Carbon::parse($date)),
            'Status Akhir' => Cell::text($daily['label']),
            'Jenis Izin/Cuti' => Cell::text($leaveLabels),
            'Zona Waktu' => Cell::joined($timezones),
            'Clock In Efektif' => Cell::joined($clockIns),
            'Clock Out Efektif' => Cell::joined($clockOuts),
            'Total Durasi' => Cell::duration($totalMinutes),
            // "-" = tidak ada catatan lembur final; "0j 0m" = ada catatan final dengan total nol.
            'Total Lembur Final' => Cell::duration($includeOvertime ? $overtimeMinutes : null),
            'Jenis Kerja' => Cell::joined($allEvents->map(fn (AttendanceRecord $event): string => $event->effectiveWorkType()->label())),
            'Status Koreksi' => Cell::joined($correctionStatuses),
            'Peta Clock In' => $inMapUrl ?? Cell::BLANK,
            'Peta Clock Out' => $outMapUrl ?? Cell::BLANK,
            'Waktu Asli Clock In' => Cell::joined($originalIns),
            'Waktu Asli Clock Out' => Cell::joined($originalOuts),
            'Detail Sesi' => Cell::joined($sessionDetails),
            'Event Lain (efektif / asli)' => Cell::joined($otherEvents),
            'Catatan Absensi / Koreksi / Status' => Cell::text($notes),
            ...($this->inlinePhotos ? $this->inlinePhotoValues($firstIn, $firstOut, $summaryRowNumber, $summaryHeadings) : []),
            ...($this->collectDetail ? $this->eventValues($firstIn, 'Clock In', $detailRowNumber) : []),
            ...($this->collectDetail ? $this->eventValues($firstOut, 'Clock Out', $detailRowNumber) : []),
        ];

        $pick = fn (array $headings): array => array_map(
            fn (string $heading): mixed => $values[$heading] ?? Cell::BLANK,
            $headings,
        );

        $this->summaryRows[] = array_values($pick($summaryHeadings));

        if ($this->collectDetail) {
            $this->detailRows[] = array_values($pick($this->detailHeadings));
        }

        return $totalMinutes;
    }

    /**
     * Embed thumbnail foto langsung pada sheet Detail admin dengan fallback '-'.
     *
     * @param  list<string>  $summaryHeadings
     * @return array<string, string>
     */
    private function inlinePhotoValues(?AttendanceRecord $firstIn, ?AttendanceRecord $firstOut, int $row, array $summaryHeadings): array
    {
        [, $inEmbedded] = $this->addPhoto($firstIn, 'Foto Masuk', 'Foto Masuk', $row, $summaryHeadings);
        [, $outEmbedded] = $this->addPhoto($firstOut, 'Foto Pulang', 'Foto Pulang', $row, $summaryHeadings);

        return [
            'Foto Masuk' => $inEmbedded ? '' : Cell::BLANK,
            'Foto Pulang' => $outEmbedded ? '' : Cell::BLANK,
        ];
    }

    /**
     * Lokasi/foto aktual satu event. Ketiadaan data dicatat sebagai status dan tidak menggagalkan ekspor.
     *
     * @return array<string, string>
     */
    private function eventValues(?AttendanceRecord $event, string $label, int $row): array
    {
        $mapUrl = $event ? Cell::mapUrl($event->latitude, $event->longitude) : null;
        [$photoStatus, $embedded] = $this->addPhoto($event, 'Foto '.$label, 'Foto '.$label, $row, $this->detailHeadings);

        $gpsStatus = match (true) {
            $event === null => 'Tidak ada event',
            $mapUrl === null => 'Tidak tersedia',
            $event->location_status === GeoLocationStatus::Captured => 'Tersedia',
            default => 'Tidak terverifikasi',
        };

        return [
            "Alamat {$label} (Snapshot)" => $event ? Cell::text($event->address_snapshot) : Cell::BLANK,
            "Latitude {$label}" => $event ? Cell::number($event->latitude, 7) : Cell::BLANK,
            "Longitude {$label}" => $event ? Cell::number($event->longitude, 7) : Cell::BLANK,
            "Accuracy {$label} (m)" => $event ? Cell::number($event->accuracy_m, 2) : Cell::BLANK,
            "Peta {$label}" => $mapUrl ?? Cell::BLANK,
            "Status GPS {$label}" => $gpsStatus,
            "Status Alamat {$label}" => match (true) {
                $event === null => 'Tidak ada event',
                filled($event->address_snapshot) => 'Tersedia',
                default => 'Tidak tersedia',
            },
            "Status Foto {$label}" => $photoStatus,
            "Foto {$label}" => $embedded ? '' : Cell::BLANK,
        ];
    }

    /**
     * Embed thumbnail 120x120 px hanya dari storage privat lokal; tidak ada akses Google Drive.
     *
     * @param  list<string>  $headings
     * @return array{0: string, 1: bool}
     */
    private function addPhoto(?AttendanceRecord $event, string $columnHeading, string $drawingNamePrefix, int $row, array $headings): array
    {
        if ($event === null) {
            return ['Tidak ada event', false];
        }

        if (blank($event->selfie_path)) {
            return ['Tidak ada foto', false];
        }

        if (! $this->includePhotos) {
            return ['Tidak disertakan (opsi cepat)', false];
        }

        $columnIndex = array_search($columnHeading, $headings, true);
        if ($columnIndex === false) {
            return ['Gagal diproses', false];
        }

        $this->photoAttempts++;

        try {
            $disk = Storage::disk(AttendanceSelfie::DISK);

            if (! $disk->exists($event->selfie_path)) {
                return ['Tidak tersedia di penyimpanan lokal', false];
            }

            if ($this->photoCount >= self::MAX_EMBEDDED_PHOTOS) {
                return ['Ada (tidak di-embed: batas '.self::MAX_EMBEDDED_PHOTOS.' foto)', false];
            }

            $binary = $disk->get($event->selfie_path);
            $column = Coordinate::stringFromColumnIndex($columnIndex + 1);
            $photoStartedAt = hrtime(true);
            $drawing = $binary === null
                ? null
                : ReportPhotoThumbnail::drawing($binary, $column.$row, $drawingNamePrefix.' '.$event->id);
            $this->photoProcessingDurationMs += (hrtime(true) - $photoStartedAt) / 1_000_000;
        } catch (Throwable) {
            return ['Gagal diproses', false];
        }

        if ($drawing === null) {
            return ['Gagal diproses', false];
        }

        $this->drawings[] = $drawing;
        $this->photoCount++;

        return ['Di-embed (120x120 px)', true];
    }

    private function effectiveEventLocal(AttendanceRecord $event): Carbon
    {
        $timezone = filled($event->effectiveTimezone())
            ? $event->effectiveTimezone()
            : (string) config('sanmal.reporting_timezone');

        return Carbon::parse($event->effectiveRecordedAt())->setTimezone($timezone);
    }

    private function originalEventLocal(AttendanceRecord $event): Carbon
    {
        $timezone = filled($event->timezone)
            ? $event->timezone
            : (string) config('sanmal.reporting_timezone');

        return Carbon::parse($event->recorded_at)->setTimezone($timezone);
    }
}
