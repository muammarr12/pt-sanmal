<?php

namespace App\Actions\Employee;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Support\Mail\MailDateTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UpdateEmployeePersonalData
{
    /**
     * Simpan perubahan data pribadi pegawai, catat audit, dan kabari pegawai
     * serta admin aktif bila nomor rekening berubah.
     *
     * @param  array<string, UploadedFile|null>  $uploads  Peta kolom dokumen => berkas yang diunggah.
     */
    public function handle(Employee $employee, ?string $newBankAccountNumber, array $uploads): void
    {
        $oldPaths = [];
        $newPaths = [];
        $oldBankAccountNumber = $employee->bank_account_number;

        try {
            foreach ($uploads as $column => $file) {
                if ($file === null) {
                    continue;
                }

                $path = $file->store('employee-documents/'.$employee->id, 'local');
                if (! is_string($path)) {
                    throw new \RuntimeException('Berkas dokumen pegawai gagal disimpan.');
                }

                $oldPaths[$column] = $employee->{$column};
                $newPaths[$column] = $path;
            }

            $employee->bank_account_number = $newBankAccountNumber;
            foreach ($newPaths as $column => $path) {
                $employee->{$column} = $path;
            }
            $employee->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values($newPaths));
            throw $exception;
        }

        $this->recordPersonalDataAudit($employee, $oldBankAccountNumber, $newBankAccountNumber, $oldPaths, $newPaths);

        foreach ($oldPaths as $column => $path) {
            if (is_string($path) && $path !== $newPaths[$column]) {
                Storage::disk('local')->delete($path);
            }
        }

        if ($oldBankAccountNumber !== $newBankAccountNumber) {
            $this->notifyBankAccountChange($employee, $newBankAccountNumber);
        }
    }

    /**
     * Catat perubahan data pribadi tanpa menyimpan nomor rekening atau isi dokumen mentah.
     *
     * @param  array<string, string|null>  $oldPaths
     * @param  array<string, string>  $newPaths
     */
    private function recordPersonalDataAudit(
        Employee $employee,
        ?string $oldBankAccountNumber,
        ?string $newBankAccountNumber,
        array $oldPaths,
        array $newPaths,
    ): void {
        $oldValues = [];
        $newValues = [];

        if ($oldBankAccountNumber !== $newBankAccountNumber) {
            $oldValues['bank_account_number'] = $oldBankAccountNumber === null ? null : 'changed';
            $newValues['bank_account_number'] = $newBankAccountNumber === null ? null : 'changed';

            if ($oldBankAccountNumber !== null) {
                $oldValues['bank_account_number_last4'] = substr($oldBankAccountNumber, -4);
            }

            if ($newBankAccountNumber !== null) {
                $newValues['bank_account_number_last4'] = substr($newBankAccountNumber, -4);
            }
        }

        $documentLabels = [
            'ktp_document_path' => 'ktp_document',
            'npwp_document_path' => 'npwp_document',
        ];

        foreach ($newPaths as $column => $path) {
            $newValues[$documentLabels[$column]] = is_string($oldPaths[$column] ?? null) ? 'replaced' : 'uploaded';
        }

        if ($newValues === []) {
            return;
        }

        AuditLog::record(
            auditable: $employee,
            action: 'employee.personal_data_updated',
            oldValues: $oldValues === [] ? null : $oldValues,
            newValues: $newValues,
        );
    }

    private function notifyBankAccountChange(Employee $employee, ?string $newBankAccountNumber): void
    {
        $occurredAt = MailDateTime::format(now());
        $last4 = $newBankAccountNumber === null ? null : substr($newBankAccountNumber, -4);

        $this->sendAccountSecurityNotification($employee->user, new AccountSecurityNotification(
            subject: 'Nomor rekening Anda diperbarui',
            message: $last4 === null
                ? 'Nomor rekening Anda telah dihapus dari profil.'
                : "Nomor rekening Anda yang berakhiran {$last4} telah diperbarui.",
            recipientName: $employee->user->name,
            occurredAt: $occurredAt,
        ));

        User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Superadmin])
            ->where('is_active', true)
            ->where('id', '!=', $employee->user_id)
            ->get()
            ->each(function (User $admin) use ($employee, $last4, $occurredAt): void {
                $this->sendAccountSecurityNotification($admin, new AccountSecurityNotification(
                    subject: 'Perubahan nomor rekening pegawai',
                    message: 'Pegawai '.$employee->user->name.' memperbarui nomor rekening'
                        .($last4 === null ? '' : " yang berakhiran {$last4}")
                        .'.',
                    recipientName: $admin->name,
                    occurredAt: $occurredAt,
                    closingLine: 'Perubahan ini juga dicatat dalam audit log.',
                ));
            });
    }

    private function sendAccountSecurityNotification(User $recipient, AccountSecurityNotification $notification): void
    {
        try {
            Notification::send($recipient, $notification);
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Bank account change security notification could not be sent.', [
                'user_id' => $recipient->id,
                'exception' => $exception::class,
            ]);
        }
    }
}
