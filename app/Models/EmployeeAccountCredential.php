<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

#[Fillable(['user_id', 'temporary_password_encrypted', 'temporary_password_expires_at'])]
class EmployeeAccountCredential extends Model
{
    protected $hidden = ['temporary_password_encrypted'];

    public const TEMPORARY_PASSWORD_TTL_HOURS = 24;

    protected $casts = [
        'temporary_password_expires_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->temporary_password_expires_at
            ? $this->temporary_password_expires_at->isPast()
            : true;
    }

    public function getTemporaryPasswordAttribute(): ?string
    {
        if (! $this->temporary_password_encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($this->temporary_password_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    public function getMaskedPasswordAttribute(): ?string
    {
        $password = $this->temporary_password;

        if (! $password) {
            return null;
        }

        $length = strlen($password);

        if ($length <= 3) {
            return str_repeat('.', $length);
        }

        return $password[0].$password[1].str_repeat('.', $length - 3).$password[$length - 1];
    }
}
