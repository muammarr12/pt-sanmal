<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use App\Support\Attendance\AttendanceSelfie;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

afterEach(function (): void {
    Carbon::setTestNow();
});

function unificationTestUser(UserRole $role, bool $withEmployee = true): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill([
        'role' => $role,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    if ($withEmployee) {
        Employee::query()->create([
            'user_id' => $user->id,
            'joined_at' => now()->toDateString(),
        ]);
    }

    return $user->fresh();
}

test('admin kehadiran page and export routes are removed and return 404 while selfie and timestamp correction routes remain registered', function () {
    $admin = unificationTestUser(UserRole::Admin);

    $this->actingAs($admin)->get('/admin/kehadiran')->assertNotFound();
    $this->actingAs($admin)->get('/admin/kehadiran/ekspor')->assertNotFound();

    expect(Route::has('admin.kehadiran'))->toBeFalse()
        ->and(Route::has('admin.kehadiran.export'))->toBeFalse()
        ->and(Route::has('admin.rekap-harian'))->toBeTrue()
        ->and(Route::has('admin.attendance.selfie'))->toBeTrue()
        ->and(Route::has('admin.attendance.selfie.download'))->toBeTrue()
        ->and(Route::has('admin.attendance.selfie.backup'))->toBeTrue()
        ->and(Route::has('admin.attendance.selfie.delete-local'))->toBeTrue()
        ->and(Route::has('admin.kehadiran.correct-timestamp'))->toBeTrue();
});

test('attendance_findings table, artifacts, and artisan command are hard-dropped', function () {
    expect(Schema::hasTable('attendance_findings'))->toBeFalse()
        ->and(array_key_exists('attendance:detect-findings', Artisan::all()))->toBeFalse()
        ->and(file_exists(database_path('migrations/2026_11_09_000001_create_attendance_findings_table.php')))->toBeFalse()
        ->and(file_exists(app_path('Models/AttendanceFinding.php')))->toBeFalse()
        ->and(file_exists(app_path('Enums/AttendanceFindingPriority.php')))->toBeFalse()
        ->and(file_exists(app_path('Enums/AttendanceFindingStatus.php')))->toBeFalse()
        ->and(file_exists(app_path('Policies/AttendanceFindingPolicy.php')))->toBeFalse()
        ->and(file_exists(app_path('Actions/Attendance/ReviewAttendanceFinding.php')))->toBeFalse()
        ->and(file_exists(app_path('Services/Attendance/AttendanceFindingDetector.php')))->toBeFalse()
        ->and(file_exists(app_path('Console/Commands/DetectAttendanceFindings.php')))->toBeFalse()
        ->and(file_exists(app_path('Http/Controllers/AdminAttendanceExportController.php')))->toBeFalse()
        ->and(file_exists(resource_path('views/pages/admin/⚡kehadiran.blade.php')))->toBeFalse();
});

test('admin dashboard renders cleanly and sidebar displays single Rekap Kehadiran link without Kehadiran item', function () {
    $admin = unificationTestUser(UserRole::Admin);

    $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $html = $response->getContent();

    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    $sidebarItems = [];
    foreach ($xpath->query('//*[@data-flux-sidebar-item]') as $item) {
        $label = trim(preg_replace('/\s+/', ' ', $item->textContent) ?? '');
        $href = $item->getAttribute('href');
        $sidebarItems[] = ['label' => $label, 'href' => $href];
    }

    $labels = array_column($sidebarItems, 'label');
    $rekapItems = array_values(array_filter(
        $sidebarItems,
        fn (array $item): bool => $item['label'] === 'Rekap Kehadiran',
    ));

    expect($labels)->toContain('Rekap Kehadiran')
        ->and($labels)->not->toContain('Kehadiran')
        ->and($labels)->not->toContain('Rekap Harian')
        ->and($rekapItems)->toHaveCount(1)
        ->and($rekapItems[0]['href'])->toBe(route('admin.rekap-harian'))
        ->and($html)->not->toContain('/admin/kehadiran"');
});

test('manager notifications fallback to admin rekap-harian instead of removed admin kehadiran route', function () {
    $admin = unificationTestUser(UserRole::Admin, withEmployee: false);

    $notification = $admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'attendance_correction.submitted',
        'data' => ['title' => 'Koreksi absensi'],
        'read_at' => null,
    ]);

    $this->actingAs($admin)
        ->patch(route('notifikasi.read', $notification))
        ->assertRedirect(route('admin.rekap-harian'));
});

test('RecordAttendance records clock-in and clock-out without AttendanceFindingDetector dependency', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $constructorParams = (new ReflectionClass(RecordAttendance::class))->getConstructor()?->getParameters() ?? [];
    expect($constructorParams)->toHaveCount(1)
        ->and($constructorParams[0]->getType()?->getName())->toBe(AttendanceSessionQuery::class);

    $sideEffectsParams = (new ReflectionClass(AttendanceCorrectionSideEffects::class))->getConstructor()?->getParameters() ?? [];
    expect($sideEffectsParams)->toBeEmpty()
        ->and(app(AttendanceCorrectionSideEffects::class)->emptySummary())->not->toHaveKey('finding_closed');

    $employeeUser = unificationTestUser(UserRole::Employee);
    $employee = $employeeUser->employee;
    $action = app(RecordAttendance::class);

    Carbon::setTestNow('2026-12-08 01:00:00 UTC');
    $clockIn = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 10.0,
        selfie: UploadedFile::fake()->createWithContent(
            'in.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/b1cAAAAASUVORK5CYII='),
        ),
        timezone: AppTimezone::Wita,
    );

    Carbon::setTestNow('2026-12-08 09:30:00 UTC');
    $clockOut = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: WorkType::Office,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 10.0,
        selfie: UploadedFile::fake()->createWithContent(
            'out.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/b1cAAAAASUVORK5CYII='),
        ),
        timezone: AppTimezone::Wita,
    );

    expect($clockIn)->toBeInstanceOf(AttendanceRecord::class)
        ->and($clockIn->type)->toBe(AttendanceType::ClockIn)
        ->and($clockOut)->toBeInstanceOf(AttendanceRecord::class)
        ->and($clockOut->type)->toBe(AttendanceType::ClockOut)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id);
});
