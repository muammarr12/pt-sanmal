<?php

use App\Enums\UserRole;
use App\Http\Controllers\AdminAttendanceCorrectionController;
use App\Http\Controllers\AdminAttendanceExportController;
use App\Http\Controllers\AdminAuditLogController;
use App\Http\Controllers\AdminClientController;
use App\Http\Controllers\AdminDailyAttendanceController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminEmployeeController;
use App\Http\Controllers\AdminLeaveRequestController;
use App\Http\Controllers\AdminLocationController;
use App\Http\Controllers\AdminLocationGeocodingController;
use App\Http\Controllers\AdminLocationMapTileController;
use App\Http\Controllers\AdminOvertimeRequestController;
use App\Http\Controllers\AdminPasswordResetRequestController;
use App\Http\Controllers\AdminProjectController;
use App\Http\Controllers\AttendanceCorrectionController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\AttendanceReverseGeocodeController;
use App\Http\Controllers\AttendanceSelfieController;
use App\Http\Controllers\AttendanceSelfieDriveController;
use App\Http\Controllers\EmployeeAccountActivationController;
use App\Http\Controllers\EmployeePasswordResetController;
use App\Http\Controllers\FirstPasswordChangeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OvertimeRequestController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::get('aktivasi-akun/{token}', [EmployeeAccountActivationController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('employee-activation.show');
Route::post('aktivasi-akun/{token}', [EmployeeAccountActivationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('employee-activation.store');

Route::get('ajukan-reset-password', [EmployeePasswordResetController::class, 'createRequest'])->name('password-reset.request.create');
Route::post('ajukan-reset-password', [EmployeePasswordResetController::class, 'storeRequest'])
    ->middleware('throttle:3,1')
    ->name('password-reset.request.store');
Route::get('reset-password-disetujui/{token}', [EmployeePasswordResetController::class, 'show'])->name('password-reset.show');
Route::post('reset-password-disetujui/{token}', [EmployeePasswordResetController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('password-reset.store');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('ganti-password-awal', [FirstPasswordChangeController::class, 'create'])->name('account.password.first-change');
    Route::post('ganti-password-awal', [FirstPasswordChangeController::class, 'store'])->name('account.password.first-change.store');
});

Route::middleware(['auth', 'auth.session', EnsureUserIsActive::class, EnsurePasswordIsChanged::class])->group(function () {
    Route::get('dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('dashboard-saya', [AdminDashboardController::class, 'myDashboard'])->name('my-dashboard');
    Route::get('profil/{user}/foto', ProfilePhotoController::class)->name('profile-photo.show');
    Route::livewire('profil', 'pages::employee.employee-profile')->name('profile.edit');
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::redirect('profil-pegawai', '/profil')->name('employee-profile.edit');
    Route::livewire('absensi', 'pages::employee.attendance')->name('attendance');
    Route::get('absensi/reverse-geocode', AttendanceReverseGeocodeController::class)
        ->middleware('throttle:30,1')
        ->name('attendance.reverse-geocode');
    Route::get('riwayat-absensi', [AttendanceHistoryController::class, 'index'])->name('attendance-history.index');
    Route::get('riwayat-absensi/ekspor', [AttendanceHistoryController::class, 'export'])->name('attendance-history.export');
    Route::get('riwayat-absensi/{record}/foto', [AttendanceSelfieController::class, 'showForEmployee'])->name('attendance-history.selfie');
    Route::get('riwayat-absensi/{record}/foto/download', [AttendanceSelfieController::class, 'downloadForEmployee'])->name('attendance-history.selfie.download');

    Route::get('koreksi-absensi/buat', [AttendanceCorrectionController::class, 'create'])->name('attendance-corrections.create');
    Route::post('koreksi-absensi', [AttendanceCorrectionController::class, 'store'])->name('attendance-corrections.store');
    Route::patch('koreksi-absensi/{attendanceCorrection}/batalkan', [AttendanceCorrectionController::class, 'cancel'])->name('attendance-corrections.cancel');

    Route::get('permohonan', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
    Route::get('permohonan/ekspor', [LeaveRequestController::class, 'export'])->name('leave-requests.export');
    Route::get('permohonan/buat', [LeaveRequestController::class, 'create'])->name('leave-requests.create');
    Route::post('permohonan', [LeaveRequestController::class, 'store'])->name('leave-requests.store');
    Route::patch('permohonan/{leaveRequest}/batalkan', [LeaveRequestController::class, 'cancel'])->name('leave-requests.cancel');

    Route::get('lembur', [OvertimeRequestController::class, 'index'])->name('overtime-requests.index');
    Route::post('lembur', [OvertimeRequestController::class, 'store'])->name('overtime-requests.store');
    Route::patch('lembur/{overtimeRequest}/batalkan', [OvertimeRequestController::class, 'cancel'])->name('overtime-requests.cancel');

    // Halaman pengelolaan: admin dan superadmin saja.
    Route::middleware(EnsureUserHasRole::using(UserRole::Admin, UserRole::Superadmin))
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::livewire('kehadiran', 'pages::admin.kehadiran')->name('kehadiran');
            Route::get('kehadiran/ekspor', [AdminAttendanceExportController::class, 'export'])->name('kehadiran.export');
            Route::get('kehadiran/{record}/selfie', [AttendanceSelfieController::class, 'show'])->name('attendance.selfie');
            Route::get('kehadiran/{record}/selfie/download', [AttendanceSelfieController::class, 'download'])->name('attendance.selfie.download');
            Route::post('kehadiran/{record}/selfie/backup', [AttendanceSelfieDriveController::class, 'store'])->name('attendance.selfie.backup');
            Route::delete('kehadiran/{record}/selfie/local', [AttendanceSelfieDriveController::class, 'destroyLocal'])->name('attendance.selfie.delete-local');
            Route::post('kehadiran/{record}/koreksi-waktu', [AdminAttendanceCorrectionController::class, 'correctTimestamp'])->name('kehadiran.correct-timestamp');

            Route::resource('clients', AdminClientController::class)->except(['destroy']);
            Route::get('locations/address-autocomplete', [AdminLocationGeocodingController::class, 'autocomplete'])
                ->middleware('throttle:60,1')
                ->name('locations.address-autocomplete');
            Route::get('locations/google-maps/resolve', [AdminLocationGeocodingController::class, 'resolveGoogleMapsUrl'])\n                ->middleware('throttle:10,1')\n                ->name('locations.google-maps.resolve');\n            Route::get('locations/address-reverse', [AdminLocationGeocodingController::class, 'reverse'])
                ->middleware('throttle:30,1')
                ->name('locations.address-reverse');
            Route::get('locations/map-tiles/{z}/{x}/{y}.png', AdminLocationMapTileController::class)
                ->whereNumber('z')
                ->whereNumber('x')
                ->whereNumber('y')
                ->middleware('throttle:180,1')
                ->name('locations.map-tile');

            Route::resource('locations', AdminLocationController::class)->except(['destroy']);
            Route::resource('projects', AdminProjectController::class)->except(['destroy']);

            // Pembuatan akun pegawai baru: Superadmin saja. Admin tetap mengelola pegawai yang sudah ada.
            Route::resource('pegawai', AdminEmployeeController::class)
                ->parameters(['pegawai' => 'employee'])
                ->names('employees')
                ->only(['index', 'edit', 'update']);

            Route::middleware(EnsureUserHasRole::using(UserRole::Superadmin))->group(function () {
                Route::get('pegawai/create', [AdminEmployeeController::class, 'create'])->name('employees.create');
                Route::post('pegawai', [AdminEmployeeController::class, 'store'])->name('employees.store');
            });

            Route::post('pegawai/{employee}/password-sementara', [AdminEmployeeController::class, 'revealTemporaryPassword'])
                ->middleware('throttle:10,1')
                ->name('employees.temporary-password');
            Route::post('pegawai/{employee}/kirim-aktivasi', [AdminEmployeeController::class, 'resendActivation'])
                ->middleware('throttle:5,1')
                ->name('employees.resend-activation');
            Route::post('pegawai/{employee}/rotasi-password-sementara', [AdminEmployeeController::class, 'rotateTemporaryPassword'])
                ->middleware('throttle:5,1')
                ->name('employees.rotate-temporary-password');

            Route::get('koreksi-absensi', [AdminAttendanceCorrectionController::class, 'index'])
                ->name('attendance-corrections.index');
            Route::get('koreksi-absensi/{attendanceCorrection}', [AdminAttendanceCorrectionController::class, 'show'])
                ->name('attendance-corrections.show');
            Route::get('koreksi-absensi/{attendanceCorrection}/lampiran', [AdminAttendanceCorrectionController::class, 'attachment'])
                ->name('attendance-corrections.attachment');
            Route::post('koreksi-absensi/{attendanceCorrection}/keputusan', [AdminAttendanceCorrectionController::class, 'decide'])
                ->name('attendance-corrections.decide');

            Route::get('permintaan-reset-password', [AdminPasswordResetRequestController::class, 'index'])
                ->name('password-reset-requests.index');
            Route::post('permintaan-reset-password/{passwordResetRequest}/setujui', [AdminPasswordResetRequestController::class, 'approve'])
                ->middleware('throttle:10,1')
                ->name('password-reset-requests.approve');
            Route::post('permintaan-reset-password/{passwordResetRequest}/tolak', [AdminPasswordResetRequestController::class, 'reject'])
                ->name('password-reset-requests.reject');

            Route::get('audit-log', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

            Route::get('permohonan', [AdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
            Route::get('permohonan/{leaveRequest}', [AdminLeaveRequestController::class, 'show'])->name('leave-requests.show');
            Route::get('permohonan/{leaveRequest}/lampiran', [AdminLeaveRequestController::class, 'downloadAttachment'])->name('leave-requests.attachment');
            Route::post('permohonan/{leaveRequest}/keputusan', [AdminLeaveRequestController::class, 'decide'])->name('leave-requests.decide');

            Route::get('lembur', [AdminOvertimeRequestController::class, 'index'])->name('overtime-requests.index');
            Route::get('lembur/{overtimeRequest}', [AdminOvertimeRequestController::class, 'show'])->name('overtime-requests.show');
            Route::post('lembur/{overtimeRequest}/keputusan', [AdminOvertimeRequestController::class, 'decide'])->name('overtime-requests.decide');
            Route::post('lembur/{overtimeRequest}/finalisasi', [AdminOvertimeRequestController::class, 'finalize'])->name('overtime-requests.finalize');
            Route::post('lembur/{overtimeRequest}/pengecualian-foto', [AdminOvertimeRequestController::class, 'allowClockOutWithoutPhoto'])->name('overtime-requests.photo-exception');

            Route::livewire('rekap-harian', 'pages::admin.daily-attendance')->name('daily-attendance');
            Route::post('rekap-harian/koreksi', [AdminDailyAttendanceController::class, 'correctDailyStatus'])->name('daily-attendance.correct');
            Route::get('rekap-harian/export', [AdminDailyAttendanceController::class, 'exportMonth'])->name('daily-attendance.export');
        });
});

Route::fallback(function () {
    return auth()->check() ? abort(404) : redirect()->route('login');
});

require __DIR__.'/settings.php';
