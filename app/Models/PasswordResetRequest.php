<?php

namespace App\Models;

use App\Enums\PasswordResetRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property PasswordResetRequestStatus $status
 */
#[Fillable([
    'user_id',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'token_hash',
    'expires_at',
    'used_at',
])]
class PasswordResetRequest extends Model
{
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'status' => PasswordResetRequestStatus::class,
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
