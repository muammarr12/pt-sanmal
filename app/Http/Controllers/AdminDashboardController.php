<?php

namespace App\Http\Controllers;

use App\Enums\AppTimezone;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Services\Employee\EmployeeDashboardAggregationService;
use App\Support\Attendance\AttendanceDateFilter;
use App\Support\DisplayDateTime;
use App\Support\IndonesianDate;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function myDashboard(EmployeeDashboardAggregationService $employeeDashboardService): View
    {
        $user = auth()->user();
        $employee = $user->employee;

        abort_unless($user->isManager() && $employee, 404);

        return view('pages::dashboard', [
            'isManager' => false,
            'today' => IndonesianDate::format(now(DisplayDateTime::timezone()), 'l, d F Y'),
            'employeeDashboard' => $employeeDashboardService->forEmployee($employee),
        ]);
    }

    public function __invoke(
        DailyAttendanceStatusService $statusService,
        EmployeeDashboardAggregationService $employeeDashboardService,
    ): View {
        $user = auth()->user();

        if (! $user->isManager()) {
            $employee = $user->employee;

            return view('pages::dashboard', [
                'isManager' => false,
                'today' => IndonesianDate::format(now(DisplayDateTime::timezone()), 'l, d F Y'),
                'employeeDashboard' => $employee
                    ? $employeeDashboardService->forEmployee($employee)
                    : null,
            ]);
        }

        $reportingTimezone = (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
        $now = now($reportingTimezone);
        $today = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $employees = Employee::query()
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->with('user:id,name,role')
            ->get();

        $monthlyDaily = $statusService->forEmployeesDateRange($employees, $monthStart, $today, null);
        $counts = collect($monthlyDaily)->map(fn ($days) => $days[$today]['status'] ?? 'no_record')->countBy();

        $allNeedsReview = $employees
            ->flatMap(function (Employee $employee) use ($monthlyDaily): array {
                $joinedAt = $employee->joined_at?->toDateString();
                $position = $employee->positionLabel();

                $items = [];

                foreach ($monthlyDaily[$employee->id] ?? [] as $date => $day) {
                    if ($joinedAt !== null && $date < $joinedAt) {
                        continue;
                    }

                    if ($day['status'] !== DailyAttendanceStatus::NeedsReview->value) {
                        continue;
                    }

                    $dateCarbon = Carbon::parse($date);
                    $dateCarbon->locale('id');

                    $items[] = [
                        'employee' => $employee,
                        'name' => $employee->user->name,
                        'employeeNumber' => $employee->employee_number,
                        'position' => $position,
                        'date' => $date,
                        'dateLabel' => $dateCarbon->translatedFormat('d M Y'),
                        'status' => DailyAttendanceStatus::NeedsReview,
                        'reason' => $day['reason'],
                    ];
                }

                return $items;
            })
            ->sort(function (array $left, array $right): int {
                $dateOrder = $right['date'] <=> $left['date'];

                return $dateOrder !== 0
                    ? $dateOrder
                    : strcasecmp($left['name'], $right['name']);
            })
            ->values();

        $recentAttendanceQuery = AttendanceRecord::query()->with(['employee.user', 'approvedCorrection']);
        AttendanceDateFilter::applyInTimezone($recentAttendanceQuery, $today, $today, $reportingTimezone);
        $recentAttendance = $recentAttendanceQuery
            ->latest('recorded_at')
            ->limit(8)
            ->get();

        $timezoneLabel = AppTimezone::tryFromString($reportingTimezone)?->abbreviation() ?? $reportingTimezone;

        // Metrik dashboard dikomposisi sekali sebagai satu array: dikonsumsi blade
        // via injeksi @js yang aman, sementara spread-nya menjaga variabel individual
        // tetap tersedia untuk props komponen overview.
        $metrics = [
            'activeEmployees' => $employees->count(),
            'presentToday' => $counts->get('present', 0),
            'incompleteToday' => $counts->get('incomplete', 0),
            'noRecordToday' => $counts->get('no_record', 0),
            'needsReviewToday' => $counts->get('needs_review', 0),
            'onLeaveToday' => $counts->get('leave', 0) + $counts->get('permission', 0) + $counts->get('sick', 0),
            'pendingLeave' => LeaveRequest::query()->where('status', LeaveRequestStatus::Pending)->count(),
            'pendingOvertime' => OvertimeRequest::query()->where('approval_status', OvertimeApprovalStatus::Pending)->count(),
            'pendingPasswordResets' => PasswordResetRequest::query()->where('status', PasswordResetRequestStatus::Pending)->count(),
        ];

        return view('pages::dashboard', [
            'isManager' => true,
            'metrics' => $metrics,
            ...$metrics,
            'needsReviewItems' => $allNeedsReview->take(6)->values(),
            'needsReviewCount' => $allNeedsReview->count(),
            'recentAttendance' => $recentAttendance,
            'today' => IndonesianDate::format(Carbon::parse($today), 'l, d F Y'),
            'todayDate' => $today,
            'reportingTimezone' => $reportingTimezone,
            'timezoneLabel' => $timezoneLabel,
        ]);
    }
}
