<?php

namespace App\Http\Controllers;

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceExportProfile;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Filters\Attendance\AttendanceRecordFilter;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Services\Reporting\AttendanceReportBuilder;
use App\Support\Reporting\AsyncExportDispatcher;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAttendanceExportController extends Controller
{
    public function export(Request $request): BinaryFileResponse|RedirectResponse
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
            'include_photos' => ['nullable', 'boolean'],
            'async' => ['nullable', 'boolean'],
        ]);

        $timezone = (string) config('sanmal.reporting_timezone');
        $today = Carbon::now($timezone)->startOfDay();
        $filterData = AttendanceFilterData::fromArray($filters);

        if ($filterData->from === null && $filterData->to === null) {
            $filterData = $filterData->withDateRange($today->copy()->startOfMonth()->toDateString(), $today->toDateString());
        }

        $from = $filterData->from ?? $today->toDateString();
        $to = $filterData->to ?? $from;
        $start = Carbon::parse($from, $timezone)->startOfDay();
        $end = Carbon::parse($to, $timezone)->startOfDay();

        // Hitung estimasi berdasarkan jumlah event aktual yang cocok dengan filter, bukan pegawai x hari.
        $estimatedEvents = (new AttendanceRecordFilter($filterData))
            ->apply(AttendanceRecord::query(), $timezone)
            ->count();

        $includePhotos = $request->boolean('include_photos', false);

        if (AsyncExportDispatcher::shouldQueue($request->boolean('async'), $estimatedEvents)) {
            if ($estimatedEvents === 0) {
                return EmptyExportGuard::redirectIfEmpty(0);
            }

            return AsyncExportDispatcher::dispatch(
                $request->user(),
                'attendance_admin',
                'Log Kehadiran ('.$start->format('d/m/Y').' – '.$end->format('d/m/Y').')',
                [
                    ...$filters,
                    'from' => $from,
                    'to' => $to,
                    'include_photos' => $includePhotos,
                ],
            );
        }

        $employeeQuery = ($filters['employee_id'] ?? null)
            ? Employee::query()->whereKey((int) $filters['employee_id'])->with(['user', 'title'])
            : Employee::query()->with(['user', 'title']);

        $builder = app(AttendanceReportBuilder::class);
        $workbook = $builder->build(
            $employeeQuery,
            $start,
            $end,
            $timezone,
            $filterData,
            includePhotos: $includePhotos,
            profile: AttendanceExportProfile::AdminAttendance,
        );

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($builder->primaryRowCount())) {
            return $emptyRedirect;
        }

        $fileName = ReportFileName::admin('kehadiran', ReportFileName::period($start, $end));

        $response = Excel::download($workbook, $fileName);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }
}
