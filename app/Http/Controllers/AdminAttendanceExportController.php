<?php

namespace App\Http\Controllers;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Models\Employee;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAttendanceExportController extends Controller
{
    public function export(Request $request): BinaryFileResponse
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

        $employeeIds = $filters['employee_id'] ?? null
            ? [(int) $filters['employee_id']]
            : Employee::query()->pluck('id')->all();

        $builder = app(AttendanceReportBuilder::class);
        $employeeQuery = Employee::query()
            ->whereIn('id', $employeeIds)
            ->with('user');

        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            config('sanmal.reporting_timezone'),
            $filterData,
        );

        $fileName = ReportFileName::admin('kehadiran', ReportFileName::period($start, $end));

        $response = Excel::download(
            $workbook,
            $fileName,
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
