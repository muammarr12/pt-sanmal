<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Open Attendance Session Detection
    |--------------------------------------------------------------------------
    |
    | This is an operational review threshold, not a working-hours policy or
    | an official maximum duration. Keep it configurable until company policy
    | explicitly defines working hours and overtime boundaries.
    |
    */
    'open_session_threshold_hours' => (int) env('ATTENDANCE_OPEN_SESSION_THRESHOLD_HOURS', 12),

    /*
    |--------------------------------------------------------------------------
    | Attendance & Overtime Operational Thresholds
    |--------------------------------------------------------------------------
    |
    | Operational review thresholds for regular sessions, overtime sessions,
    | minimum session duration, and automatic overtime duration flags.
    |
    */
    'max_regular_session_hours' => (int) env('ATTENDANCE_MAX_REGULAR_SESSION_HOURS', 10),
    'max_overtime_session_hours' => (int) env('ATTENDANCE_MAX_OVERTIME_SESSION_HOURS', 16),
    'min_session_duration_minutes' => (int) env('ATTENDANCE_MIN_SESSION_DURATION_MINUTES', 60),
    'max_overtime_duration_hours' => (int) env('ATTENDANCE_MAX_OVERTIME_DURATION_HOURS', 4),
];
