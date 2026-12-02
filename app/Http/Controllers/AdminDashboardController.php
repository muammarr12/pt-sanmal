<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Services\Employee\EmployeeDashboardAggregationService;
use App\Support\Attendance\AttendanceDateFilter;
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
            'today' => now()->locale('id')->translatedFormat('l, d F Y'),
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
                'today' => now()->locale('id')->translatedFormat('l, d F Y'),
                'employeeDashboard' => $employee
                    ? $employeeDashboardService->forEmployee($employee)
                    : null,
            ]);
        }

        $reportingTimezone = (string) config('sanmal.reporting_timezone', 'Asia/Makassar');
        $today = now($reportingTimezone)->toDateString();
        $employees = Employee::query()
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->with(['user:id,name,role', 'title'])
            ->get();

        $daily = $statusService->forEmployeesDateRange($employees, $today, $today, $reportingTimezone);
        $counts = collect($daily)->map(fn ($days) => $days[$today]['status'] ?? 'no_record')->countBy();

        $attentionPriority = [
            DailyAttendanceStatus::NeedsReview->value => 1,
            DailyAttendanceStatus::Incomplete->value => 2,
            DailyAttendanceStatus::NoRecord->value => 3,
        ];

        $allAttention = $employees
            ->map(function (Employee $employee) use ($daily, $today, $attentionPriority): ?array {
                $day = $daily[$employee->id][$today];
                $statusValue = $day['status'];

                if (! isset($attentionPriority[$statusValue])) {
                    return null;
                }

                $statusEnum = DailyAttendanceStatus::from($statusValue);
                $position = $employee->title !== null
                    ? $employee->title->name
                    : $employee->positionLabel();

                return [
                    'employee' => $employee,
                    'name' => $employee->user->name,
                    'employeeNumber' => $employee->employee_number,
                    'position' => $position,
                    'status' => $statusEnum,
                    'reason' => $day['reason'],
                    'priority' => $attentionPriority[$statusValue],
                ];
            })
            ->filter()
            ->sortBy([
                ['priority', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $recentAttendanceQuery = AttendanceRecord::query()->with(['employee.user', 'location', 'project', 'approvedCorrection']);
        AttendanceDateFilter::applyInTimezone($recentAttendanceQuery, $today, $today, $reportingTimezone);
        $recentAttendance = $recentAttendanceQuery
            ->latest('recorded_at')
            ->limit(8)
            ->get();

        $timezoneLabel = match ($reportingTimezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $reportingTimezone,
        };

        return view('pages::dashboard', [
            'isManager' => true,
            'activeEmployees' => $employees->count(),
            'presentToday' => $counts->get('present', 0),
            'incompleteToday' => $counts->get('incomplete', 0),
            'noRecordToday' => $counts->get('no_record', 0),
            'needsReviewToday' => $counts->get('needs_review', 0),
            'onLeaveToday' => $counts->get('leave', 0) + $counts->get('permission', 0) + $counts->get('sick', 0),
            'pendingLeave' => LeaveRequest::query()->where('status', LeaveRequestStatus::Pending)->count(),
            'pendingOvertime' => OvertimeRequest::query()->where('approval_status', OvertimeApprovalStatus::Pending)->count(),
            'pendingCorrections' => AttendanceCorrection::query()->where('status', AttendanceCorrectionStatus::Pending)->count(),
            'pendingPasswordResets' => PasswordResetRequest::query()->where('status', PasswordResetRequestStatus::Pending)->count(),
            'attentionEmployees' => $allAttention->take(6)->values(),
            'attentionTotal' => $allAttention->count(),
            'recentAttendance' => $recentAttendance,
            'today' => Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y'),
            'todayDate' => $today,
            'reportingTimezone' => $reportingTimezone,
            'timezoneLabel' => $timezoneLabel,
        ]);
    }
}
