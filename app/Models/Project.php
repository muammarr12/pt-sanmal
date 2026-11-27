<?php

namespace App\Models;

use App\Actions\Attendance\RecordAttendance;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $client_id
 * @property string $code
 * @property string $name
 * @property ProjectType $project_type
 * @property int $location_id
 * @property string|null $description
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property ProjectStatus $status
 * @property-read Client $client
 * @property-read Location $location
 */
#[Fillable(['client_id', 'code', 'name', 'project_type', 'location_id', 'description', 'start_date', 'end_date', 'status'])]
class Project extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if ($project->exists && $project->isDirty('client_id')) {
                throw ValidationException::withMessages([
                    'client_id' => 'Client proyek tidak dapat diganti setelah proyek dibuat.',
                ]);
            }

            if (! $project->exists && blank($project->client_id) && filled($project->location_id)) {
                $derivedClientId = Location::query()
                    ->whereKey($project->location_id)
                    ->where('type', 'site')
                    ->value('client_id');

                if ($derivedClientId !== null) {
                    $project->client_id = $derivedClientId;
                }
            }

            $mustValidateLocation = ! $project->exists
                || $project->isDirty('location_id')
                || ($project->isDirty('status') && $project->status === ProjectStatus::Active);

            if (! $mustValidateLocation) {
                return;
            }

            $location = Location::query()
                ->whereKey($project->location_id)
                ->where('client_id', $project->client_id)
                ->where('type', 'site')
                ->where('is_active', true)
                ->first();

            if ($location === null) {
                throw ValidationException::withMessages([
                    'location_id' => 'Project harus menggunakan Site aktif milik Client yang dipilih.',
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'project_type' => ProjectType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Active);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        $today = now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString();

        return $query
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $today)
            ->whereNotIn('status', [ProjectStatus::Completed->value, ProjectStatus::Cancelled->value]);
    }

    public function isOverdue(): bool
    {
        return $this->end_date
            && now(RecordAttendance::DEFAULT_TIMEZONE)->toDateString() > $this->end_date->toDateString()
            && ! in_array($this->status, [ProjectStatus::Completed, ProjectStatus::Cancelled]);
    }

    /**
     * Resolve display address and Maps link from the assigned Site, falling back to Client address text if Site address is blank.
     *
     * @return array{address:?string,google_maps_url:?string,latitude:?string,longitude:?string,maps_url:?string}
     */
    public function resolvedLocationData(): array
    {
        $site = $this->location;
        $client = $this->client;

        return [
            'address' => filled($site?->address) ? $site->address : $client?->address,
            'google_maps_url' => $site?->google_maps_url,
            'latitude' => $site?->latitude,
            'longitude' => $site?->longitude,
            'maps_url' => $site?->mapsUrl(),
        ];
    }
}
