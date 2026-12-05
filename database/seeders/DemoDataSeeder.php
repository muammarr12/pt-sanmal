<?php

namespace Database\Seeders;

use App\Enums\AdminPosition;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\DriveBackupStatus;
use App\Enums\EmployeePosition;
use App\Enums\EmploymentStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\LocationType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\SnapshotSource;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmployeeAccountActivation;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\Project;
use App\Models\Title;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    private const TIMEZONE = 'Asia/Makassar';

    private const PERIOD_START = '2026-08-01';

    private const PERIOD_END = '2026-11-20';

    private const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            $this->seedLeaveTypes();
            $titles = $this->seedTitles();
            $clients = $this->seedClients();
            $locations = $this->seedLocations($clients);
            $projects = $this->seedProjects($clients, $locations);
            $users = $this->seedUsers();
            $employees = $this->seedEmployees($users, $titles);

            $this->seedAttendance($employees, $projects, $locations);
            $this->seedAttendanceCorrections($employees, $users);
            $this->seedDailyStatusCorrections($employees, $users);
            $this->seedLeaveRequests($employees, $users);
            $this->seedOvertimeRequests($employees, $users, $projects, $locations);
            $this->seedAttendanceFindings($employees, $users);
            $this->seedAccountStates($users);
            $this->seedPasswordResetRequests($users);
            $this->seedAuditLogs($users, $employees);
            $this->seedNotifications($users);
        });
    }

    private function seedLeaveTypes(): void
    {
        foreach ([
            ['code' => 'izin', 'name' => 'Izin', 'daily_status' => DailyAttendanceStatus::Permission],
            ['code' => 'sakit', 'name' => 'Sakit', 'daily_status' => DailyAttendanceStatus::Sick],
            ['code' => 'cuti', 'name' => 'Cuti', 'daily_status' => DailyAttendanceStatus::Leave],
        ] as $definition) {
            LeaveType::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'daily_status' => $definition['daily_status'],
                    'is_active' => true,
                ],
            );
        }
    }

    /** @return array<string, Title> */
    private function seedTitles(): array
    {
        $titles = [];

        foreach ([
            ['code' => 'teknisi', 'name' => 'Teknisi'],
            ['code' => 'koordinator_lapangan', 'name' => 'Koordinator Lapangan'],
            ['code' => 'staf_administrasi', 'name' => 'Staf Administrasi'],
            ['code' => 'supervisor_lapangan', 'name' => 'Supervisor Lapangan'],
            ['code' => 'engineer_lapangan', 'name' => 'Engineer Lapangan'],
            ['code' => 'quality_control', 'name' => 'Quality Control'],
            ['code' => 'drafter_teknik', 'name' => 'Drafter Teknik'],
        ] as $definition) {
            $titles[$definition['code']] = Title::query()->updateOrCreate(
                ['name' => $definition['name']],
                ['code' => $definition['code'], 'is_active' => true],
            );
        }

        return $titles;
    }

    /** @return array<string, Client> */
    private function seedClients(): array
    {
        $clients = [];

        foreach ([
            ['code' => 'CAL-001', 'name' => 'PT Karya Energi Nusantara', 'address' => 'Jl. Sultan Hasanuddin No. 88, Makassar', 'phone' => '0411-445678'],
            ['code' => 'CAL-002', 'name' => 'PT Semen Tonasa', 'address' => 'Biringere, Bungoro, Pangkajene dan Kepulauan', 'phone' => '0410-321000'],
            ['code' => 'CAL-003', 'name' => 'PT Pelabuhan Indonesia Regional 4', 'address' => 'Jl. Soekarno No. 1, Makassar', 'phone' => '0411-361111'],
            ['code' => 'CAL-004', 'name' => 'PT Industri Maritim Sulawesi', 'address' => 'Kawasan Industri Makassar, Biringkanaya', 'phone' => '0411-778899'],
        ] as $definition) {
            $clients[$definition['code']] = Client::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'name' => $definition['name'],
                    'address' => $definition['address'],
                    'phone' => $definition['phone'],
                ],
            );
        }

        return $clients;
    }

    /** @param array<string, Client> $clients @return array<string, Location> */
    private function seedLocations(array $clients): array
    {
        $locations = [];

        foreach ([
            ['key' => 'office', 'name' => 'Kantor Pusat Makassar', 'type' => LocationType::Office, 'client' => null, 'address' => 'Jl. AP Pettarani No. 12, Makassar', 'latitude' => -5.1477000, 'longitude' => 119.4327000],
            ['key' => 'site_gowa', 'name' => 'Site PLTG Gowa', 'type' => LocationType::Site, 'client' => 'CAL-001', 'address' => 'Jl. Poros Malino Km. 18, Gowa', 'latitude' => -5.2485000, 'longitude' => 119.4892000],
            ['key' => 'site_tonasa', 'name' => 'Site Pabrik Tonasa', 'type' => LocationType::Site, 'client' => 'CAL-002', 'address' => 'Biringere, Bungoro, Pangkep', 'latitude' => -4.8051000, 'longitude' => 119.5435000],
            ['key' => 'site_pelindo', 'name' => 'Terminal Peti Kemas Makassar', 'type' => LocationType::Site, 'client' => 'CAL-003', 'address' => 'Jl. Nusantara Baru, Makassar', 'latitude' => -5.1167000, 'longitude' => 119.4168000],
            ['key' => 'site_maritim', 'name' => 'Workshop Industri Maritim', 'type' => LocationType::Site, 'client' => 'CAL-004', 'address' => 'Kawasan Industri Makassar, Biringkanaya', 'latitude' => -5.0891000, 'longitude' => 119.5107000],
        ] as $definition) {
            $locations[$definition['key']] = Location::query()->updateOrCreate(
                ['name' => $definition['name']],
                [
                    'client_id' => $definition['client'] !== null ? $clients[$definition['client']]->id : null,
                    'type' => $definition['type'],
                    'address' => $definition['address'],
                    'latitude' => $definition['latitude'],
                    'longitude' => $definition['longitude'],
                    'timezone' => self::TIMEZONE,
                    'is_active' => true,
                ],
            );
        }

        return $locations;
    }

    /** @param array<string, Client> $clients @param array<string, Location> $locations @return array<string, Project> */
    private function seedProjects(array $clients, array $locations): array
    {
        $projects = [];

        foreach ([
            ['code' => 'PRJ-001', 'name' => 'Kalibrasi Instrumen PLTG Gowa', 'client' => 'CAL-001', 'location' => 'site_gowa', 'type' => ProjectType::Service, 'status' => ProjectStatus::Active, 'start' => '2026-08-01', 'end' => null, 'description' => 'Kalibrasi berkala pressure gauge, flow meter, dan temperature transmitter.'],
            ['code' => 'PRJ-002', 'name' => 'Verifikasi Alat Ukur Pabrik Tonasa', 'client' => 'CAL-002', 'location' => 'site_tonasa', 'type' => ProjectType::Service, 'status' => ProjectStatus::Completed, 'start' => '2026-06-15', 'end' => '2026-09-30', 'description' => 'Verifikasi dan dokumentasi alat ukur lini produksi semen.'],
            ['code' => 'PRJ-003', 'name' => 'Preventive Maintenance Terminal Pelindo', 'client' => 'CAL-003', 'location' => 'site_pelindo', 'type' => ProjectType::Service, 'status' => ProjectStatus::Active, 'start' => '2026-09-01', 'end' => '2026-11-30', 'description' => 'Pemeriksaan dan preventive maintenance alat ukur area terminal.'],
            ['code' => 'PRJ-004', 'name' => 'Pelatihan K3 dan Kalibrasi Dasar', 'client' => 'CAL-004', 'location' => 'site_maritim', 'type' => ProjectType::Training, 'status' => ProjectStatus::Pending, 'start' => '2026-12-01', 'end' => '2026-12-05', 'description' => 'Pelatihan teknisi klien untuk pemeriksaan awal alat ukur.'],
        ] as $definition) {
            $projects[$definition['code']] = Project::query()->updateOrCreate(
                ['code' => $definition['code']],
                [
                    'client_id' => $clients[$definition['client']]->id,
                    'name' => $definition['name'],
                    'project_type' => $definition['type'],
                    'location_id' => $locations[$definition['location']]->id,
                    'description' => $definition['description'],
                    'start_date' => $definition['start'],
                    'end_date' => $definition['end'],
                    'status' => $definition['status'],
                ],
            );
        }

        return $projects;
    }

    /** @return array<string, User> */
    private function seedUsers(): array
    {
        $users = [];

        foreach ($this->people() as $definition) {
            $user = User::query()->updateOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => $definition['must_change_password'] ? 'Sementara20' : self::DEMO_PASSWORD,
                ],
            );

            $user->forceFill([
                'role' => $definition['role'],
                'is_active' => $definition['is_active'],
                'must_change_password' => $definition['must_change_password'],
                'email_verified_at' => $definition['email_verified_at']
                    ? CarbonImmutable::parse($definition['joined_at'], self::TIMEZONE)->utc()
                    : null,
            ])->save();

            $users[$definition['email']] = $user->fresh();
        }

        return $users;
    }

    /** @param array<string, User> $users @param array<string, Title> $titles @return array<string, Employee> */
    private function seedEmployees(array $users, array $titles): array
    {
        $employees = [];

        foreach ($this->people() as $definition) {
            $employee = Employee::query()->updateOrCreate(
                ['user_id' => $users[$definition['email']]->id],
                [
                    'title_id' => $titles[$definition['title']]->id,
                    'position' => $definition['position'],
                    'employee_number' => $definition['employee_number'],
                    'phone' => $definition['phone'],
                    'employment_status' => $definition['employment_status'],
                    'joined_at' => $definition['joined_at'],
                ],
            );

            $employees[$definition['email']] = $employee->load(['user', 'title']);
        }

        return $employees;
    }

    /** @param array<string, Employee> $employees @param array<string, Project> $projects @param array<string, Location> $locations */
    private function seedAttendance(array $employees, array $projects, array $locations): void
    {
        $start = CarbonImmutable::parse(self::PERIOD_START, self::TIMEZONE);
        $end = CarbonImmutable::parse(self::PERIOD_END, self::TIMEZONE);
        $skipDates = [
            'pegawai4@sanmal.test' => ['2026-11-18'],
            'pegawai7@sanmal.test' => ['2026-10-14'],
            'pegawai8@sanmal.test' => ['2026-10-21'],
        ];

        foreach ($employees as $email => $employee) {
            if (! $employee->user->is_active || $employee->user->must_change_password) {
                continue;
            }

            $joinedAt = CarbonImmutable::parse($employee->joined_at?->toDateString() ?? self::PERIOD_START, self::TIMEZONE);
            $periodStart = $joinedAt->gt($start) ? $joinedAt : $start;
            $isFieldRole = in_array($employee->title?->code, ['koordinator_lapangan', 'supervisor_lapangan', 'engineer_lapangan', 'quality_control'], true);

            for ($date = $periodStart; $date->lte($end); $date = $date->addDay()) {
                $dateString = $date->toDateString();
                $dayOfWeek = $date->dayOfWeek;

                if ($dayOfWeek === CarbonImmutable::SUNDAY || in_array($dateString, $skipDates[$email] ?? [], true)) {
                    continue;
                }

                $seed = abs(crc32($employee->id.'|'.$dateString));
                $isSaturday = $dayOfWeek === CarbonImmutable::SATURDAY;

                if ($isSaturday && (! $isFieldRole || $seed % 100 >= 35)) {
                    continue;
                }

                if ($seed % 100 < 7) {
                    continue;
                }

                $onsite = $isFieldRole && $seed % 100 < 52;
                $projectCode = $dateString <= '2026-09-30'
                    ? ($seed % 2 === 0 ? 'PRJ-002' : 'PRJ-001')
                    : ($seed % 3 === 0 ? 'PRJ-003' : 'PRJ-001');
                $project = $onsite ? $projects[$projectCode] : null;
                $locationKey = $project?->code === 'PRJ-002' ? 'site_tonasa' : ($project?->code === 'PRJ-003' ? 'site_pelindo' : 'site_gowa');
                $location = $onsite ? $locations[$locationKey] : $locations['office'];
                $workType = $onsite ? WorkType::Onsite : WorkType::Office;
                $arrivalMinute = $seed % 100 < 14
                    ? 8 * 60 + 25 + (($seed >> 4) % 42)
                    : 7 * 60 + 38 + (($seed >> 5) % 48);
                $departureMinute = $seed % 100 < 12
                    ? 18 * 60 + (($seed >> 7) % 48)
                    : 17 * 60 + (($seed >> 7) % 54);
                $clockInAt = $date->startOfDay()->addMinutes($arrivalMinute);
                $clockOutAt = $date->startOfDay()->addMinutes($departureMinute);
                $clockIn = $this->createAttendanceEvent($employee, AttendanceType::ClockIn, $workType, $location, $project, $clockInAt);

                $this->createAttendanceEvent($employee, AttendanceType::ClockOut, $workType, $location, $project, $clockOutAt, $clockIn->id);
            }
        }

        $this->createAttendanceEvent($employees['pegawai4@sanmal.test'], AttendanceType::ClockIn, WorkType::Office, $locations['office'], null, CarbonImmutable::parse('2026-11-18 07:52', self::TIMEZONE));

        $unavailableIn = $this->createAttendanceEvent(
            $employees['pegawai7@sanmal.test'],
            AttendanceType::ClockIn,
            WorkType::Office,
            null,
            null,
            CarbonImmutable::parse('2026-10-14 08:41', self::TIMEZONE),
            null,
            ['location_id' => null, 'latitude' => null, 'longitude' => null, 'accuracy_m' => null, 'location_status' => GeoLocationStatus::Unavailable, 'address_snapshot' => null, 'notes' => 'GPS tidak tersedia saat clock-in; perlu verifikasi manual.'],
        );

        $this->createAttendanceEvent(
            $employees['pegawai7@sanmal.test'],
            AttendanceType::ClockOut,
            WorkType::Office,
            null,
            null,
            CarbonImmutable::parse('2026-10-14 17:11', self::TIMEZONE),
            $unavailableIn->id,
            ['location_id' => null, 'latitude' => null, 'longitude' => null, 'accuracy_m' => null, 'location_status' => GeoLocationStatus::Unavailable, 'address_snapshot' => null, 'notes' => 'GPS tidak tersedia saat clock-out; perlu verifikasi manual.'],
        );

        $outlierIn = $this->createAttendanceEvent(
            $employees['pegawai8@sanmal.test'],
            AttendanceType::ClockIn,
            WorkType::Onsite,
            $locations['site_gowa'],
            $projects['PRJ-001'],
            CarbonImmutable::parse('2026-10-21 08:17', self::TIMEZONE),
            null,
            ['latitude' => -6.2088000, 'longitude' => 106.8456000, 'accuracy_m' => 4.50, 'notes' => 'Koordinat berada jauh dari site proyek; indikasi spoofing atau perangkat salah.'],
        );

        $this->createAttendanceEvent(
            $employees['pegawai8@sanmal.test'],
            AttendanceType::ClockOut,
            WorkType::Onsite,
            $locations['site_gowa'],
            $projects['PRJ-001'],
            CarbonImmutable::parse('2026-10-21 17:24', self::TIMEZONE),
            $outlierIn->id,
            ['latitude' => -6.2088000, 'longitude' => 106.8456000, 'accuracy_m' => 4.50, 'notes' => 'Koordinat berada jauh dari site proyek; indikasi spoofing atau perangkat salah.'],
        );
    }

    /** @param array<string, mixed> $overrides */
    private function createAttendanceEvent(Employee $employee, AttendanceType $type, WorkType $workType, ?Location $location, ?Project $project, CarbonImmutable $localTime, ?int $sessionAnchorId = null, array $overrides = []): AttendanceRecord
    {
        $recordedAt = $localTime->utc();
        $client = $project?->client;
        $seed = abs(crc32($employee->id.'|'.$localTime->toDateTimeString()));
        $values = array_merge([
            'session_anchor_id' => $sessionAnchorId,
            'source' => AttendanceRecordSource::Attendance,
            'work_type' => $workType,
            'location_id' => $location?->id,
            'project_id' => $project?->id,
            'captured_at' => $recordedAt,
            'timezone' => self::TIMEZONE,
            'timezone_source' => $workType === WorkType::Office ? TimezoneSource::OfficeFixed : TimezoneSource::GpsResolved,
            'attendance_date' => $localTime->toDateString(),
            'client_code_snapshot' => $client?->code,
            'client_name_snapshot' => $client?->name,
            'project_code_snapshot' => $project?->code,
            'project_name_snapshot' => $project?->name,
            'location_name_snapshot' => $location?->name,
            'snapshot_source' => SnapshotSource::Attendance,
            'latitude' => $location?->latitude,
            'longitude' => $location?->longitude,
            'accuracy_m' => 6 + ($seed % 2600) / 100,
            'location_status' => GeoLocationStatus::Captured,
            'address_snapshot' => $location?->address,
            'drive_backup_status' => $seed % 11 === 0 ? DriveBackupStatus::Failed : DriveBackupStatus::Verified,
            'notes' => 'Data simulasi development; bukan bukti absensi aktual.',
        ], $overrides);

        return AttendanceRecord::query()->updateOrCreate(
            ['employee_id' => $employee->id, 'type' => $type, 'recorded_at' => $recordedAt],
            $values,
        );
    }

    /** @param array<string, Employee> $employees @param array<string, User> $users */
    private function seedAttendanceCorrections(array $employees, array $users): void
    {
        foreach ([
            ['employee' => 'pegawai2@sanmal.test', 'date' => '2026-08-18', 'type' => AttendanceType::ClockIn, 'requested' => '08:02', 'status' => AttendanceCorrectionStatus::Approved, 'reason' => 'Clock-in tercatat terlambat karena sinkronisasi perangkat.', 'reviewer' => 'admin1@sanmal.test', 'note' => 'Disetujui setelah mencocokkan log perangkat.'],
            ['employee' => 'pegawai9@sanmal.test', 'date' => '2026-09-16', 'type' => AttendanceType::ClockOut, 'requested' => '17:30', 'status' => AttendanceCorrectionStatus::Pending, 'reason' => 'Lupa melakukan clock-out setelah menyelesaikan laporan site.', 'reviewer' => null, 'note' => null],
            ['employee' => 'pegawai10@sanmal.test', 'date' => '2026-10-20', 'type' => AttendanceType::ClockIn, 'requested' => '07:45', 'status' => AttendanceCorrectionStatus::Rejected, 'reason' => 'Meminta perubahan waktu masuk tanpa bukti tambahan.', 'reviewer' => 'admin3@sanmal.test', 'note' => 'Ditolak karena tidak ada log perangkat atau supervisor.'],
            ['employee' => 'pegawai24@sanmal.test', 'date' => '2026-11-06', 'type' => AttendanceType::ClockOut, 'requested' => '18:05', 'status' => AttendanceCorrectionStatus::Cancelled, 'reason' => 'Pengajuan dikirim ulang dengan waktu yang benar.', 'reviewer' => null, 'note' => null],
        ] as $definition) {
            $employee = $employees[$definition['employee']];
            $record = $this->attendanceRecord($employee, $definition['date'], $definition['type']);
            $anchor = $record?->session_anchor_id !== null ? AttendanceRecord::query()->find($record->session_anchor_id) : ($record?->type === AttendanceType::ClockIn ? $record : null);

            $correction = AttendanceCorrection::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $definition['date'])
                ->where('requested_type', $definition['type'])
                ->first() ?? new AttendanceCorrection([
                    'employee_id' => $employee->id,
                    'attendance_date' => $definition['date'],
                    'requested_type' => $definition['type'],
                ]);

            $correction->fill([
                'attendance_record_id' => $record?->id,
                'session_anchor_id' => $anchor?->id,
                'requested_recorded_at' => CarbonImmutable::parse($definition['date'].' '.$definition['requested'], self::TIMEZONE)->utc(),
                'reason' => $definition['reason'],
                'attachment_path' => $definition['status'] === AttendanceCorrectionStatus::Pending ? 'demo/attachments/koreksi-'.$employee->employee_number.'.pdf' : null,
                'status' => $definition['status'],
                'reviewed_by' => $definition['reviewer'] !== null ? $users[$definition['reviewer']]->id : null,
                'reviewed_at' => $definition['reviewer'] !== null ? CarbonImmutable::parse($definition['date'].' 18:30', self::TIMEZONE)->utc() : null,
                'decision_seen_at' => $definition['status'] === AttendanceCorrectionStatus::Pending ? null : CarbonImmutable::parse('2026-11-15 09:00', self::TIMEZONE)->utc(),
                'review_note' => $definition['note'],
            ])->save();
        }
    }

    /** @param array<string, Employee> $employees @param array<string, User> $users */
    private function seedDailyStatusCorrections(array $employees, array $users): void
    {
        foreach ([
            ['employee' => 'pegawai7@sanmal.test', 'date' => '2026-10-14', 'status' => DailyAttendanceStatus::NeedsReview, 'reason' => 'GPS tidak tersedia pada clock-in dan clock-out; menunggu klarifikasi supervisor.'],
            ['employee' => 'pegawai13@sanmal.test', 'date' => '2026-09-22', 'status' => DailyAttendanceStatus::Sick, 'reason' => 'Surat keterangan sakit diterima admin pada hari berikutnya.'],
            ['employee' => 'pegawai18@sanmal.test', 'date' => '2026-10-05', 'status' => DailyAttendanceStatus::Permission, 'reason' => 'Izin keluarga disetujui supervisor melalui komunikasi kantor.'],
            ['employee' => 'pegawai24@sanmal.test', 'date' => '2026-11-12', 'status' => DailyAttendanceStatus::Leave, 'reason' => 'Penyesuaian status karena cuti pribadi telah disetujui.'],
        ] as $definition) {
            $correction = DailyStatusCorrection::query()
                ->where('employee_id', $employees[$definition['employee']]->id)
                ->whereDate('attendance_date', $definition['date'])
                ->first() ?? new DailyStatusCorrection([
                    'employee_id' => $employees[$definition['employee']]->id,
                    'attendance_date' => $definition['date'],
                ]);

            $correction->fill([
                'status' => $definition['status'],
                'reason' => $definition['reason'],
                'created_by' => $users['admin2@sanmal.test']->id,
            ])->save();
        }
    }

    /** @param array<string, Employee> $employees @param array<string, User> $users */
    private function seedLeaveRequests(array $employees, array $users): void
    {
        $types = LeaveType::query()->pluck('id', 'code');

        foreach ([
            ['employee' => 'pegawai1@sanmal.test', 'type' => 'cuti', 'start' => '2026-08-24', 'end' => '2026-08-26', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Cuti keluarga di luar kota.', 'reviewer' => 'admin1@sanmal.test', 'note' => 'Disetujui; pekerjaan dialihkan kepada teknisi piket.'],
            ['employee' => 'pegawai3@sanmal.test', 'type' => 'izin', 'start' => '2026-09-04', 'end' => '2026-09-04', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Keperluan administrasi keluarga.', 'reviewer' => 'admin2@sanmal.test', 'note' => 'Disetujui.'],
            ['employee' => 'pegawai6@sanmal.test', 'type' => 'sakit', 'start' => '2026-09-14', 'end' => '2026-09-15', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Demam dan perlu istirahat sesuai surat dokter.', 'reviewer' => 'admin1@sanmal.test', 'note' => 'Surat keterangan diterima.'],
            ['employee' => 'pegawai7@sanmal.test', 'type' => 'cuti', 'start' => '2026-10-26', 'end' => '2026-10-30', 'status' => LeaveRequestStatus::Pending, 'reason' => 'Cuti tahunan untuk acara keluarga.', 'reviewer' => null, 'note' => null],
            ['employee' => 'pegawai8@sanmal.test', 'type' => 'izin', 'start' => '2026-08-11', 'end' => '2026-08-11', 'status' => LeaveRequestStatus::Rejected, 'reason' => 'Izin pribadi pada hari penugasan site.', 'reviewer' => 'admin2@sanmal.test', 'note' => 'Ditolak karena jadwal site tidak memiliki pengganti.'],
            ['employee' => 'pegawai12@sanmal.test', 'type' => 'cuti', 'start' => '2026-09-21', 'end' => '2026-09-25', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Cuti tahunan.', 'reviewer' => 'admin1@sanmal.test', 'note' => 'Disetujui.'],
            ['employee' => 'pegawai14@sanmal.test', 'type' => 'izin', 'start' => '2026-10-09', 'end' => '2026-10-09', 'status' => LeaveRequestStatus::Cancelled, 'reason' => 'Izin dibatalkan karena agenda berubah.', 'reviewer' => null, 'note' => null],
            ['employee' => 'pegawai16@sanmal.test', 'type' => 'sakit', 'start' => '2026-10-19', 'end' => '2026-10-20', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Pemulihan setelah pemeriksaan kesehatan.', 'reviewer' => 'admin3@sanmal.test', 'note' => 'Disetujui berdasarkan surat dokter.'],
            ['employee' => 'pegawai20@sanmal.test', 'type' => 'cuti', 'start' => '2026-11-16', 'end' => '2026-11-17', 'status' => LeaveRequestStatus::Pending, 'reason' => 'Cuti pribadi untuk urusan keluarga.', 'reviewer' => null, 'note' => null],
            ['employee' => 'pegawai25@sanmal.test', 'type' => 'izin', 'start' => '2026-11-19', 'end' => '2026-11-19', 'status' => LeaveRequestStatus::Approved, 'reason' => 'Mengantar anggota keluarga ke fasilitas kesehatan.', 'reviewer' => 'admin2@sanmal.test', 'note' => 'Disetujui dengan bukti kunjungan.'],
        ] as $definition) {
            $decidedAt = $definition['reviewer'] !== null ? CarbonImmutable::parse($definition['end'].' 17:30', self::TIMEZONE)->utc() : null;

            $leave = LeaveRequest::query()
                ->where('employee_id', $employees[$definition['employee']]->id)
                ->whereDate('start_date', $definition['start'])
                ->whereDate('end_date', $definition['end'])
                ->first() ?? new LeaveRequest([
                    'employee_id' => $employees[$definition['employee']]->id,
                    'start_date' => $definition['start'],
                    'end_date' => $definition['end'],
                ]);

            $leave->fill([
                'leave_type_id' => $types[$definition['type']],
                'reason' => $definition['reason'],
                'attachment_path' => in_array($definition['type'], ['sakit', 'cuti'], true) ? 'demo/attachments/'.$definition['employee'].'-'.$definition['start'].'.pdf' : null,
                'status' => $definition['status'],
                'decided_by' => $definition['reviewer'] !== null ? $users[$definition['reviewer']]->id : null,
                'decided_at' => $decidedAt,
                'decision_seen_at' => $definition['reviewer'] !== null && $definition['status'] !== LeaveRequestStatus::Approved ? $decidedAt : null,
                'decision_note' => $definition['note'],
            ])->save();
        }
    }

    /** @param array<string, Employee> $employees @param array<string, User> $users @param array<string, Project> $projects @param array<string, Location> $locations */
    private function seedOvertimeRequests(array $employees, array $users, array $projects, array $locations): void
    {
        foreach ([
            ['employee' => 'pegawai1@sanmal.test', 'date' => '2026-08-14', 'start' => '18:00', 'end' => '20:15', 'state' => OvertimeState::Completed, 'approval' => OvertimeApprovalStatus::Approved, 'reason' => 'Penyelesaian laporan kalibrasi sebelum serah terima.', 'reviewer' => 'admin1@sanmal.test'],
            ['employee' => 'pegawai3@sanmal.test', 'date' => '2026-09-11', 'start' => '18:30', 'end' => '21:00', 'state' => OvertimeState::Completed, 'approval' => OvertimeApprovalStatus::Approved, 'reason' => 'Pendampingan verifikasi alat ukur batch terakhir.', 'reviewer' => 'admin2@sanmal.test'],
            ['employee' => 'pegawai5@sanmal.test', 'date' => '2026-09-25', 'start' => '18:00', 'end' => '20:00', 'state' => OvertimeState::Cancelled, 'approval' => OvertimeApprovalStatus::Rejected, 'reason' => 'Penyesuaian jadwal commissioning.', 'reviewer' => 'admin3@sanmal.test'],
            ['employee' => 'pegawai7@sanmal.test', 'date' => '2026-10-02', 'start' => '18:00', 'end' => null, 'state' => OvertimeState::InProgress, 'approval' => OvertimeApprovalStatus::Approved, 'reason' => 'Pendampingan troubleshooting panel kontrol.', 'reviewer' => 'admin2@sanmal.test'],
            ['employee' => 'pegawai10@sanmal.test', 'date' => '2026-10-09', 'start' => '18:15', 'end' => null, 'state' => OvertimeState::AwaitingPhoto, 'approval' => OvertimeApprovalStatus::Approved, 'reason' => 'Penyelesaian checklist inspeksi malam.', 'reviewer' => 'admin1@sanmal.test'],
            ['employee' => 'pegawai13@sanmal.test', 'date' => '2026-10-30', 'start' => '18:00', 'end' => null, 'state' => OvertimeState::Cancelled, 'approval' => OvertimeApprovalStatus::Rejected, 'reason' => 'Kebutuhan lembur dibatalkan oleh klien.', 'reviewer' => 'admin3@sanmal.test'],
            ['employee' => 'pegawai4@sanmal.test', 'date' => '2026-11-18', 'start' => '18:30', 'end' => null, 'state' => OvertimeState::NeedsReview, 'approval' => OvertimeApprovalStatus::Pending, 'reason' => 'Clock-out utama belum tercatat setelah pekerjaan site.', 'reviewer' => null],
            ['employee' => 'pegawai24@sanmal.test', 'date' => '2026-11-20', 'start' => '18:00', 'end' => '19:45', 'state' => OvertimeState::Completed, 'approval' => OvertimeApprovalStatus::Approved, 'reason' => 'Penyelesaian dokumentasi serah terima pekerjaan.', 'reviewer' => 'admin1@sanmal.test'],
        ] as $definition) {
            $employee = $employees[$definition['employee']];
            $scheduledStart = CarbonImmutable::parse($definition['date'].' '.$definition['start'], self::TIMEZONE);
            $scheduledEnd = $definition['end'] !== null ? CarbonImmutable::parse($definition['date'].' '.$definition['end'], self::TIMEZONE) : null;
            $clockIn = $this->attendanceRecord($employee, $definition['date'], AttendanceType::ClockIn);

            if ($clockIn === null) {
                $clockIn = $this->createAttendanceEvent($employee, AttendanceType::ClockIn, WorkType::Office, $locations['office'], null, CarbonImmutable::parse($definition['date'].' 08:00', self::TIMEZONE));
            }

            $startRecord = null;
            $clockOut = $this->attendanceRecord($employee, $definition['date'], AttendanceType::ClockOut);

            if (in_array($definition['state'], [OvertimeState::Completed, OvertimeState::InProgress], true)) {
                $project = $definition['employee'] === 'pegawai24@sanmal.test' ? $projects['PRJ-003'] : null;
                $location = $project?->code === 'PRJ-003' ? $locations['site_pelindo'] : $locations['office'];
                $startRecord = $this->createAttendanceEvent($employee, AttendanceType::OvertimeStart, $project !== null ? WorkType::Onsite : WorkType::Office, $location, $project, $scheduledStart, $clockIn->id, ['snapshot_source' => SnapshotSource::ClockIn, 'timezone_source' => TimezoneSource::SessionAnchor]);
            }

            if ($definition['state'] === OvertimeState::Completed && $clockOut === null && $scheduledEnd !== null) {
                $clockOut = $this->createAttendanceEvent($employee, AttendanceType::ClockOut, $startRecord?->work_type ?? WorkType::Office, $startRecord?->location, $startRecord?->project, $scheduledEnd, $clockIn->id);
            }

            $decidedAt = $definition['reviewer'] !== null ? $scheduledStart->subDay()->utc() : null;
            $completedAt = $definition['state'] === OvertimeState::Completed && $scheduledEnd !== null ? $scheduledEnd->utc() : null;

            $overtime = OvertimeRequest::query()
                ->where('employee_id', $employee->id)
                ->whereDate('session_date', $definition['date'])
                ->where('scheduled_start_at', $scheduledStart->utc())
                ->first() ?? new OvertimeRequest([
                    'employee_id' => $employee->id,
                    'session_date' => $definition['date'],
                    'scheduled_start_at' => $scheduledStart->utc(),
                ]);

            $overtime->fill([
                'clock_in_record_id' => $clockIn->id,
                'start_record_id' => $startRecord?->id,
                'clock_out_record_id' => $clockOut?->id,
                'reason' => $definition['reason'],
                'scheduled_end_at' => $scheduledEnd?->utc(),
                'timezone' => self::TIMEZONE,
                'state' => $definition['state'],
                'approval_status' => $definition['approval'],
                'photo_confirmed_at' => in_array($definition['state'], [OvertimeState::Completed, OvertimeState::InProgress], true) ? $scheduledStart->subMinutes(2)->utc() : null,
                'reminder_sent_at' => $definition['state'] === OvertimeState::AwaitingPhoto ? $scheduledStart->subMinutes(30)->utc() : null,
                'start_due_notified_at' => $definition['state'] === OvertimeState::AwaitingPhoto ? $scheduledStart->addMinutes(10)->utc() : null,
                'completed_at' => $completedAt,
                'cancelled_at' => $definition['state'] === OvertimeState::Cancelled ? $scheduledStart->subHours(2)->utc() : null,
                'decided_by' => $definition['reviewer'] !== null ? $users[$definition['reviewer']]->id : null,
                'decided_at' => $decidedAt,
                'decision_seen_at' => $definition['reviewer'] !== null ? $decidedAt : null,
                'decision_note' => $definition['reviewer'] !== null ? 'Keputusan demo untuk pengujian alur admin.' : null,
                'photo_exception_reason' => $definition['state'] === OvertimeState::NeedsReview ? 'Clock-out utama tidak tersedia.' : null,
                'finalization_source' => $definition['state'] === OvertimeState::Completed ? OvertimeFinalizationSource::Actual : null,
                'final_start_at' => $definition['state'] === OvertimeState::Completed ? $scheduledStart->utc() : null,
                'final_end_at' => $definition['state'] === OvertimeState::Completed ? $scheduledEnd?->utc() : null,
                'finalization_reason' => $definition['state'] === OvertimeState::Completed ? 'Waktu aktual dari event absensi.' : null,
                'finalized_by' => $definition['state'] === OvertimeState::Completed ? $users['admin1@sanmal.test']->id : null,
                'finalized_at' => $definition['state'] === OvertimeState::Completed ? $scheduledEnd?->utc() : null,
            ])->save();
        }
    }

    /** @param array<string, Employee> $employees @param array<string, User> $users */
    private function seedAttendanceFindings(array $employees, array $users): void
    {
        foreach ([
            ['employee' => 'pegawai4@sanmal.test', 'date' => '2026-11-18', 'rule' => 'missing_clock_out', 'status' => AttendanceFindingStatus::Open, 'note' => null],
            ['employee' => 'pegawai7@sanmal.test', 'date' => '2026-10-14', 'rule' => 'gps_unavailable', 'status' => AttendanceFindingStatus::InReview, 'note' => null],
            ['employee' => 'pegawai8@sanmal.test', 'date' => '2026-10-21', 'rule' => 'gps_outlier', 'status' => AttendanceFindingStatus::Resolved, 'note' => 'Pegawai mengonfirmasi perangkat menggunakan lokasi lama; ditandai selesai untuk demo.'],
            ['employee' => 'pegawai10@sanmal.test', 'date' => '2026-10-20', 'rule' => 'late_clock_in', 'status' => AttendanceFindingStatus::Dismissed, 'note' => 'Toleransi keterlambatan disetujui supervisor.'],
        ] as $definition) {
            $employee = $employees[$definition['employee']];
            $anchor = $this->attendanceRecord($employee, $definition['date'], AttendanceType::ClockIn);

            if ($anchor === null) {
                continue;
            }

            $reviewedAt = $definition['status'] === AttendanceFindingStatus::Open ? null : CarbonImmutable::parse($definition['date'].' 18:00', self::TIMEZONE)->utc();
            $reviewer = $definition['status'] === AttendanceFindingStatus::Open ? null : $users['admin2@sanmal.test'];

            AttendanceFinding::query()->updateOrCreate(
                ['rule_key' => $definition['rule'], 'session_anchor_id' => $anchor->id],
                [
                    'employee_id' => $employee->id,
                    'rule_version' => 1,
                    'context_date' => $definition['date'],
                    'priority' => AttendanceFindingPriority::Normal,
                    'status' => $definition['status'],
                    'first_detected_at' => CarbonImmutable::parse($definition['date'].' 18:05', self::TIMEZONE)->utc(),
                    'last_detected_at' => CarbonImmutable::parse($definition['date'].' 18:20', self::TIMEZONE)->utc(),
                    'reviewed_at' => $reviewedAt,
                    'reviewed_by' => $reviewer?->id,
                    'resolved_at' => $definition['status'] === AttendanceFindingStatus::Resolved ? $reviewedAt : null,
                    'dismissed_at' => $definition['status'] === AttendanceFindingStatus::Dismissed ? $reviewedAt : null,
                    'closure_reason' => $definition['note'],
                    'snapshot' => ['source' => 'demo_seeder', 'distance_check' => $definition['rule'] === 'gps_outlier'],
                ],
            );
        }
    }

    /** @param array<string, User> $users */
    private function seedAccountStates(array $users): void
    {
        EmployeeAccountActivation::query()->updateOrCreate(
            ['user_id' => $users['pegawai20@sanmal.test']->id],
            ['token_hash' => hash('sha256', 'demo-activation-pegawai20'), 'expires_at' => CarbonImmutable::parse('2026-11-25 23:59', self::TIMEZONE)->utc(), 'consumed_at' => null],
        );
    }

    /** @param array<string, User> $users */
    private function seedPasswordResetRequests(array $users): void
    {
        foreach ([
            ['email' => 'pegawai6@sanmal.test', 'status' => PasswordResetRequestStatus::Pending, 'reviewer' => null, 'reviewedAt' => null, 'note' => 'Menunggu verifikasi identitas melalui supervisor.', 'token' => null, 'expiresAt' => null, 'usedAt' => null],
            ['email' => 'pegawai7@sanmal.test', 'status' => PasswordResetRequestStatus::Approved, 'reviewer' => 'admin2@sanmal.test', 'reviewedAt' => '2026-11-19 10:15', 'note' => 'Identitas dikonfirmasi melalui telepon kantor.', 'token' => 'demo-reset-approved-pegawai7', 'expiresAt' => '2026-11-24 10:15', 'usedAt' => null],
            ['email' => 'pegawai8@sanmal.test', 'status' => PasswordResetRequestStatus::Used, 'reviewer' => 'admin1@sanmal.test', 'reviewedAt' => '2026-11-10 09:00', 'note' => 'Reset berhasil digunakan oleh pegawai.', 'token' => null, 'expiresAt' => '2026-11-11 09:00', 'usedAt' => '2026-11-10 09:18'],
            ['email' => 'pegawai9@sanmal.test', 'status' => PasswordResetRequestStatus::Rejected, 'reviewer' => 'admin3@sanmal.test', 'reviewedAt' => '2026-11-08 14:30', 'note' => 'Ditolak karena permintaan tidak berasal dari kanal resmi.', 'token' => null, 'expiresAt' => null, 'usedAt' => null],
            ['email' => 'pegawai10@sanmal.test', 'status' => PasswordResetRequestStatus::Expired, 'reviewer' => 'admin1@sanmal.test', 'reviewedAt' => '2026-10-20 11:00', 'note' => 'Tautan tidak digunakan sampai batas waktu.', 'token' => null, 'expiresAt' => '2026-10-21 11:00', 'usedAt' => null],
        ] as $definition) {
            PasswordResetRequest::query()->updateOrCreate(
                ['user_id' => $users[$definition['email']]->id],
                [
                    'status' => $definition['status'],
                    'reviewed_by' => $definition['reviewer'] !== null ? $users[$definition['reviewer']]->id : null,
                    'reviewed_at' => $definition['reviewedAt'] !== null ? CarbonImmutable::parse($definition['reviewedAt'], self::TIMEZONE)->utc() : null,
                    'review_note' => $definition['note'],
                    'token_hash' => $definition['token'] !== null ? hash('sha256', $definition['token']) : null,
                    'expires_at' => $definition['expiresAt'] !== null ? CarbonImmutable::parse($definition['expiresAt'], self::TIMEZONE)->utc() : null,
                    'used_at' => $definition['usedAt'] !== null ? CarbonImmutable::parse($definition['usedAt'], self::TIMEZONE)->utc() : null,
                ],
            );
        }
    }

    /** @param array<string, User> $users @param array<string, Employee> $employees */
    private function seedAuditLogs(array $users, array $employees): void
    {
        $entries = [
            ['actor' => 'admin1@sanmal.test', 'target' => $employees['pegawai20@sanmal.test']->user, 'action' => 'employee.created', 'new' => ['employee_number' => 'EMP-020', 'must_change_password' => true]],
            ['actor' => 'admin2@sanmal.test', 'target' => $employees['pegawai7@sanmal.test']->user, 'action' => 'password_reset.approved', 'new' => ['request_status' => 'approved', 'expires_at' => '2026-11-24T10:15:00+08:00']],
            ['actor' => 'admin2@sanmal.test', 'target' => $employees['pegawai7@sanmal.test'], 'action' => 'attendance.status_corrected', 'new' => ['status' => 'needs_review', 'attendance_date' => '2026-10-14']],
            ['actor' => 'admin3@sanmal.test', 'target' => $employees['pegawai8@sanmal.test'], 'action' => 'attendance_finding.review_started', 'new' => ['rule_key' => 'gps_outlier', 'status' => 'in_review']],
            ['actor' => 'admin1@sanmal.test', 'target' => $employees['pegawai1@sanmal.test'], 'action' => 'leave.approved', 'new' => ['start_date' => '2026-08-24', 'end_date' => '2026-08-26']],
        ];

        foreach ($entries as $entry) {
            $target = $entry['target'];

            if (AuditLog::query()->where('action', $entry['action'])->where('auditable_type', $target->getMorphClass())->where('auditable_id', $target->getKey())->exists()) {
                continue;
            }

            AuditLog::query()->create([
                'user_id' => $users[$entry['actor']]->id,
                'action' => $entry['action'],
                'auditable_type' => $target->getMorphClass(),
                'auditable_id' => $target->getKey(),
                'old_values' => null,
                'new_values' => $entry['new'],
                'ip_address' => '10.20.30.'.$users[$entry['actor']]->id,
                'user_agent' => 'SanMal Demo Seeder/1.0',
            ]);
        }

        $inactiveUser = $employees['pegawai21@sanmal.test']->user;
        $hasDeactivationTransition = AuditLog::query()
            ->where('action', 'employee.updated')
            ->where('auditable_type', $inactiveUser->getMorphClass())
            ->where('auditable_id', $inactiveUser->getKey())
            ->get(['old_values', 'new_values'])
            ->contains(function (AuditLog $log): bool {
                $oldValues = $log->old_values;
                $newValues = $log->new_values;

                return is_array($oldValues)
                    && is_array($newValues)
                    && in_array($oldValues['is_active'] ?? null, [true, 1, '1'], true)
                    && in_array($newValues['is_active'] ?? null, [false, 0, '0'], true);
            });

        if (! $hasDeactivationTransition) {
            AuditLog::query()->create([
                'user_id' => $users['admin2@sanmal.test']->id,
                'action' => 'employee.updated',
                'auditable_type' => $inactiveUser->getMorphClass(),
                'auditable_id' => $inactiveUser->getKey(),
                'old_values' => ['is_active' => true],
                'new_values' => ['is_active' => false],
                'ip_address' => '10.20.30.'.$users['admin2@sanmal.test']->id,
                'user_agent' => 'SanMal Demo Seeder/1.0',
            ]);
        }
    }

    /** @param array<string, User> $users */
    private function seedNotifications(array $users): void
    {
        foreach ([
            ['id' => '00000000-0000-4000-8000-000000000001', 'email' => 'pegawai1@sanmal.test', 'type' => 'leave.approved', 'data' => ['title' => 'Pengajuan cuti disetujui', 'message' => 'Pengajuan cuti 24–26 Agustus 2026 telah disetujui.'], 'read_at' => null],
            ['id' => '00000000-0000-4000-8000-000000000002', 'email' => 'pegawai6@sanmal.test', 'type' => 'password_reset.pending', 'data' => ['title' => 'Reset password sedang ditinjau', 'message' => 'Permintaan reset password menunggu verifikasi admin.'], 'read_at' => null],
            ['id' => '00000000-0000-4000-8000-000000000003', 'email' => 'pegawai7@sanmal.test', 'type' => 'attendance.finding', 'data' => ['title' => 'Absensi perlu klarifikasi', 'message' => 'Admin sedang meninjau anomali GPS pada 14 Oktober 2026.'], 'read_at' => '2026-11-15 08:00:00'],
            ['id' => '00000000-0000-4000-8000-000000000004', 'email' => 'admin2@sanmal.test', 'type' => 'overtime.pending', 'data' => ['title' => 'Pengajuan lembur baru', 'message' => 'Terdapat pengajuan lembur yang menunggu persetujuan.'], 'read_at' => null],
        ] as $notification) {
            DB::table('notifications')->updateOrInsert(
                ['id' => $notification['id']],
                [
                    'type' => $notification['type'],
                    'notifiable_type' => $users[$notification['email']]->getMorphClass(),
                    'notifiable_id' => $users[$notification['email']]->id,
                    'data' => json_encode($notification['data'], JSON_THROW_ON_ERROR),
                    'read_at' => $notification['read_at'],
                    'created_at' => '2026-11-20 12:00:00',
                    'updated_at' => '2026-11-20 12:00:00',
                ],
            );
        }
    }

    private function attendanceRecord(Employee $employee, string $date, AttendanceType $type): ?AttendanceRecord
    {
        return AttendanceRecord::query()->where('employee_id', $employee->id)->whereDate('attendance_date', $date)->where('type', $type)->oldest('id')->first();
    }

    /**
     * @return list<array{email: string, name: string, role: UserRole, position: string, employee_number: string, title: string, joined_at: string, phone: string, employment_status: EmploymentStatus, is_active: bool, must_change_password: bool, email_verified_at: bool}>
     */
    private function people(): array
    {
        return [
            ['email' => 'admin1@sanmal.test', 'name' => 'Rina Kurniawati', 'role' => UserRole::Admin, 'position' => AdminPosition::StaffAdministration->value, 'employee_number' => 'EMP-101', 'title' => 'staf_administrasi', 'joined_at' => '2022-08-15', 'phone' => '081344560101', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'admin2@sanmal.test', 'name' => 'Muhammad Ilham', 'role' => UserRole::Admin, 'position' => AdminPosition::Supervisor->value, 'employee_number' => 'EMP-102', 'title' => 'supervisor_lapangan', 'joined_at' => '2021-04-12', 'phone' => '081344560102', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'admin3@sanmal.test', 'name' => 'Nabila Putri', 'role' => UserRole::Admin, 'position' => AdminPosition::Supervisor->value, 'employee_number' => 'EMP-103', 'title' => 'supervisor_lapangan', 'joined_at' => '2024-01-08', 'phone' => '081344560103', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai1@sanmal.test', 'name' => 'Dimas Pratama', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-001', 'title' => 'teknisi', 'joined_at' => '2024-02-12', 'phone' => '081234560001', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai2@sanmal.test', 'name' => 'Rizky Saputra', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-002', 'title' => 'teknisi', 'joined_at' => '2024-04-08', 'phone' => '081234560002', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai3@sanmal.test', 'name' => 'Fajar Nugraha', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-003', 'title' => 'teknisi', 'joined_at' => '2024-07-15', 'phone' => '081234560003', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai4@sanmal.test', 'name' => 'Andi Firmansyah', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-004', 'title' => 'teknisi', 'joined_at' => '2024-10-01', 'phone' => '081234560004', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai5@sanmal.test', 'name' => 'Budi Santoso', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-005', 'title' => 'teknisi', 'joined_at' => '2025-01-06', 'phone' => '081234560005', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai6@sanmal.test', 'name' => 'Rian Kurniawan', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-006', 'title' => 'teknisi', 'joined_at' => '2025-02-17', 'phone' => '081234560006', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai7@sanmal.test', 'name' => 'Ilham Maulana', 'role' => UserRole::Employee, 'position' => EmployeePosition::ProjectCoordinator->value, 'employee_number' => 'EMP-007', 'title' => 'koordinator_lapangan', 'joined_at' => '2025-04-14', 'phone' => '081234560007', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai8@sanmal.test', 'name' => 'Agus Setiawan', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-008', 'title' => 'teknisi', 'joined_at' => '2025-06-02', 'phone' => '081234560008', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai9@sanmal.test', 'name' => 'Wahyu Hidayat', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-009', 'title' => 'teknisi', 'joined_at' => '2025-08-11', 'phone' => '081234560009', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai10@sanmal.test', 'name' => 'Rizal Ramadhan', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-010', 'title' => 'teknisi', 'joined_at' => '2025-10-20', 'phone' => '081234560010', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai11@sanmal.test', 'name' => 'Arif Wibowo', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-011', 'title' => 'teknisi', 'joined_at' => '2026-01-05', 'phone' => '081234560011', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai12@sanmal.test', 'name' => 'Yoga Prasetyo', 'role' => UserRole::Employee, 'position' => EmployeePosition::ProjectCoordinator->value, 'employee_number' => 'EMP-012', 'title' => 'koordinator_lapangan', 'joined_at' => '2026-02-16', 'phone' => '081234560012', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai13@sanmal.test', 'name' => 'Hendra Gunawan', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-013', 'title' => 'quality_control', 'joined_at' => '2026-03-09', 'phone' => '081234560013', 'employment_status' => EmploymentStatus::Probation, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai14@sanmal.test', 'name' => 'Rangga Permana', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-014', 'title' => 'engineer_lapangan', 'joined_at' => '2026-04-06', 'phone' => '081234560014', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai15@sanmal.test', 'name' => 'Aldi Firmansyah', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-015', 'title' => 'teknisi', 'joined_at' => '2026-06-15', 'phone' => '081234560015', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai16@sanmal.test', 'name' => 'Nur Aisyah', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-016', 'title' => 'quality_control', 'joined_at' => '2024-03-18', 'phone' => '081234560016', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai17@sanmal.test', 'name' => 'Syahrul Ramadhan', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-017', 'title' => 'engineer_lapangan', 'joined_at' => '2024-09-23', 'phone' => '081234560017', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai18@sanmal.test', 'name' => 'Maya Salsabila', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-018', 'title' => 'quality_control', 'joined_at' => '2025-03-03', 'phone' => '081234560018', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai19@sanmal.test', 'name' => 'Fikri Akbar', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-019', 'title' => 'engineer_lapangan', 'joined_at' => '2025-07-21', 'phone' => '081234560019', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai20@sanmal.test', 'name' => 'Siti Rahmawati', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-020', 'title' => 'teknisi', 'joined_at' => '2026-11-01', 'phone' => '081234560020', 'employment_status' => EmploymentStatus::Probation, 'is_active' => true, 'must_change_password' => true, 'email_verified_at' => false],
            ['email' => 'pegawai21@sanmal.test', 'name' => 'Bintang Aditya', 'role' => UserRole::Employee, 'position' => EmployeePosition::ProjectCoordinator->value, 'employee_number' => 'EMP-021', 'title' => 'koordinator_lapangan', 'joined_at' => '2023-05-15', 'phone' => '081234560021', 'employment_status' => EmploymentStatus::Contract, 'is_active' => false, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai22@sanmal.test', 'name' => 'Melati Anggraini', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-022', 'title' => 'drafter_teknik', 'joined_at' => '2026-01-19', 'phone' => '081234560022', 'employment_status' => EmploymentStatus::Permanent, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai23@sanmal.test', 'name' => 'Yusuf Maulana', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-023', 'title' => 'teknisi', 'joined_at' => '2026-09-14', 'phone' => '081234560023', 'employment_status' => EmploymentStatus::Internship, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai24@sanmal.test', 'name' => 'Nanda Prakoso', 'role' => UserRole::Employee, 'position' => EmployeePosition::ProjectCoordinator->value, 'employee_number' => 'EMP-024', 'title' => 'koordinator_lapangan', 'joined_at' => '2026-05-11', 'phone' => '081234560024', 'employment_status' => EmploymentStatus::Contract, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
            ['email' => 'pegawai25@sanmal.test', 'name' => 'Putri Maharani', 'role' => UserRole::Employee, 'position' => EmployeePosition::Technician->value, 'employee_number' => 'EMP-025', 'title' => 'teknisi', 'joined_at' => '2026-07-06', 'phone' => '081234560025', 'employment_status' => EmploymentStatus::Internship, 'is_active' => true, 'must_change_password' => false, 'email_verified_at' => true],
        ];
    }
}
