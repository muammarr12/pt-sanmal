<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dispatcher terpusat untuk rute admin/pengajuan/{type}/{model}*.
 */
class AdminPengajuanDispatchController extends Controller
{
    /**
     * @var array<string, array{
     *     model: class-string<Model>,
     *     parameter: string,
     *     controller: class-string<Controller>,
     *     has_attachment: bool,
     * }>
     */
    private const TYPE_MAP = [
        'permohonan' => [
            'model' => LeaveRequest::class,
            'parameter' => 'leaveRequest',
            'controller' => AdminLeaveRequestController::class,
            'has_attachment' => true,
        ],
        'lembur' => [
            'model' => OvertimeRequest::class,
            'parameter' => 'overtimeRequest',
            'controller' => AdminOvertimeRequestController::class,
            'has_attachment' => false,
        ],
        'koreksi-absensi' => [
            'model' => AttendanceCorrection::class,
            'parameter' => 'attendanceCorrection',
            'controller' => AdminAttendanceCorrectionController::class,
            'has_attachment' => true,
        ],
        'reset-password' => [
            'model' => PasswordResetRequest::class,
            'parameter' => 'passwordResetRequest',
            'controller' => AdminPasswordResetRequestController::class,
            'has_attachment' => false,
        ],
    ];

    public function show(Request $request, string $type, string $model): View
    {
        [$config, $instance] = $this->resolve($type, $model);

        return app()->call([app()->make($config['controller']), 'show'], [
            'request' => $request,
            $config['parameter'] => $instance,
        ]);
    }

    public function decide(Request $request, string $type, string $model): RedirectResponse
    {
        [$config, $instance] = $this->resolve($type, $model);

        return app()->call([app()->make($config['controller']), 'decide'], [
            'request' => $request,
            $config['parameter'] => $instance,
        ]);
    }

    public function attachment(string $type, string $model): StreamedResponse
    {
        [$config, $instance] = $this->resolve($type, $model);

        abort_unless($config['has_attachment'], 404);

        return app()->call([app()->make($config['controller']), 'attachment'], [
            $config['parameter'] => $instance,
        ]);
    }

    /**
     * @return array{0: array{model: class-string<Model>, parameter: string, controller: class-string<Controller>, has_attachment: bool}, 1: Model}
     */
    private function resolve(string $type, string $model): array
    {
        $config = self::TYPE_MAP[$type] ?? abort(404);

        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        return [$config, $modelClass::findOrFail($model)];
    }
}
