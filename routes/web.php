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
use App\Http\Controllers\AdminOvertimeRequestController;
use App\Http\Controllers\AdminPasswordResetRequestController;
use App\Http\Controllers\AdminPengajuanController;
use App\Http\Controllers\AdminPengajuanExportController;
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
use App\Livewire\Employee\AttendancePage;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use Illuminate\Http\Request;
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
    Route::livewire('profil', 'pages::employee.profil')->name('profile.edit');
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifikasi.index');
    Route::delete('notifikasi', [NotificationController::class, 'destroyAll'])->name('notifikasi.destroy-all');
    Route::patch('notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifikasi.read');
    Route::patch('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifikasi.read-all');
    Route::redirect('profil-pegawai', '/profil')->name('employee-profile.edit');
    Route::livewire('absensi', AttendancePage::class)->name('absensi');
    Route::get('absensi/reverse-geocode', AttendanceReverseGeocodeController::class)
        ->middleware('throttle:30,1')
        ->name('absensi.reverse-geocode');
    Route::get('riwayat-absensi', [AttendanceHistoryController::class, 'index'])->name('riwayat-absensi.index');
    Route::get('riwayat-absensi/ekspor', [AttendanceHistoryController::class, 'export'])->name('riwayat-absensi.export');
    Route::get('riwayat-absensi/{record}/foto', [AttendanceSelfieController::class, 'showForEmployee'])->name('riwayat-absensi.selfie');
    Route::get('riwayat-absensi/{record}/foto/download', [AttendanceSelfieController::class, 'downloadForEmployee'])->name('riwayat-absensi.selfie.download');

    Route::get('koreksi-absensi/buat', [AttendanceCorrectionController::class, 'create'])->name('koreksi-absensi.create');
    Route::post('koreksi-absensi', [AttendanceCorrectionController::class, 'store'])->name('koreksi-absensi.store');
    Route::patch('koreksi-absensi/{attendanceCorrection}/batalkan', [AttendanceCorrectionController::class, 'cancel'])->name('koreksi-absensi.cancel');

    Route::get('permohonan', [LeaveRequestController::class, 'index'])->name('permohonan.index');
    Route::get('permohonan/ekspor', [LeaveRequestController::class, 'export'])->name('permohonan.export');
    Route::get('permohonan/buat', [LeaveRequestController::class, 'create'])->name('permohonan.create');
    Route::post('permohonan', [LeaveRequestController::class, 'store'])->name('permohonan.store');
    Route::patch('permohonan/{leaveRequest}/batalkan', [LeaveRequestController::class, 'cancel'])->name('permohonan.cancel');

    Route::get('lembur', [OvertimeRequestController::class, 'index'])->name('lembur.index');
    Route::post('lembur', [OvertimeRequestController::class, 'store'])->name('lembur.store');
    Route::patch('lembur/{overtimeRequest}/batalkan', [OvertimeRequestController::class, 'cancel'])->name('lembur.cancel');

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

            Route::resource('klien', AdminClientController::class)->parameters(['klien' => 'client'])->except(['destroy']);
            Route::get('lokasi/google-maps/resolve', [AdminLocationGeocodingController::class, 'resolveGoogleMapsUrl'])
                ->middleware('throttle:10,1')
                ->name('lokasi.google-maps.resolve');
            Route::get('lokasi/address-reverse', [AdminLocationGeocodingController::class, 'reverse'])
                ->middleware('throttle:30,1')
                ->name('lokasi.address-reverse');

            Route::resource('lokasi', AdminLocationController::class)->parameters(['lokasi' => 'location'])->except(['destroy', 'show']);
            Route::resource('proyek', AdminProjectController::class)->parameters(['proyek' => 'project'])->except(['destroy']);

            // Pembuatan akun pegawai baru: Superadmin saja. Admin tetap mengelola pegawai yang sudah ada.
            Route::middleware(EnsureUserHasRole::using(UserRole::Superadmin))->group(function () {
                Route::get('pegawai/create', [AdminEmployeeController::class, 'create'])->name('pegawai.create');
                Route::post('pegawai', [AdminEmployeeController::class, 'store'])->name('pegawai.store');
            });

            Route::resource('pegawai', AdminEmployeeController::class)
                ->parameters(['pegawai' => 'employee'])
                ->names('pegawai')
                ->only(['index', 'show', 'edit', 'update']);

            Route::post('pegawai/{employee}/password-sementara', [AdminEmployeeController::class, 'revealTemporaryPassword'])
                ->middleware('throttle:10,1')
                ->name('pegawai.temporary-password');
            Route::post('pegawai/{employee}/kirim-aktivasi', [AdminEmployeeController::class, 'resendActivation'])
                ->middleware('throttle:5,1')
                ->name('pegawai.resend-activation');
            Route::post('pegawai/{employee}/rotasi-password-sementara', [AdminEmployeeController::class, 'rotateTemporaryPassword'])
                ->middleware('throttle:5,1')
                ->name('pegawai.rotate-temporary-password');

            Route::get('pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan');
            Route::get('pengajuan/ekspor', AdminPengajuanExportController::class)->name('pengajuan.export');

            Route::get('pengajuan/{type}/{model}', function (Request $request, $type, $model) {
                $models = [
                    'koreksi-absensi' => AttendanceCorrection::class,
                    'lembur' => OvertimeRequest::class,
                    'permohonan' => LeaveRequest::class,
                    'reset-password' => PasswordResetRequest::class,
                ];
                $controllers = [
                    'koreksi-absensi' => AdminAttendanceCorrectionController::class,
                    'lembur' => AdminOvertimeRequestController::class,
                    'permohonan' => AdminLeaveRequestController::class,
                    'reset-password' => AdminPasswordResetRequestController::class,
                ];

                $modelClass = $models[$type] ?? abort(404);
                $controller = $controllers[$type] ?? abort(404);

                $modelInstance = $modelClass::findOrFail($model);

                return app($controller)->show($modelInstance);
            })->name('pengajuan.show');

            Route::post('pengajuan/{type}/{model}/keputusan', function (Request $request, $type, $model) {
                $controllers = [
                    'koreksi-absensi' => AdminAttendanceCorrectionController::class,
                    'lembur' => AdminOvertimeRequestController::class,
                    'permohonan' => AdminLeaveRequestController::class,
                    'reset-password' => AdminPasswordResetRequestController::class,
                ];

                $models = [
                    'koreksi-absensi' => AttendanceCorrection::class,
                    'lembur' => OvertimeRequest::class,
                    'permohonan' => LeaveRequest::class,
                    'reset-password' => PasswordResetRequest::class,
                ];

                $modelClass = $models[$type] ?? abort(404);
                $controller = $controllers[$type] ?? abort(404);

                $modelInstance = $modelClass::findOrFail($model);

                return app($controller)->decide($request, $modelInstance);
            })->name('pengajuan.decide');

            Route::get('pengajuan/{type}/{model}/attachment', function (Request $request, $type, $model) {
                $models = [
                    'koreksi-absensi' => AttendanceCorrection::class,
                    'lembur' => OvertimeRequest::class,
                    'permohonan' => LeaveRequest::class,
                    'reset-password' => PasswordResetRequest::class,
                ];
                $controllers = [
                    'koreksi-absensi' => AdminAttendanceCorrectionController::class,
                    'lembur' => AdminOvertimeRequestController::class,
                    'permohonan' => AdminLeaveRequestController::class,
                    'reset-password' => AdminPasswordResetRequestController::class,
                ];

                $modelClass = $models[$type] ?? abort(404);
                $controller = $controllers[$type] ?? abort(404);

                $modelInstance = $modelClass::findOrFail($model);

                return app($controller)->attachment($modelInstance);
            })->name('pengajuan.attachment');

            Route::get('koreksi-absensi', function (Request $request) {
                return redirect()->route('admin.pengajuan', array_merge(['tab' => 'koreksi-absensi'], $request->except('_token')));
            })->name('koreksi-absensi.index');
            Route::get('koreksi-absensi/{attendanceCorrection}', [AdminAttendanceCorrectionController::class, 'show'])
                ->name('koreksi-absensi.show');
            Route::get('koreksi-absensi/{attendanceCorrection}/lampiran', [AdminAttendanceCorrectionController::class, 'attachment'])
                ->name('koreksi-absensi.attachment');
            Route::post('koreksi-absensi/{attendanceCorrection}/keputusan', [AdminAttendanceCorrectionController::class, 'decide'])
                ->name('koreksi-absensi.decide');

            Route::get('permintaan-reset-password', function (Request $request) {
                return redirect()->route('admin.pengajuan', array_merge(['tab' => 'reset-password'], $request->except('_token')));
            })->name('permintaan-reset-password.index');
            Route::post('permintaan-reset-password/{passwordResetRequest}/setujui', [AdminPasswordResetRequestController::class, 'approve'])
                ->middleware('throttle:10,1')
                ->name('permintaan-reset-password.approve');
            Route::post('permintaan-reset-password/{passwordResetRequest}/tolak', [AdminPasswordResetRequestController::class, 'reject'])
                ->name('permintaan-reset-password.reject');

            Route::get('audit-log', [AdminAuditLogController::class, 'index'])->name('audit-log.index');

            Route::get('permohonan', function (Request $request) {
                return redirect()->route('admin.pengajuan', array_merge(['tab' => 'permohonan'], $request->except('_token')));
            })->name('permohonan.index');
            Route::get('permohonan/{leaveRequest}', [AdminLeaveRequestController::class, 'show'])->name('permohonan.show');
            Route::get('permohonan/{leaveRequest}/lampiran', [AdminLeaveRequestController::class, 'downloadAttachment'])->name('permohonan.attachment');
            Route::post('permohonan/{leaveRequest}/keputusan', [AdminLeaveRequestController::class, 'decide'])->name('permohonan.decide');

            Route::get('lembur', function (Request $request) {
                return redirect()->route('admin.pengajuan', array_merge(['tab' => 'lembur'], $request->except('_token')));
            })->name('lembur.index');
            Route::get('lembur/{overtimeRequest}', [AdminOvertimeRequestController::class, 'show'])->name('lembur.show');
            Route::post('lembur/{overtimeRequest}/keputusan', [AdminOvertimeRequestController::class, 'decide'])->name('lembur.decide');
            Route::post('lembur/{overtimeRequest}/finalisasi', [AdminOvertimeRequestController::class, 'finalize'])->name('lembur.finalize');
            Route::post('lembur/{overtimeRequest}/pengecualian-foto', [AdminOvertimeRequestController::class, 'allowClockOutWithoutPhoto'])->name('lembur.photo-exception');

            Route::livewire('rekap-harian', 'pages::admin.rekap-harian')->name('rekap-harian');
            Route::post('rekap-harian/koreksi', [AdminDailyAttendanceController::class, 'correctDailyStatus'])->name('rekap-harian.correct');
            Route::get('rekap-harian/export', [AdminDailyAttendanceController::class, 'exportMonth'])->name('rekap-harian.export');
        });
});

Route::fallback(function (Request $request) {
    if ($request->is(
        'admin/clients',
        'admin/clients/*',
        'admin/locations',
        'admin/locations/*',
        'admin/projects',
        'admin/projects/*',
    )) {
        abort(404);
    }

    return auth()->check() ? abort(404) : redirect()->route('login');
});

require __DIR__.'/settings.php';
