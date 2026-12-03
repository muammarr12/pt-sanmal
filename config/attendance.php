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
    | Forgotten Clock-Out Corrections
    |--------------------------------------------------------------------------
    |
    | When disabled, a forgotten clock-out cannot be submitted or approved
    | while the employee still has an active attendance session. Existing
    | approved corrections remain readable regardless of this setting.
    |
    */
    'allow_forgot_clock_out_when_active' => (bool) env('ATTENDANCE_ALLOW_FORGOT_CLOCK_OUT_WHEN_ACTIVE', false),
];
