<?php

namespace App\Actions\Employee\Administration;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeAccountCredential;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class RevealTemporaryPassword
{
    /**
     * @return array{password: string}
     */
    public function handle(Employee $employee): array
    {
        return DB::transaction(function () use ($employee): array {
            $user = User::query()->lockForUpdate()->findOrFail($employee->user_id);
            abort_unless($user->is_active && $user->must_change_password, 404);

            $credential = EmployeeAccountCredential::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Password kedaluwarsa tidak boleh dikirim ke browser dan tidak dicatat sebagai "revealed".
            abort_if($credential->isExpired(), 410, 'Kata sandi sementara sudah kedaluwarsa.');

            $password = Crypt::decryptString($credential->temporary_password_encrypted);

            AuditLog::record($user, 'account.temporary_password.revealed', null, [
                'revealed_to_user_id' => auth()->id(),
            ]);

            return ['password' => $password];
        });
    }
}
