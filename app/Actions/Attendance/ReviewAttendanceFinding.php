<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceFindingStatus;
use App\Models\AttendanceFinding;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ReviewAttendanceFinding
{
    public function start(AttendanceFinding $finding, User $actor): AttendanceFinding
    {
        $this->authorize($actor, 'startReview', $finding);

        return DB::transaction(function () use ($finding, $actor): AttendanceFinding {
            $locked = AttendanceFinding::query()->whereKey($finding->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureStatus($locked, AttendanceFindingStatus::Open, 'Hanya temuan yang perlu ditinjau dapat memulai review.');

            $oldStatus = $locked->status->value;
            $locked->update([
                'status' => AttendanceFindingStatus::InReview,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->id,
            ]);

            AuditLog::record($locked, 'attendance_finding.review_started', [
                'status' => $oldStatus,
            ], [
                'status' => AttendanceFindingStatus::InReview->value,
            ], $actor->id);

            return $locked->refresh();
        });
    }

    public function resolve(AttendanceFinding $finding, User $actor, string $note): AttendanceFinding
    {
        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages(['note' => 'Catatan penyelesaian wajib diisi.']);
        }

        $this->authorize($actor, 'resolve', $finding);

        return DB::transaction(function () use ($finding, $actor, $note): AttendanceFinding {
            $locked = AttendanceFinding::query()->whereKey($finding->getKey())->lockForUpdate()->firstOrFail();
            $this->ensureStatus($locked, AttendanceFindingStatus::InReview, 'Temuan harus ditinjau sebelum diselesaikan.');

            $oldStatus = $locked->status->value;
            $locked->update([
                'status' => AttendanceFindingStatus::Resolved,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            AuditLog::record($locked, 'attendance_finding.resolved', [
                'status' => $oldStatus,
            ], [
                'status' => AttendanceFindingStatus::Resolved->value,
                'note' => $note,
            ], $actor->id);

            return $locked->refresh();
        });
    }

    public function dismiss(AttendanceFinding $finding, User $actor, string $reason): AttendanceFinding
    {
        $reason = trim($reason);

        Validator::make(
            ['reason' => $reason],
            ['reason' => ['required', 'string', 'max:255']],
            [
                'reason.required' => 'Alasan penolakan temuan wajib diisi.',
                'reason.max' => 'Alasan penolakan temuan maksimal 255 karakter.',
            ],
        )->validate();

        $this->authorize($actor, 'dismiss', $finding);

        return DB::transaction(function () use ($finding, $actor, $reason): AttendanceFinding {
            $locked = AttendanceFinding::query()->whereKey($finding->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [AttendanceFindingStatus::Open, AttendanceFindingStatus::InReview], true)) {
                throw ValidationException::withMessages(['finding' => 'Hanya temuan aktif yang dapat ditandai bukan masalah.']);
            }

            $oldStatus = $locked->status->value;
            $locked->update([
                'status' => AttendanceFindingStatus::Dismissed,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->id,
                'dismissed_at' => now(),
                'closure_reason' => $reason,
            ]);

            AuditLog::record($locked, 'attendance_finding.dismissed', [
                'status' => $oldStatus,
            ], [
                'status' => AttendanceFindingStatus::Dismissed->value,
                'reason' => $reason,
            ], $actor->id);

            return $locked->refresh();
        });
    }

    private function authorize(User $actor, string $ability, AttendanceFinding $finding): void
    {
        if (! app(Gate::class)->forUser($actor)->allows($ability, $finding)) {
            throw new AuthorizationException;
        }
    }

    private function ensureStatus(
        AttendanceFinding $finding,
        AttendanceFindingStatus $expected,
        string $message,
    ): void {
        if ($finding->status !== $expected) {
            throw ValidationException::withMessages(['finding' => $message]);
        }
    }
}
