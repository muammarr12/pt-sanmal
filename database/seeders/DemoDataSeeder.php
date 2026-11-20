<?php

namespace Database\Seeders;

use App\Enums\AdminPosition;
use App\Enums\AttendanceType;
use App\Enums\EmployeePosition;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Models\Title;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    private const TIMEZONE = 'Asia/Makassar';
    private const PERIOD_START = '2026-09-01';
    private const PERIOD_END = '2026-11-19';

    public function run(): void
    {
        if (! app()->environment('local') && ! app()->environment('testing')) {
            return;
        }

        DB::transaction(function () {
            $this->seedLeaveTypes();
            $titles = $this->seedTitles();
            $client = $this->seedClient();
            $office = $this->seedOfficeLocation();
            $site = $this->seedSiteLocation($client);
            $project = $this->seedProject($client, $site);

            $users = $this->seedUsers();
            $employees = $this->seedEmployees($users, $titles);

            $this->seedAttendance($employees, $project, $office, $site);
            $this->seedLeaveRequests($employees, $users);
            $this->seedOvertimeRequests($employees, $project);
        });
    }

    private function seedLeaveTypes(): void
    {
        $now = now();

        foreach ([
            ['code' => 'izin', 'name' => 'Izin'],
            ['code' => 'sakit', 'name' => 'Sakit'],
            ['code' => 'cuti', 'name' => 'Cuti'],
        ] as $type) {
            LeaveType::query()->updateOrInsert(
                ['code' => $type['code']],
                ['name' => $type['name'], 'is_active' => true, 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }

    private function seedTitles(): array
    {
        $titles = [];

        foreach ([
            'Teknisi',
            'Koordinator Lapangan',
            'Staf Administrasi',
            'Supervisor Lapangan',
        ] as $name) {
            $titles[] = Title::query()->firstOrCreate(['name' => $name], ['is_active' => true]);
        }

        return $titles;
    }

    private function seedClient(): Client
    {
        return Client::query()->firstOrCreate(
            ['code' => 'CAL-001'],
            [
                'name' => 'PT Kalibrasi Indonesia',
                'address' => 'Jl. Sultan Hasanuddin No. 88, Makassar',
                'phone' => '0411-123456',
            ],
        );
    }

    private function seedOfficeLocation(): Location
    {
        return Location::query()->firstOrCreate(
            ['name' => 'Kantor Pusat Makassar'],
            [
                'type' => 'office',
                'address' => 'Jl. Sultan Hasanuddin No. 88, Makassar',
                'latitude' => -5.1477000,
                'longitude' => 119.4327000,
                'timezone' => self::TIMEZONE,
                'is_active' => true,
            ],
        );
    }

    private function seedSiteLocation(Client $client): Location
    {
        return Location::query()->firstOrCreate(
            ['name' => 'Site Proyek Kalibrasi Gowa'],
            [
                'client_id' => $client->id,
                'type' => 'site',
                'address' => 'Jl. Perintis Kemerdekaan, Gowa',
                'latitude' => -5.1400000,
                'longitude' => 119.4100000,
                'timezone' => self::TIMEZONE,
                'is_active' => true,
            ],
        );
    }

    private function seedProject(Client $client, Location $site): Project
    {
        return Project::query()->firstOrCreate(
            ['code' => 'PRJ-001'],
            [
                'client_id' => $client->id,
                'name' => 'Proyek Kalibrasi Instalasi Industri',
                'project_type' => ProjectType::Service,
                'location_id' => $site->id,
                'status' => ProjectStatus::Active,
                'start_date' => '2026-08-01',
                'description' => 'Kalibrasi alat ukur industri untuk klien di Gowa.',
            ],
        );
    }

    /**
     * Membuat 2 admin dan 20 pegawai. Semua password: "password".
     * Superadmin sengaja tidak dibuat di sini.
     *
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $people = [
            // Admins
            ['Andi Administrasi', 'admin1@sanmal.test', UserRole::Admin, AdminPosition::StaffAdministration->value, 'EMP-101'],
            ['Sari Pemantau', 'admin2@sanmal.test', UserRole::Admin, AdminPosition::Supervisor->value, 'EMP-102'],
            // Employees
            ['Dimas Pratama', 'pegawai1@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-001'],
            ['Rizky Saputra', 'pegawai2@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-002'],
            ['Fajar Nugraha', 'pegawai3@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-003'],
            ['Andi Firmansyah', 'pegawai4@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-004'],
            ['Budi Santoso', 'pegawai5@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-005'],
            ['Rian Kurniawan', 'pegawai6@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-006'],
            ['Ilham Maulana', 'pegawai7@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-007'],
            ['Agus Setiawan', 'pegawai8@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-008'],
            ['Wahyu Hidayat', 'pegawai9@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-009'],
            ['Rizal Ramadhan', 'pegawai10@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-010'],
            ['Arif Wibowo', 'pegawai11@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-011'],
            ['Yoga Prasetyo', 'pegawai12@sanmal.test', UserRole::Employee, EmployeePosition::ProjectCoordinator->value, 'EMP-012'],
            ['Hendra Gunawan', 'pegawai13@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-013'],
            ['Rangga Permana', 'pegawai14@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-014'],
            ['Aldi Firmansyah', 'pegawai15@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-015'],
            ['Doni Kurnia', 'pegawai16@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-016'],
            ['Rafi Akbar', 'pegawai17@sanmal.test', UserRole::Employee, EmployeePosition::ProjectCoordinator->value, 'EMP-017'],
            ['Bagas Maulana', 'pegawai18@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-018'],
            ['Maya Sari', 'pegawai19@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-019'],
            ['Dewi Lestari', 'pegawai20@sanmal.test', UserRole::Employee, EmployeePosition::Technician->value, 'EMP-020'],
        ];

        $users = [];

        foreach ($people as [$name, $email, $role, $position, $number]) {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => 'password',
                ]);
            }

            $user->forceFill([
                'role' => $role,
                'is_active' => true,
                'must_change_password' => false,
                'email_verified_at' => now(),
            ])->save();

            $users[$email] = $user;
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, Employee>
     */
    private function seedEmployees(array $users, array $titles): array
    {
        $data = [
            // Admins
            'admin1@sanmal.test' => ['EMP-101', AdminPosition::StaffAdministration->value, $titles[2], '2023-01-15', '081234560101'],
            'admin2@sanmal.test' => ['EMP-102', AdminPosition::Supervisor->value, $titles[3], '2023-03-10', '081234560102'],
            // Employees
            'pegawai1@sanmal.test' => ['EMP-001', EmployeePosition::Technician->value, $titles[0], '2024-02-12', '081234560001'],
            'pegawai2@sanmal.test' => ['EMP-002', EmployeePosition::Technician->value, $titles[0], '2024-04-08', '081234560002'],
            'pegawai3@sanmal.test' => ['EMP-003', EmployeePosition::Technician->value, $titles[0], '2024-07-15', '081234560003'],
            'pegawai4@sanmal.test' => ['EMP-004', EmployeePosition::Technician->value, $titles[0], '2024-10-01', '081234560004'],
            'pegawai5@sanmal.test' => ['EMP-005', EmployeePosition::Technician->value, $titles[0], '2025-01-06', '081234560005'],
            'pegawai6@sanmal.test' => ['EMP-006', EmployeePosition::Technician->value, $titles[0], '2025-02-17', '081234560006'],
            'pegawai7@sanmal.test' => ['EMP-007', EmployeePosition::Technician->value, $titles[0], '2025-04-14', '081234560007'],
            'pegawai8@sanmal.test' => ['EMP-008', EmployeePosition::Technician->value, $titles[0], '2025-06-02', '081234560008'],
            'pegawai9@sanmal.test' => ['EMP-009', EmployeePosition::Technician->value, $titles[0], '2025-08-11', '081234560009'],
            'pegawai10@sanmal.test' => ['EMP-010', EmployeePosition::Technician->value, $titles[0], '2025-10-20', '081234560010'],
            'pegawai11@sanmal.test' => ['EMP-011', EmployeePosition::Technician->value, $titles[0], '2026-01-05', '081234560011'],
            'pegawai12@sanmal.test' => ['EMP-012', EmployeePosition::ProjectCoordinator->value, $titles[1], '2026-02-16', '081234560012'],
            'pegawai13@sanmal.test' => ['EMP-013', EmployeePosition::Technician->value, $titles[0], '2026-03-09', '081234560013'],
            'pegawai14@sanmal.test' => ['EMP-014', EmployeePosition::Technician->value, $titles[0], '2026-04-06', '081234560014'],
            'pegawai15@sanmal.test' => ['EMP-015', EmployeePosition::Technician->value, $titles[0], '2026-06-15', '081234560015'],
            'pegawai16@sanmal.test' => ['EMP-016', EmployeePosition::Technician->value, $titles[0], '2026-07-06', '081234560016'],
            'pegawai17@sanmal.test' => ['EMP-017', EmployeePosition::ProjectCoordinator->value, $titles[1], '2026-08-03', '081234560017'],
            'pegawai18@sanmal.test' => ['EMP-018', EmployeePosition::Technician->value, $titles[0], '2026-09-14', '081234560018'],
            'pegawai19@sanmal.test' => ['EMP-019', EmployeePosition::Technician->value, $titles[0], '2026-09-01', '081234560019'],
            'pegawai20@sanmal.test' => ['EMP-020', EmployeePosition::Technician->value, $titles[0], '2026-09-01', '081234560020'],
        ];

        $employees = [];

        foreach ($data as $email => [$number, $position, $title, $joinedAt, $phone]) {
            $user = $users[$email];

            $employee = Employee::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'position' => $position,
                    'title_id' => $title->id,
                    'employee_number' => $number,
                    'phone' => $phone,
                    'employment_status' => 'active',
                    'joined_at' => $joinedAt,
                ],
            );

            $employees[$email] = $employee;
        }

        return $employees;
    }

    /**
     * Membuat data absensi (clock_in + clock_out) dari 1 September hingga 19 November 2026
     * dengan pola nyaman: senin-jumat, sedikit kelewatan, kadang onsite, beberapa absensi.
     *
     * @param  array<string, Employee>  $employees
     */
    private function seedAttendance(array $employees, Project $project, Location $office, Location $site): void
    {
        $start = CarbonImmutable::parse(self::PERIOD_START, self::TIMEZONE);
        $end = CarbonImmutable::parse(self::PERIOD_END, self::TIMEZONE);

        foreach ($employees as $email => $employee) {
            $joinedAt = CarbonImmutable::parse(
                $employee->joined_at?->toDateString() ?? self::PERIOD_START,
                self::TIMEZONE,
            );

            $periodStart = $joinedAt->gt($start) ? $joinedAt : $start;

            $isFieldRole = str_contains(
                mb_strtolower($employee->title?->name ?? ''),
                'koordinator',
            );

            for ($date = $periodStart; $date->lte($end); $date = $date->addDay()) {
                $dayOfWeek = $date->dayOfWeek;

                if ($dayOfWeek === CarbonImmutable::SUNDAY) {
                    continue;
                }

                $isSaturday = $dayOfWeek === CarbonImmutable::SATURDAY;

                // Sabtu hanya untuk koordinator lapangan, dan tidak tiap sabtu.
                if ($isSaturday && (! $isFieldRole || crc32($employee->id . '|' . $date) % 100 >= 30)) {
                    continue;
                }

                // ~6% hari tanpa absen (sakit, izin, atau absen tanpa keterangan).
                if (crc32($employee->id . '|' . $date->toDateString()) % 100 < 6) {
                    continue;
                }

                $dailySeed = crc32($employee->id . '|' . $date->toDateString());

                // Lokasi & tipe kerja: koordinator lebih sering onsite.
                $onsite = $isFieldRole && $dailySeed % 100 < 35;
                $location = $onsite ? $site : $office;
                $workType = $onsite ? WorkType::Onsite : WorkType::Office;

                // Masuk: 07:45-08:30 normal, ~12% kelewatan 08:30-09:30.
                $isLate = $dailySeed % 100 < 12;
                $arrivalMinute = $isLate
                    ? 8 * 60 + 30 + (int) (($dailySeed >> 4) % 60)
                    : 7 * 60 + 45 + (int) (($dailySeed >> 5) % 45);

                // Pulang: 17:00-18:00 normal, ~10% lebih lama 18:00-19:00.
                $isLateOut = $dailySeed % 100 < 10;
                $departureMinute = $isLateOut
                    ? 18 * 60 + (int) (($dailySeed >> 7) % 60)
                    : 17 * 60 + (int) (($dailySeed >> 7) % 60);

                $clockInAt = $date->startOfDay()->addMinutes($arrivalMinute);
                $clockOutAt = $date->startOfDay()->addMinutes($departureMinute);

                $clockIn = $this->createAttendanceEvent(
                    $employee,
                    AttendanceType::ClockIn,
                    $workType,
                    $location,
                    $onsite ? $project : null,
                    $clockInAt,
                );

                $this->createAttendanceEvent(
                    $employee,
                    AttendanceType::ClockOut,
                    $workType,
                    $location,
                    $onsite ? $project : null,
                    $clockOutAt,
                    $clockIn->id,
                );
            }
        }
    }

    private function createAttendanceEvent(
        Employee $employee,
        AttendanceType $type,
        WorkType $workType,
        Location $location,
        ?Project $project,
        CarbonImmutable $localTime,
        ?int $sessionAnchorId = null,
    ): AttendanceRecord {
        $recordedAt = $localTime->utc();
        $client = $project?->client;

        $attributes = [
            'employee_id' => $employee->id,
            'type' => $type,
            'recorded_at' => $recordedAt,
        ];

        $values = [
            'session_anchor_id' => $sessionAnchorId,
            'source' => 'attendance',
            'work_type' => $workType,
            'location_id' => $location->id,
            'project_id' => $project?->id,
            'captured_at' => $recordedAt,
            'timezone' => self::TIMEZONE,
            'timezone_source' => $workType === WorkType::Office ? 'office_fixed' : 'gps_resolved',
            'attendance_date' => $localTime->toDateString(),
            'client_code_snapshot' => $client?->code,
            'client_name_snapshot' => $client?->name,
            'project_code_snapshot' => $project?->code,
            'project_name_snapshot' => $project?->name,
            'location_name_snapshot' => $location->name,
            'snapshot_source' => 'attendance',
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'accuracy_m' => 8 + (crc32($employee->id . '|' . $localTime->toDateTimeString()) % 2800) / 100,
            'location_status' => 'captured',
            'address_snapshot' => $location->address,
            'notes' => 'Data simulasi development; bukan bukti absensi aktual.',
        ];

        return AttendanceRecord::query()->firstOrCreate($attributes, $values);
    }

    /**
     * Membuat beberapa permohonan cuti/izin/sakit dengan status bervariasi.
     *
     * @param  array<string, Employee>  $employees
     * @param  array<string, User>  $users
     */
    private function seedLeaveRequests(array $employees, array $users): void
    {
        $leaveTypes = LeaveType::query()->pluck('id', 'code');

        $requests = [
            // [email, leave_type_code, start, end, reason, status, decided_by_email]
            ['pegawai1@sanmal.test', 'cuti', '2026-09-21', '2026-09-25', 'Cuti tahunan bersama keluarga.', LeaveRequestStatus::Approved->value, 'admin1@sanmal.test'],
            ['pegawai3@sanmal.test', 'sakit', '2026-10-02', '2026-10-02', 'Demam tinggi, sudah konsultasi dokter.', LeaveRequestStatus::Approved->value, 'admin1@sanmal.test'],
            ['pegawai5@sanmal.test', 'izin', '2026-10-10', '2026-10-10', 'Acara keluarga penting di luar kota.', LeaveRequestStatus::Pending->value, null],
            ['pegawai8@sanmal.test', 'cuti', '2026-10-15', '2026-10-16', 'Cuti pribadi dua hari.', LeaveRequestStatus::Rejected->value, 'admin2@sanmal.test'],
            ['pegawai12@sanmal.test', 'izin', '2026-11-03', '2026-11-03', 'Izin mengurus administrasi pribadi.', LeaveRequestStatus::Approved->value, 'admin2@sanmal.test'],
            ['pegawai15@sanmal.test', 'sakit', '2026-11-12', '2026-11-13', 'Sakit migrain, perlu istirahat.', LeaveRequestStatus::Pending->value, null],
            ['pegawai18@sanmal.test', 'cuti', '2026-11-16', '2026-11-18', 'Cuti akhir tahun.', LeaveRequestStatus::Pending->value, null],
        ];

        foreach ($requests as [$email, $typeCode, $start, $end, $reason, $status, $decidedByEmail]) {
            $employee = $employees[$email] ?? null;
            if ($employee === null) {
                continue;
            }

            $leaveTypeId = $leaveTypes[$typeCode] ?? null;
            if ($leaveTypeId === null) {
                continue;
            }

            $decidedBy = null;
            $decidedAt = null;
            $decisionNote = null;

            if ($decidedByEmail !== null && isset($users[$decidedByEmail])) {
                $decidedBy = $users[$decidedByEmail]->id;
                $decidedAt = now();
                $decisionNote = 'Disetujui oleh admin.';
            }

            LeaveRequest::query()->firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveTypeId,
                    'start_date' => $start,
                    'end_date' => $end,
                ],
                [
                    'reason' => $reason,
                    'status' => $status,
                    'decided_by' => $decidedBy,
                    'decided_at' => $decidedAt,
                    'decision_note' => $decisionNote,
                ],
            );
        }
    }

    /**
     * Membuat beberapa pengajuan lembur dengan status bervariasi.
     *
     * @param  array<string, Employee>  $employees
     */
    private function seedOvertimeRequests(array $employees, Project $project): void
    {
        $periodStartUtc = CarbonImmutable::parse(self::PERIOD_START, self::TIMEZONE)->utc();
        $periodEndUtc = CarbonImmutable::parse(self::PERIOD_END, self::TIMEZONE)->utc()->endOfDay();

        $clockOutRecords = AttendanceRecord::query()
            ->where('type', AttendanceType::ClockOut)
            ->where('recorded_at', '>=', $periodStartUtc)
            ->where('recorded_at', '<=', $periodEndUtc)
            ->get()
            ->groupBy('employee_id');

        $requests = [
            // [email, session_date, scheduled_start, scheduled_end, reason, state, approval_status]
            ['pegawai1@sanmal.test', '2026-09-04', '18:00', '20:00', 'Menyeleksi alat kalibrasi yang rusak.', OvertimeState::Completed->value, OvertimeApprovalStatus::Approved->value],
            ['pegawai3@sanmal.test', '2026-09-11', '17:30', '19:30', 'Melengkapi laporan harian proyek.', OvertimeState::Completed->value, OvertimeApprovalStatus::Approved->value],
            ['pegawai5@sanmal.test', '2026-09-18', '17:00', null, 'Menunggu sampel dari klien.', OvertimeState::Scheduled->value, OvertimeApprovalStatus::Pending->value],
            ['pegawai7@sanmal.test', '2026-10-02', '18:00', '21:00', 'Kalibrasi mendesak di site Gowa.', OvertimeState::InProgress->value, OvertimeApprovalStatus::Approved->value],
            ['pegawai10@sanmal.test', '2026-10-09', '17:30', null, 'Menunggu konfirmasi foto.', OvertimeState::AwaitingPhoto->value, OvertimeApprovalStatus::Pending->value],
            ['pegawai12@sanmal.test', '2026-10-16', '18:00', '20:00', 'Supervisi onsite proyek.', OvertimeState::Completed->value, OvertimeApprovalStatus::Approved->value],
            ['pegawai15@sanmal.test', '2026-11-06', '17:00', null, 'Lembur rutin akhir bulan.', OvertimeState::Scheduled->value, OvertimeApprovalStatus::Pending->value],
            ['pegawai18@sanmal.test', '2026-11-13', '18:00', '19:00', 'Selesai dokumentasi.', OvertimeState::Cancelled->value, OvertimeApprovalStatus::Rejected->value],
        ];

        foreach ($requests as [$email, $sessionDate, $scheduledStart, $scheduledEnd, $reason, $state, $approvalStatus]) {
            $employee = $employees[$email] ?? null;
            if ($employee === null) {
                continue;
            }

            $startLocal = CarbonImmutable::parse($sessionDate . ' ' . $scheduledStart, self::TIMEZONE);
            $startUtc = $startLocal->utc();

            $endUtc = null;
            if ($scheduledEnd !== null) {
                $endUtc = CarbonImmutable::parse($sessionDate . ' ' . $scheduledEnd, self::TIMEZONE)->utc();
            }

            // Cari clock_out record terdekat setelah scheduled_start untuk di-link.
            $employeeClockOuts = $clockOutRecords->get($employee->id, collect());
            $clockOutRecord = $employeeClockOuts
                ->where('recorded_at', '>=', $startUtc)
                ->sortBy('recorded_at')
                ->first();

            $now = now();
            $isCompleted = $state === OvertimeState::Completed->value;
            $isInProgress = $state === OvertimeState::InProgress->value;
            $isCancelled = $state === OvertimeState::Cancelled->value;

            OvertimeRequest::query()->firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'session_date' => $sessionDate,
                    'scheduled_start_at' => $startUtc,
                ],
                [
                    'clock_out_record_id' => $clockOutRecord?->id,
                    'reason' => $reason,
                    'scheduled_end_at' => $endUtc,
                    'timezone' => self::TIMEZONE,
                    'state' => $state,
                    'approval_status' => $approvalStatus,
                    'photo_confirmed_at' => ($isCompleted || $isInProgress) ? $now : null,
                    'completed_at' => $isCompleted ? $now : null,
                    'cancelled_at' => $isCancelled ? $now : null,
                ],
            );
        }
    }
}
