<?php

namespace App\Http\Controllers;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Jobs\ExportAttendanceReport;
use App\Models\Employee;
use App\Support\ReportFileName;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AdminAttendanceExportController extends Controller
{
    public function export(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'search' => ['nullable', 'string', 'max:255'],
            'attendance_type' => ['nullable', Rule::enum(AttendanceType::class)],
            'work_type' => ['nullable', Rule::enum(WorkType::class)],
        ]);

        $today = Carbon::now(config('sanmal.reporting_timezone'))->startOfDay();
        $filterData = AttendanceFilterData::fromArray($filters);

        if ($filterData->from === null && $filterData->to === null) {
            $filterData = $filterData->withDateRange($today->copy()->startOfMonth()->toDateString(), $today->toDateString());
        }

        $from = $filterData->from ?? $today->toDateString();
        $to = $filterData->to ?? $from;
        $start = Carbon::parse($from, config('sanmal.reporting_timezone'))->startOfDay();
        $end = Carbon::parse($to, config('sanmal.reporting_timezone'))->startOfDay();

        $employeeIds = $filters['employee_id'] !== null
            ? [(int) $filters['employee_id']]
            : Employee::query()->pluck('id')->all();

        ExportAttendanceReport::dispatch(
            filterData: [
                'from' => $filterData->from,
                'to' => $filterData->to,
                'employee_id' => $filterData->employeeId,
                'client_id' => $filterData->clientId,
                'location_id' => $filterData->locationId,
                'project_id' => $filterData->projectId,
                'search' => $filterData->search,
                'attendance_type' => $filterData->attendanceType,
                'work_type' => $filterData->workType,
            ],
            employeeIds: $employeeIds,
            startDate: $from,
            endDate: $to,
            reportingTimezone: config('sanmal.reporting_timezone'),
            reportType: 'kehadiran',
            adminUserId: $request->user()->id,
        );

        return response()->json([
            'message' => 'Export kehadiran sedang diproses di latar belakang. Anda akan menerima notifikasi saat file siap diunduh.',
        ])->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
    }
}
