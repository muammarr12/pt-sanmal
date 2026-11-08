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
];
