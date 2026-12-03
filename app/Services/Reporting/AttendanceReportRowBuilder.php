<?php

namespace App\Services\Reporting;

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

    /** @param list<string> $detailHeadings */
    public function begin(array $detailHeadings, bool $includePhotos = true, bool $collectDetail = true): void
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
            abort(422, 'Ekspor melebihi '.number_format(self::MAX_ROWS, 0, ',', '.').' baris. Persempit rentang tanggal atau filter lalu coba lagi.');
        }

        /** @var Collection<int, AttendanceRecord> $allEvents */
        $allEvents = $daily['events'];
        $sessions = $allEvents->groupBy(fn (AttendanceRecord $event) => $event->session_anchor_id ?? $event->id);

        $clockIns = [];
        $clockOuts = [];
        $originalIns = [];
        $originalOuts = [];
        $sessionDetails = [];
        $correctionNotes = [];
        $totalMinutes = null;

        foreach ($sessions as $sessionEvents) {
            $in = $sessionEvents->first(fn (AttendanceRecord $event) => $event->type === AttendanceType::ClockIn);
            $out = $sessionEvents->first(fn (AttendanceRecord $event) => $event->type === AttendanceType::ClockOut);

            if ($in) {
                $clockIns[] = $this->wita($in->effectiveRecordedAt())->format('H:i:s');
                $originalIns[] = $this->wita($in->recorded_at)->format('d/m/Y H:i:s');

                if ($in->approvedCorrection) {
                    $correctionNotes[] = 'Clock In: '.$in->approvedCorrection->reason;
                }
            }

            if ($out) {
                $clockOuts[] = $this->wita($out->effectiveRecordedAt())->format('H:i:s');
                $originalOuts[] = $this->wita($out->recorded_at)->format('d/m/Y H:i:s');

                if ($out->approvedCorrection) {
                    $correctionNotes[] = 'Clock Out: '.$out->approvedCorrection->reason;
                }
            }

            if ($in && $out) {
                // Durasi hanya dihitung untuk pasangan waktu efektif yang berurutan dan valid.
                $minutes = $in->effectiveRecordedAt()->diffInMinutes($out->effectiveRecordedAt(), false);

                if ($minutes > 0) {
                    $totalMinutes = ($totalMinutes ?? 0) + (int) $minutes;
                }

                $sessionDetails[] = $this->wita($in->effectiveRecordedAt())->format('d/m/Y H:i:s').' – '.$this->wita($out->effectiveRecordedAt())->format('d/m/Y H:i:s');
            } elseif ($in) {
                $sessionDetails[] = $this->wita($in->effectiveRecordedAt())->format('d/m/Y H:i:s').' – belum Clock Out';
            } elseif ($out) {
                $sessionDetails[] = 'Clock Out '.$this->wita($out->effectiveRecordedAt())->format('d/m/Y H:i:s').' (tanpa Clock In)';
            }
        }

        $otherEvents = [];
        $attendanceNotes = [];
        $correctionStatuses = [];

        foreach ($allEvents as $event) {
            if (! in_array($event->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true)) {
                $correctionId = filled($event->attendance_correction_id) ? $event->attendance_correction_id : ($event->approvedCorrection?->id ?? null);
                if ($correctionId !== null) {
                    $otherEvents[] = $event->type->label().': '.$this->wita($event->effectiveRecordedAt())->format('d/m/Y H:i:s')
                        .' (Dibuat melalui koreksi #'.$correctionId.')';
                } else {
                    $otherEvents[] = $event->type->label().': '.$this->wita($event->effectiveRecordedAt())->format('d/m/Y H:i:s')
                        .' (asli: '.$this->wita($event->recorded_at)->format('d/m/Y H:i:s').')';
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
        $row = count($this->detailRows) + 2;

        $inMapUrl = $firstIn !== null ? Cell::mapUrl($firstIn->latitude, $firstIn->longitude) : null;
        $outMapUrl = $firstOut !== null ? Cell::mapUrl($firstOut->latitude, $firstOut->longitude) : null;

        $values = [
            'ID Pegawai' => (string) $employee->id,
            'Nomor Pegawai' => Cell::text($employee->employee_number),
            'Nama Pegawai' => Cell::text($employee->user->name),
            'Tanggal Laporan (WITA)' => new ReportDateCell(Carbon::parse($date)),
            'Status Akhir' => Cell::text($daily['label']),
            'Jenis Izin/Cuti' => Cell::text($leaveLabels),
            'Clock In Efektif (WITA)' => Cell::joined($clockIns),
            'Clock Out Efektif (WITA)' => Cell::joined($clockOuts),
            'Total Durasi' => Cell::duration($totalMinutes),
            // "-" = tidak ada catatan lembur final; "0j 0m" = ada catatan final dengan total nol.
            'Total Lembur Final' => Cell::duration($includeOvertime ? $overtimeMinutes : null),
            'Jenis Kerja' => Cell::joined($allEvents->map(fn (AttendanceRecord $event) => $event->work_type->label())),
            'Status Koreksi' => Cell::joined($correctionStatuses),
            'Peta Clock In' => $inMapUrl ?? Cell::BLANK,
            'Peta Clock Out' => $outMapUrl ?? Cell::BLANK,
            'Waktu Asli Clock In (WITA)' => Cell::joined($originalIns),
            'Waktu Asli Clock Out (WITA)' => Cell::joined($originalOuts),
            'Detail Sesi (WITA)' => Cell::joined($sessionDetails),
            'Event Lain (efektif / asli, WITA)' => Cell::joined($otherEvents),
            'Catatan Absensi / Koreksi / Status' => Cell::text($notes),
            ...$this->administrativeContext($allEvents),
            ...($this->collectDetail ? $this->eventValues($firstIn, 'Clock In', $row) : []),
            ...($this->collectDetail ? $this->eventValues($firstOut, 'Clock Out', $row) : []),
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
     * Kolom administrasi (Client/Project/Location) dibedakan dari lokasi aktual event.
     * Snapshot dipakai bila ada; data lama tanpa snapshot memakai referensi master yang diberi label jelas.
     *
     * @param  Collection<int, AttendanceRecord>  $events
     * @return array<string, string>
     */
    private function administrativeContext(Collection $events): array
    {
        $snapshot = [
            'Kode Client' => $events->pluck('client_code_snapshot'),
            'Client' => $events->pluck('client_name_snapshot'),
            'Kode Project' => $events->pluck('project_code_snapshot'),
            'Project' => $events->pluck('project_name_snapshot'),
            'Location' => $events->pluck('location_name_snapshot'),
        ];
        $hasSnapshot = collect($snapshot)->contains(fn (Collection $values): bool => $values->filter()->isNotEmpty());

        if ($hasSnapshot) {
            return [
                ...array_map(fn (Collection $values): string => Cell::joined($values), $snapshot),
                'Sumber Data Administrasi' => 'Snapshot saat absensi'
                    .($events->pluck('snapshot_source')->filter()->isNotEmpty() ? ' ('.Cell::joined($events->pluck('snapshot_source')).')' : ''),
            ];
        }

        $master = [
            'Kode Project' => Cell::joined($events->map(fn (AttendanceRecord $event) => data_get($event->project, 'code'))),
            'Project' => Cell::joined($events->map(fn (AttendanceRecord $event) => data_get($event->project, 'name'))),
            'Location' => Cell::joined($events->map(fn (AttendanceRecord $event) => data_get($event->location, 'name'))),
        ];
        $hasMaster = collect($master)->contains(fn (string $value): bool => $value !== Cell::BLANK);

        return [
            'Kode Client' => Cell::BLANK,
            'Client' => Cell::BLANK,
            ...$master,
            'Sumber Data Administrasi' => $hasMaster ? 'Referensi master saat ini (bukan snapshot historis)' : Cell::BLANK,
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
        [$photoStatus, $embedded] = $this->addPhoto($event, $label, $row);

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
     * @return array{0: string, 1: bool}
     */
    private function addPhoto(?AttendanceRecord $event, string $label, int $row): array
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
            $column = Coordinate::stringFromColumnIndex(array_search('Foto '.$label, $this->detailHeadings, true) + 1);
            $photoStartedAt = hrtime(true);
            $drawing = $binary === null
                ? null
                : ReportPhotoThumbnail::drawing($binary, $column.$row, 'Foto '.$label.' '.$event->id);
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

    private function wita(mixed $time): Carbon
    {
        return Carbon::parse($time)->setTimezone((string) config('sanmal.reporting_timezone'));
    }
}
