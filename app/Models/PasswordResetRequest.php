<?php

namespace App\Models;

use App\Enums\PasswordResetRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property PasswordResetRequestStatus $status
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $used_at
 * @property-read User $user
 * @property-read User|null $reviewer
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
