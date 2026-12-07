<?php

namespace App\Http\Controllers;

use App\Actions\Employee\Administration\CreateEmployee;
use App\Actions\Employee\Administration\IssueEmployeeActivation;
use App\Actions\Employee\Administration\RevealTemporaryPassword;
use App\Actions\Employee\Administration\RotateTemporaryPassword;
use App\Actions\Employee\Administration\UpdateEmployee;
use App\Enums\AdminPosition;
use App\Enums\EmployeePosition;
use App\Enums\EmploymentStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Exports\EmployeeDirectoryExport;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Services\Employee\EmployeeNumberGenerator;
use App\Support\Mail\MailDateTime;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AdminEmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);
        $sortColumns = [
            'account' => 'users.name',
            'number' => 'employees.employee_number',
            'role' => 'users.role',
            'position' => 'employees.position',
        ];
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists($sort, $sortColumns) ? $sort : 'number';
        $direction = $request->string('direction')->toString();
        $direction = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

        $query = Employee::query()
            ->select('employees.*')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->with('user')
            ->when(auth()->user()?->isAdmin(), fn ($query) => $query->where('users.role', UserRole::Employee->value))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->string('q')->toString();
                $query->where(fn ($q) => $q
                    ->where('employees.employee_number', 'like', "%{$term}%")
                    ->orWhere('users.name', 'like', "%{$term}%")
                    ->orWhere('users.email', 'like', "%{$term}%"));
            })
            ->when($request->status === 'active', fn ($query) => $query->where('users.is_active', true)->where('users.must_change_password', false))
            ->when($request->status === 'pending', fn ($query) => $query->where('users.is_active', true)->where('users.must_change_password', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('users.is_active', false));

        $baseQuery = (clone $query)->reorder();

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'active' => (clone $baseQuery)->where('users.is_active', true)->where('users.must_change_password', false)->count(),
            'pending' => (clone $baseQuery)->where('users.is_active', true)->where('users.must_change_password', true)->count(),
            'inactive' => (clone $baseQuery)->where('users.is_active', false)->count(),
        ];

        $employees = $query
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('employees.employee_number')
            ->paginate(20)->withQueryString();

        $pendingResetCount = PasswordResetRequest::query()
            ->when(
                auth()->user()?->isAdmin(),
                fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', UserRole::Employee->value)),
            )
            ->where('status', PasswordResetRequestStatus::Pending)
            ->count();

        return view('pages::admin.pegawai.index', compact('employees', 'sort', 'direction', 'metrics', 'pendingResetCount'));
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $this->authorize('viewAny', Employee::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(['active', 'pending', 'inactive'])],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));
        $status = (string) ($validated['status'] ?? '');

        $employees = Employee::query()
            ->select('employees.*')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->with(['user', 'title'])
            ->when(auth()->user()?->isAdmin(), fn ($query) => $query->where('users.role', UserRole::Employee->value))
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(fn ($q) => $q
                    ->where('employees.employee_number', 'like', "%{$term}%")
                    ->orWhere('users.name', 'like', "%{$term}%")
                    ->orWhere('users.email', 'like', "%{$term}%"));
            })
            ->when($status === 'active', fn ($query) => $query->where('users.is_active', true)->where('users.must_change_password', false))
            ->when($status === 'pending', fn ($query) => $query->where('users.is_active', true)->where('users.must_change_password', true))
            ->when($status === 'inactive', fn ($query) => $query->where('users.is_active', false))
            ->orderBy('employees.employee_number')
            ->get();

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($employees->count())) {
            return $emptyRedirect;
        }

        AuditLog::record(
            auditable: $request->user(),
            action: 'employee.directory_exported',
            newValues: [
                'count' => $employees->count(),
                'status' => $status !== '' ? $status : 'all',
                'search' => $term !== '' ? $term : null,
            ],
            userId: $request->user()->id,
        );

        $response = Excel::download(
            EmployeeDirectoryExport::workbook($employees),
            ReportFileName::admin('daftar-pegawai', 'terkini'),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function create(EmployeeNumberGenerator $employeeNumberGenerator): View
    {
        $this->authorize('create', Employee::class);

        return view('pages::admin.pegawai.create', [
            'employeePositions' => EmployeePosition::cases(),
            'adminPositions' => AdminPosition::cases(),
            'employmentStatuses' => EmploymentStatus::cases(),
            'employeeNumberPreview' => $employeeNumberGenerator->preview(),
        ]);
    }

    public function store(Request $request, CreateEmployee $createEmployee, IssueEmployeeActivation $issueActivation): RedirectResponse
    {
        $this->authorize('create', Employee::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['required', 'string', Rule::enum($this->positionEnumForRole(UserRole::tryFrom((string) $request->input('role'))))],
            'role' => ['required', Rule::in([UserRole::Employee->value, UserRole::Admin->value])],
            'joined_at' => ['required', 'date'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
        ]);

        $data['role'] = UserRole::from($data['role']);
        $employee = $createEmployee->handle($data);
        $sent = $issueActivation->handle($employee->user);

        if (! $sent) {
            return redirect()->route('admin.pegawai.edit', $employee)
                ->withErrors(['email' => 'Akun berhasil dibuat, tetapi tautan aktivasi belum terkirim. Gunakan kartu Kredensial awal pegawai untuk mengirim ulang tautan atau menyalin kata sandi sementara.']);
        }

        return redirect()->route('admin.pegawai.edit', $employee)
            ->with('status', 'Akun berhasil dibuat. Tautan aktivasi telah dikirim ke email pegawai.');
    }

    public function edit(Employee $employee): View
    {
        $this->authorize('manage', $employee);
        $employee->load(['user.accountCredential', 'user.accountActivation', 'title']);

        $canManageRole = Gate::allows('manageRole', $employee);

        return view('pages::admin.pegawai.edit', [
            'employee' => $employee,
            'canManageRole' => $canManageRole,
            'employmentStatuses' => EmploymentStatus::cases(),
            'employeePositions' => EmployeePosition::cases(),
            'adminPositions' => AdminPosition::cases(),
        ]);
    }

    public function show(Employee $employee): View
    {
        $this->authorize('manage', $employee);
        $employee->load(['user.accountCredential', 'user.accountActivation', 'title']);
        $employee->loadCount(['attendanceRecords', 'leaveRequests', 'overtimeRequests']);

        return view('pages::admin.pegawai.show', [
            'employee' => $employee,
        ]);
    }

    public function update(
        Request $request,
        Employee $employee,
        UpdateEmployee $updateEmployee,
        IssueEmployeeActivation $issueActivation,
    ): RedirectResponse {
        $this->authorize('manage', $employee);

        $requestingUser = $request->user();
        $deactivating = $request->boolean('is_active') === false && $employee->user->is_active;

        if ($requestingUser->isSuperadmin() && $deactivating) {
            // Superadmin tidak dapat menonaktifkan akunnya sendiri.
            if ($employee->user_id === $requestingUser->id) {
                abort(403, 'Anda tidak dapat menonaktifkan akun superadmin Anda sendiri.');
            }

            // Superadmin tidak dapat menonaktifkan superadmin terakhir yang masih aktif.
            if ($employee->user->isSuperadmin()) {
                $activeSuperadminCount = User::query()
                    ->where('role', UserRole::Superadmin->value)
                    ->where('is_active', true)
                    ->count();

                if ($activeSuperadminCount <= 1) {
                    abort(403, 'Tidak dapat menonaktifkan superadmin terakhir yang masih aktif.');
                }
            }
        }

        $oldEmail = $employee->user->email;
        $canManageRole = Gate::allows('manageRole', $employee);
        $roleRules = $canManageRole
            ? ['required', Rule::in([UserRole::Employee->value, UserRole::Admin->value])]
            : ['prohibited'];
        $requestedRole = $canManageRole
            ? (UserRole::tryFrom((string) $request->input('role')) ?? $employee->user->role)
            : $employee->user->role;
        $positionEnum = $this->positionEnumForRole($requestedRole);
        $positionRules = ['required', 'string'];

        if ($requestedRole === $employee->user->role
            && $employee->position !== null
            && $positionEnum::tryFrom($employee->position) === null) {
            $positionRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($employee, $positionEnum): void {
                if ($value !== $employee->position && $positionEnum::tryFrom((string) $value) === null) {
                    $fail('Jabatan tidak valid untuk jenis akun ini.');
                }
            };
        } else {
            $positionRules[] = Rule::enum($positionEnum);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->user_id)],
            'role' => $roleRules,
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => $positionRules,
            'joined_at' => ['required', 'date'],
            'is_active' => ['required', 'boolean'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
        ]);

        if (isset($data['role'])) {
            $data['role'] = UserRole::from($data['role']);
        }

        $emailChanged = $oldEmail !== $data['email'];
        $employee = $updateEmployee->handle($employee, $data);

        if ($emailChanged) {
            $this->notifyOldEmail($oldEmail, $employee->user->email, $employee->user_id, $employee->user->name);
        }

        if ($emailChanged && $employee->user->is_active && $employee->user->must_change_password) {
            $sent = $issueActivation->handle($employee->user);

            if (! $sent) {
                return redirect()->route('admin.pegawai.edit', $employee)
                    ->withErrors(['email' => 'Perubahan akun tersimpan, tetapi tautan aktivasi belum terkirim. Gunakan kartu Kredensial awal pegawai untuk mengirim ulang tautan atau menyalin kata sandi sementara.']);
            }

            return redirect()->route('admin.pegawai.edit', $employee)
                ->with('status', 'Akun diperbarui dan tautan aktivasi baru dikirim ke email terbaru.');
        }

        if ($emailChanged && $employee->user->is_active) {
            try {
                $employee->user->notify(new VerifyEmail);
            } catch (Throwable $exception) {
                report($exception);
                Log::warning('Admin account email verification notification could not be sent.', [
                    'user_id' => $employee->user_id,
                    'exception' => $exception::class,
                ]);

                return redirect()->route('admin.pegawai.edit', $employee)
                    ->withErrors(['email' => 'Perubahan akun tersimpan, tetapi tautan verifikasi email gagal dikirim. Pengguna dapat mengirim ulang tautan verifikasi dari halaman Keamanan Akun.']);
            }
        }

        return redirect()->route('admin.pegawai.edit', $employee)->with('status', 'Data akun diperbarui.');
    }

    private function notifyOldEmail(string $oldEmail, string $newEmail, int $userId, string $recipientName): void
    {
        try {
            Notification::route('mail', $oldEmail)->notify(new AccountSecurityNotification(
                subject: 'Email akun SanMal Calibration diubah',
                message: 'Alamat email login akun SanMal Calibration Anda telah diubah oleh administrator menjadi '.$newEmail.'.',
                recipientName: $recipientName,
                occurredAt: MailDateTime::format(now()),
            ));
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Admin account email-change security notification could not be sent.', [
                'user_id' => $userId,
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * @return class-string<EmployeePosition|AdminPosition>
     */
    private function positionEnumForRole(?UserRole $role): string
    {
        return $role === UserRole::Admin ? AdminPosition::class : EmployeePosition::class;
    }

    public function revealTemporaryPassword(Employee $employee, RevealTemporaryPassword $revealPassword): JsonResponse
    {
        $this->authorize('manage', $employee);
        $data = $revealPassword->handle($employee);

        return response()->json($data)
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function rotateTemporaryPassword(Employee $employee, RotateTemporaryPassword $rotatePassword, IssueEmployeeActivation $issueActivation): RedirectResponse
    {
        $this->authorize('manage', $employee);
        $rotatePassword->handle($employee);
        $sent = $issueActivation->handle($employee->user);

        if (! $sent) {
            return back()->withErrors(['email' => 'Kata sandi sementara berhasil diganti, tetapi tautan aktivasi belum terkirim. Gunakan kartu Kredensial awal pegawai untuk mengirim ulang tautan atau menyalin kata sandi baru.']);
        }

        return back()->with('status', 'Kata sandi sementara dirotasi dan tautan aktivasi baru dikirim.');
    }

    public function resendActivation(Employee $employee, IssueEmployeeActivation $issueActivation): RedirectResponse
    {
        $this->authorize('manage', $employee);
        $sent = $issueActivation->handle($employee->user);

        if (! $sent) {
            return back()->withErrors(['email' => 'Email aktivasi gagal dikirim. Coba kirim ulang. Jika kata sandi sementara masih berlaku, Anda dapat menyalinnya dari kartu Kredensial awal pegawai.']);
        }

        return back()->with('status', 'Tautan aktivasi baru telah dikirim. Tautan sebelumnya tidak lagi berlaku.');
    }
}
