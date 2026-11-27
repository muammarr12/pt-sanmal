<?php

namespace App\Models;

use App\Enums\ExportRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property string $report_type
 * @property string $title
 * @property array<string, mixed> $filters
 * @property ExportRequestStatus $status
 * @property string|null $file_path
 * @property string|null $file_name
 * @property int|null $file_size_bytes
 * @property int|null $row_count
 * @property string|null $error_message
 * @property Carbon|null $expires_at
 * @property Carbon|null $downloaded_at
 * @property-read User $user
 */
#[Fillable([
    'uuid',
    'user_id',
    'report_type',
    'title',
    'filters',
    'status',
    'file_path',
    'file_name',
    'file_size_bytes',
    'row_count',
    'error_message',
    'expires_at',
    'downloaded_at',
])]
class ExportRequest extends Model
{
    public const RETENTION_DAYS = 7;

    protected static function booted(): void
    {
        static::creating(function (self $exportRequest): void {
            if (blank($exportRequest->uuid)) {
                $exportRequest->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'status' => ExportRequestStatus::class,
            'file_size_bytes' => 'integer',
            'row_count' => 'integer',
            'expires_at' => 'datetime',
            'downloaded_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === ExportRequestStatus::Ready
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->status === ExportRequestStatus::Expired
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function humanFileSize(): ?string
    {
        if ($this->file_size_bytes === null) {
            return null;
        }

        if ($this->file_size_bytes < 1024) {
            return $this->file_size_bytes.' B';
        }

        if ($this->file_size_bytes < 1_048_576) {
            return number_format($this->file_size_bytes / 1024, 1).' KB';
        }

        return number_format($this->file_size_bytes / 1_048_576, 2).' MB';
    }
}
