<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Employee\AttendancePage;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\AttendanceCalendarService;
use App\Support\Attendance\AttendanceSelfie;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function userWithRole(UserRole $role, bool $withEmployee = true): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    if ($withEmployee) {
        Employee::query()->create([
            'user_id' => $user->id,
            'joined_at' => now()->toDateString(),
        ]);
    }

    return $user->fresh();
}

function riwayatPayload(TestResponse $response): array
{
    preg_match('/<script type="application\/json" data-riwayat-payload>(.*?)<\/script>/s', $response->getContent(), $matches);

    expect($matches)->toHaveCount(2);

    return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
}

test('guests are redirected from attendance pages to login', function () {
    $this->get(route('absensi'))->assertRedirect(route('login'));
    $this->get(route('riwayat-absensi.index'))->assertRedirect(route('login'));
    $this->get(route('riwayat-absensi.export'))->assertRedirect(route('login'));
    $this->get(route('riwayat-absensi.selfie', 1))->assertRedirect(route('login'));
    $this->get(route('admin.rekap-harian'))->assertRedirect(route('login'));
});

test('employees can visit the attendance clock page', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('absensi'))
        ->assertOk()
        ->assertSee(__('Absensi'))
        ->assertSee('Selamat datang')
        ->assertSee('text-xl font-bold tracking-tight', false)
        ->assertSee('size-14', false)
        ->assertDontSee(__('Kehadiran Pegawai'))
        ->assertSee('max-w-7xl', false)
        ->assertSee('aria-label="'.__('Buka notifikasi').'"', false)
        ->assertSee(__('Notifikasi'));
});

test('employees can visit their own attendance history', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertSee(__('Riwayat Absensi'))
        ->assertSee(__('Export'))
        ->assertSee(__('Absen'))
        ->assertSee(__('Tidak ada catatan absensi'))
        ->assertSee(__('Hari hadir'))
        ->assertSee(__('Absensi lengkap'))
        ->assertSee(__('Perlu ditinjau'))
        ->assertDontSee(__('Memiliki Clock In dan Clock Out yang valid.'))
        ->assertDontSee(__('Termasuk koreksi hadir dari admin.'))
        ->assertSee('grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3', false)
        ->assertSee('flex flex-col gap-3 sm:gap-5', false)
        ->assertSee('text-2xl leading-8 font-semibold sanmal-numeric', false)
        ->assertSee('flex w-full min-w-0 flex-row justify-end gap-2', false)
        ->assertSee('w-28 shrink-0 md:hidden', false)
        ->assertSee('w-28 shrink-0 sm:w-auto', false)
        ->assertSee('w-full whitespace-nowrap sm:w-auto', false)
        ->assertSee('p-3 sm:p-4', false)
        ->assertSee('min-h-8 min-w-0 items-center gap-2 text-sm leading-5', false)
        ->assertSee('aria-controls="attendance-history-filter-panel"', false)
        ->assertSee('x-show="isDesktop || filterOpen"', false)
        ->assertSee('x-show="isDesktop ? filterDesktopOpen : true"', false)
        ->assertSee("window.matchMedia('(min-width: 768px)')", false)
        ->assertSee('x-bind:role="isDesktop ? null : \'dialog\'"', false)
        ->assertSee('x-trap.noscroll="filterOpen && !isDesktop"', false)
        ->assertSee('x-bind:aria-expanded="filterOpen.toString()"', false)
        ->assertSee('md:static', false)
        ->assertDontSee(__('Periode:'))
        ->assertSee(__('Terbaru dahulu'))
        ->assertSee('name="direction"', false)
        ->assertDontSee(__('Maksimal 10 tanggal per halaman'))
        ->assertSee(__('Tidak ada catatan absensi pada rentang tanggal ini. Ubah rentang tanggal atau pilih Reset untuk melihat semua catatan.'))
        ->assertViewHas('activeFilterCount', 0);
});

test('employee leave request filters retain the generic modal presentation', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('permohonan.index'))
        ->assertOk()
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('x-trap.noscroll="filterOpen && !isDesktop"', false)
        ->assertSee(__('Filter permohonan'));
});

test('attendance history shows an initially collapsed collapsible filter above export on desktop', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $html = $this->get(route('riwayat-absensi.index'))->assertOk()->getContent();

    $panelPosition = strpos($html, 'id="attendance-history-filter-panel"');
    // Label tombol export dirender dengan whitespace di sekitar teksnya; topbar
    // ("Riwayat Export") juga mengandung kata "Export", jadi cocokkan label + ikon.
    preg_match('/>\s*'.preg_quote(__('Export'), '/').'\s*<svg/', $html, $exportMatch, PREG_OFFSET_CAPTURE);
    $exportPosition = $exportMatch[0][1] ?? false;
    $mobileTriggerPosition = strpos($html, 'class="w-28 shrink-0 md:hidden"');

    expect($panelPosition)->not->toBeFalse()
        ->and($exportPosition)->not->toBeFalse()
        ->and($mobileTriggerPosition)->not->toBeFalse()
        ->and($panelPosition)->toBeLessThan($exportPosition)
        ->and($mobileTriggerPosition)->toBeLessThan($exportPosition)
        ->and($html)->toContain('filterDesktopOpen: false')
        ->and($html)->toContain('class="w-28 shrink-0 md:hidden"')
        ->and($html)->toContain('x-on:click="filterDesktopOpen = !filterDesktopOpen"')
        ->and($html)->toContain('class="flex w-full min-w-0 flex-row justify-end gap-2 sm:w-auto"');
});

test('attendance history renders clickable photo preview and modal with download button without saved-photo text', function () {
    $employee = userWithRole(UserRole::Employee);

    $record = AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'selfie_path' => 'selfies/'.$employee->employee->id.'/attendance.jpg',
    ]);

    $response = $this->actingAs($employee)
        ->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertSee(route('riwayat-absensi.selfie', $record), false)
        ->assertSee('aria-controls="attendance-photo-preview-dialog"', false)
        ->assertSee('id="attendance-photo-preview-dialog"', false)
        ->assertSee(__('Unduh foto'))
        ->assertSee('1 aktivitas')
        ->assertDontSee(__('Foto tersimpan'))
        ->assertDontSee(__('Foto tersimpan di Drive'))
        ->assertDontSee(__('Foto tersedia'));

    $payloads = riwayatPayload($response);

    $photoPayload = $payloads['photos'][(string) $record->id];
    expect($photoPayload['url'])->toBe(route('riwayat-absensi.selfie', $record))
        ->and($photoPayload['downloadUrl'])->toBe(route('riwayat-absensi.selfie.download', $record));

    $payload = $payloads['events'][(string) $record->id];
    expect($payload)->not->toHaveKey('photoUrl')
        ->and($payload)->not->toHaveKey('photoDownloadUrl')
        ->and($payload)->not->toHaveKey('photoInDrive');
});

test('attendance history hides pagination when the selected range has one page', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertDontSee('aria-label="'.__('Navigasi halaman riwayat absensi').'"', false);
});

test('attendance history date filters use shared controls and retain submitted values', function () {
    $employee = userWithRole(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-03',
        ]))
        ->assertOk()
        ->assertSee('name="from"', false)
        ->assertSee('value="2026-11-01"', false)
        ->assertSee('name="to"', false)
        ->assertSee('value="2026-11-03"', false)
        ->assertSee('grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end', false)
        ->assertSee('flex w-full flex-col justify-end gap-2 sm:col-span-2 sm:flex-row lg:col-span-1', false)
        ->assertSee(__('Terapkan'))
        ->assertSee(__('Reset'))
        ->assertSee('aria-controls="attendance-history-filter-panel"', false)
        ->assertViewHas('activeFilterCount', 1);
});

test('attendance history counts only applied date and direction filters', function () {
    $employee = userWithRole(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-10-01',
            'to' => '2026-10-31',
            'direction' => 'asc',
        ]))
        ->assertOk()
        ->assertSee(__('Terlama dahulu'))
        ->assertDontSee('Periode:')
        ->assertViewHas('activeFilterCount', 2)
        ->assertViewHas('filters', fn (array $filters): bool => $filters['from'] === '2026-10-01'
            && $filters['to'] === '2026-10-31'
            && $filters['direction'] === 'asc');
});

test('saved address snapshots are visible to employees', function () {
    $employee = userWithRole(UserRole::Employee);
    $address = 'Jl. Contoh No. 10, Makassar, Sulawesi Selatan';

    $record = AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'accuracy_m' => 12,
        'address_snapshot' => $address,
    ]);

    $historyResponse = $this->actingAs($employee)
        ->get(route('riwayat-absensi.index'))
        ->assertOk();

    $payload = riwayatPayload($historyResponse)['events'][(string) $record->id];
    expect($payload['address'])->toBe($address);
});

test('attendance history treats zero latitude and longitude as valid coordinates', function () {
    $employee = userWithRole(UserRole::Employee);

    AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'location_status' => 'captured',
        'latitude' => 0,
        'longitude' => 0,
    ]);
    $record = AttendanceRecord::query()->sole();

    $response = $this->actingAs($employee)
        ->get(route('riwayat-absensi.index'))
        ->assertOk();

    $payload = riwayatPayload($response)['events'][(string) $record->id];

    expect($payload['hasLocationCoordinates'])->toBeTrue()
        ->and($payload['mapUrl'])->toContain('query=0.0000000%2C0.0000000');
});

test('employee attendance history details use human labels without technical diagnostics', function () {
    $employee = userWithRole(UserRole::Employee);

    AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'accuracy_m' => 12,
        'address_snapshot' => 'Jl. Contoh, Makassar',
    ]);

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertSee(__('Waktu tercatat'))
        ->assertSee(__('Waktu setelah penyesuaian'))
        ->assertSee(__('Titik lokasi'))
        ->assertSee(__('Ketepatan lokasi'))
        ->assertSee(__('Titik lokasi'))
        ->assertSee(__('Buka di Google Maps'))
        ->assertSee(__('Foto absensi'))
        ->assertDontSee(__('Zona waktu sesi'))
        ->assertDontSee(__('Zona waktu menggunakan fallback dan perlu ditinjau.'))
        ->assertDontSee(__('Identitas pekerjaan berasal dari baseline migrasi, bukan snapshot historis terverifikasi.'));
});

test('employees are forbidden from the admin attendance page', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('admin.rekap-harian'))->assertForbidden();
});

test('admins can visit the admin attendance page', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $this->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee(__('Rekap Kehadiran'));
});

test('admin attendance filters use a mobile-first responsive grid and full-width controls', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $this->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end', false)
        ->assertSee('w-full min-w-0', false)
        ->assertSee('w-full', false);
});

test('employees can download only their own private attendance photo', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $owner = userWithRole(UserRole::Employee);
    $otherEmployee = userWithRole(UserRole::Employee);
    $path = 'selfies/'.$owner->employee->id.'/2026/10/attendance.jpg';
    Storage::disk(AttendanceSelfie::DISK)->put($path, 'private-photo-content');

    $record = AttendanceRecord::create([
        'employee_id' => $owner->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'selfie_path' => $path,
    ]);

    $this->actingAs($owner)
        ->get(route('riwayat-absensi.selfie.download', $record))
        ->assertOk()
        ->assertHeader('content-disposition');

    $this->actingAs($otherEmployee)
        ->get(route('riwayat-absensi.selfie.download', $record))
        ->assertForbidden();
});

test('admins can download private attendance photos', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $owner = userWithRole(UserRole::Employee);
    $admin = userWithRole(UserRole::Admin);
    $path = 'selfies/'.$owner->employee->id.'/2026/10/attendance.jpg';
    Storage::disk(AttendanceSelfie::DISK)->put($path, 'private-photo-content');

    $record = AttendanceRecord::create([
        'employee_id' => $owner->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'selfie_path' => $path,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.attendance.selfie.download', $record))
        ->assertOk()
        ->assertHeader('content-disposition');
});

test('attendance camera controls reflect camera availability and video readiness', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $this->get(route('absensi'))
        ->assertOk()
        ->assertSee('facingMode ===', false)
        ->assertSee('! canSwitchCamera', false)
        ->assertSee('! videoReady', false)
        ->assertSee('! locationSnapshotReady', false)
        ->assertSee('locationStatusMessage', false)
        ->assertSee('error && active', false)
        ->assertSee('$dispatch(\'attendance-camera-open\')', false)
        ->assertSee(__('Absen Masuk'));
});
test('attendance page renders the shared full-size photo preview when a selfie is available', function () {
    $employee = userWithRole(UserRole::Employee);

    $this->actingAs($employee)
        ->get(route('absensi'))
        ->assertOk()
        ->assertSee('watermarkPreview', false)
        ->assertSee('flex w-full items-center gap-2 pt-1', false)
        ->assertDontSee(__('Lihat foto ukuran penuh'));

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selfie', UploadedFile::fake()->image('attendance.jpg'))
        ->assertSee('previewOpen', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('fixed inset-0 z-50 flex items-center justify-center', false)
        ->assertSee('x-on:click.self="previewOpen = false"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('max-h-[calc(100dvh-7rem)]', false)
        ->assertSee('download="foto-absensi.', false)
        ->assertSee('max-w-[calc(100vw-3.5rem)] rounded-lg object-contain', false);
});

test('attendance photo preview provides a download link for the captured temporary photo', function () {
    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selfie', UploadedFile::fake()->image('attendance.jpg'))
        ->assertSee('download="foto-absensi.', false)
        ->assertSee(__('Unduh'));
});

test('employees receive an ungrouped sidebar and mobile header drawer without bottom navigation', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $response = $this->get(route('absensi'))
        ->assertOk()
        ->assertSee('data-flux-sidebar-toggle', false)
        ->assertSee('collapsible="true"', false)
        ->assertSee('data-flux-sidebar-collapse', false)
        ->assertSee('aria-label="Navigasi utama"', false)
        ->assertSee(__('Beranda'))
        ->assertSee(__('Absensi'))
        ->assertSee(__('Riwayat'))
        ->assertSee(__('Permohonan'))
        ->assertSee(__('Lembur'))
        ->assertDontSee(__('Aktivitas Pegawai'))
        ->assertDontSee('fixed inset-x-0 bottom-0', false)
        ->assertDontSee(__('Operasional'))
        ->assertDontSee(__('Master Data'))
        ->assertDontSee('data-test="sidebar-group-separator"', false);

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@data-flux-sidebar-item]')->length)->toBe(5);
});

test('admins retain personal employee navigation alongside a single administration group', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $response = $this->get(route('absensi'))
        ->assertOk()
        ->assertSee(__('Absensi'))
        ->assertSee(__('Riwayat'))
        ->assertSee(__('Dashboard Pribadi'))
        ->assertSee(__('Permohonan Saya'))
        ->assertSee(__('Lembur Saya'))
        ->assertSee(__('Aktivitas Saya'))
        ->assertSee(__('Administrasi'))
        ->assertDontSee(__('Data Master'))
        ->assertSee(__('Audit Log'))
        ->assertDontSee(__('Platform'))
        ->assertSee('aria-label="Navigasi utama"', false);

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $headings = [];

    foreach ($xpath->query('//*[@aria-label="Navigasi utama"]//span') as $span) {
        $text = trim($span->textContent);

        if (in_array($text, [__('Aktivitas Saya'), __('Administrasi'), __('Data Master'), __('Sistem')], true)) {
            $headings[] = $text;
        }
    }

    expect($headings)->toBe([__('Aktivitas Saya'), __('Administrasi')]);
});

test('admin sidebar administration group keeps the items in order', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $response = $this->get(route('absensi'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $nav = $xpath->query('//*[@aria-label="Navigasi utama"]')->item(0);

    expect($nav)->not->toBeNull();

    $labels = [];

    foreach ($xpath->query('.//*[@data-flux-sidebar-item]', $nav) as $item) {
        $labels[] = trim(preg_replace('/\s+/u', ' ', $item->textContent));
    }

    $administrasiIndex = null;

    foreach ($labels as $i => $label) {
        if (str_contains($label, __('Rekap Kehadiran'))) {
            $administrasiIndex = $i;
            break;
        }
    }

    expect($administrasiIndex)->not->toBeNull();
    expect($labels[$administrasiIndex])->toContain(__('Rekap Kehadiran'))
        ->and($labels[$administrasiIndex + 1])->toContain(__('Pengajuan'))
        ->and($labels[$administrasiIndex + 2])->toContain(__('Pegawai'))
        ->and($labels[$administrasiIndex + 3])->toContain(__('Audit Log'));
});

test('Flux main is a direct body child on the key admin and employee pages', function () {
    $admin = userWithRole(UserRole::Admin);
    $employee = userWithRole(UserRole::Employee);

    foreach ([route('dashboard'), route('admin.rekap-harian')] as $url) {
        $response = $this->actingAs($admin)->get($url)->assertOk();
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);

        $main = $xpath->query('//body/*[@data-flux-main]')->item(0);

        expect($xpath->query('//body/*[@data-flux-main]')->length)->toBe(1)
            ->and($main?->getAttribute('class') ?? '')->not->toContain('overflow-y-auto')
            ->and($main?->getAttribute('class') ?? '')->not->toContain('overscroll-contain')
            ->and($response->getContent())->not->toContain('data-flux-main-inset');
    }

    $response = $this->actingAs($employee)->get(route('absensi'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $main = $xpath->query('//body/*[@data-flux-main]')->item(0);

    expect($xpath->query('//body/*[@data-flux-main]')->length)->toBe(1)
        ->and($main?->getAttribute('class') ?? '')->not->toContain('overflow-y-auto')
        ->and($main?->getAttribute('class') ?? '')->not->toContain('overscroll-contain')
        ->and($response->getContent())->not->toContain('data-flux-main-inset')
        ->and($response->getContent())->not->toContain('pb-[calc(4rem+env(safe-area-inset-bottom))]');
});

test('inline sidebar and full-width main use their dedicated surfaces', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $this->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('bg-sanmal-surface-page p-0', false)
        ->assertDontSee('border-e border-sanmal-border', false);
});

test('admin sidebar hides brand and theme controls when collapsed', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $this->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('in-data-flux-sidebar-collapsed-desktop:hidden', false);
});

test('admin sidebar collapse control stays visible and sidebar prevents horizontal overflow', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $this->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('overflow-x-hidden', false)
        ->assertSee('data-flux-sidebar-collapse', false);
});

test('collapsed admin sidebar keeps every navigation item visible as an icon', function () {
    $this->actingAs(userWithRole(UserRole::Admin));

    $response = $this->get(route('admin.rekap-harian'))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@data-flux-sidebar-item]')->length)->toBe(11)
        ->and(substr_count($response->getContent(), 'data-test="sidebar-group-separator"'))->toBe(2)
        ->and($response->getContent())->not->toContain('aria-label="Sistem"')
        ->and($response->getContent())->toContain('in-data-flux-sidebar-collapsed-desktop:mx-auto')
        ->and($response->getContent())->not->toContain('in-data-flux-sidebar-collapsed-desktop:ms-1.5')
        ->and($response->getContent())->toContain('in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden')
        ->and($response->getContent())->toContain('data-flux-sidebar-item')
        ->and($response->getContent())->toContain('in-data-flux-sidebar-collapsed-desktop:hidden')
        ->and($response->getContent())->toContain('in-data-flux-sidebar-collapsed-desktop:block');
});

test('attendance overtime detail action navigates to the employee overtime requests page', function () {
    $employee = userWithRole(UserRole::Employee);

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);

    OvertimeRequest::create([
        'employee_id' => $employee->employee->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'clock_in_record_id' => $clockIn->id,
        'reason' => 'Penyelesaian pekerjaan kalibrasi.',
        'scheduled_start_at' => now('Asia/Makassar')->addHour(),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::AwaitingPhoto,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);

    $this->actingAs($employee)
        ->get(route('absensi'))
        ->assertOk()
        ->assertSee('grid grid-cols-1 items-stretch gap-3 sm:grid-cols-2', false)
        ->assertSee('href="'.route('lembur.index').'"', false)
        ->assertSee(__('Lihat detail'))
        ->assertDontSee('overtime-details', false)
        ->assertSee('wire:submit="requestOvertime"', false);
});

test('attendance page orders calendar, time summary, status cards, and one attendance form with its action', function () {
    $this->actingAs(userWithRole(UserRole::Employee));

    $html = $this->get(route('absensi'))
        ->assertOk()
        ->assertSee('wire:click="openMonthlyCalendar"', false)
        ->assertSee(__('Total kerja'))
        ->assertSee(__('Status kehadiran'))
        ->assertSee(__('Lembur'))
        ->assertSee('id="attendance-form"', false)
        ->assertSee(__('Absen Masuk'))
        ->getContent();

    $calendarPosition = strpos($html, 'wire:click="openMonthlyCalendar"');
    $summaryPosition = strpos($html, __('Total kerja'));
    $statusPosition = strpos($html, __('Status kehadiran'));
    $formPosition = strpos($html, 'id="attendance-form"');
    $actionPosition = strpos($html, __('Absen Masuk'), $formPosition);
    $formClosePosition = strpos($html, '</form>', $formPosition);

    expect($calendarPosition)->not->toBeFalse()
        ->and($summaryPosition)->not->toBeFalse()
        ->and($statusPosition)->not->toBeFalse()
        ->and($formPosition)->not->toBeFalse()
        ->and($actionPosition)->not->toBeFalse()
        ->and($formClosePosition)->not->toBeFalse()
        ->and($calendarPosition)->toBeLessThan($summaryPosition)
        ->and($summaryPosition)->toBeLessThan($statusPosition)
        ->and($statusPosition)->toBeLessThan($formPosition)
        ->and($formPosition)->toBeLessThan($actionPosition)
        ->and($actionPosition)->toBeLessThan($formClosePosition);
});

test('attendance calendar opens a monthly grid and synchronizes the selected date back to the week', function () {
    $this->travelTo(Carbon::parse('2026-12-03 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    $component = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->assertSee('wire:click="openMonthlyCalendar"', false)
        ->assertSee('aria-controls="attendance-month-calendar-dialog"', false)
        ->set('selectedDate', '2026-11-18')
        ->call('openMonthlyCalendar')
        ->assertSet('showMonthlyCalendar', true)
        ->assertSet('calendarMonth', '2026-11-01');

    expect(substr_count($component->html(), 'attendance-month-day-'))->toBe(42);

    $component
        ->call('shiftCalendarMonth', 1)
        ->assertSet('calendarMonth', '2026-12-01')
        ->call('selectCalendarDate', '2026-12-02')
        ->assertSet('selectedDate', '2026-12-02')
        ->assertSet('calendarMonth', '2026-12-01')
        ->assertSet('showMonthlyCalendar', false);
});

test('attendance history defaults to the current WITA month through today', function () {
    $this->travelTo(Carbon::parse('2026-11-04 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    foreach (['2026-10-31', '2026-11-03', '2026-11-05'] as $date) {
        AttendanceRecord::create([
            'employee_id' => $employee->employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 08:00:00', 'Asia/Makassar')->utc(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertSee('name="from"', false)
        ->assertSee('value="2026-11-01"', false)
        ->assertSee('name="to"', false)
        ->assertSee('value="2026-11-04"', false)
        ->assertViewHas('filters', fn (array $filters): bool => $filters['from'] === '2026-11-01'
            && $filters['to'] === '2026-11-04');
});

test('attendance history paginates by date groups and keeps every event for a date together', function () {
    $this->travelTo(Carbon::parse('2026-11-20 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    for ($offset = 0; $offset < 11; $offset++) {
        $date = Carbon::parse('2026-11-01')->addDays($offset)->toDateString();

        $clockIn = AttendanceRecord::create([
            'employee_id' => $employee->employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 08:00:00', 'Asia/Makassar')->utc(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);

        AttendanceRecord::create([
            'employee_id' => $employee->employee->id,
            'session_anchor_id' => $clockIn->id,
            'type' => AttendanceType::ClockOut,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 17:00:00', 'Asia/Makassar')->utc(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-11',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertViewHas('dateGroups', function ($groups): bool {
            $lastPageGroup = $groups->first();

            return $groups->total() === 11
                && $groups->perPage() === 10
                && $groups->count() === 1
                && $lastPageGroup['date'] === '2026-11-01'
                && $lastPageGroup['events']->count() === 2
                && $lastPageGroup['events']->first()->type === AttendanceType::ClockIn
                && $lastPageGroup['events']->last()->type === AttendanceType::ClockOut;
        })
        ->assertViewHas('summary', fn (array $summary): bool => $summary['present_days'] === 11
            && $summary['complete_days'] === 11
            && $summary['needs_review_days'] === 0);
});

test('attendance history summary respects administrative present corrections without inventing events', function () {
    $this->travelTo(Carbon::parse('2026-11-04 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);
    $admin = userWithRole(UserRole::Admin);

    DailyStatusCorrection::create([
        'employee_id' => $employee->employee->id,
        'attendance_date' => '2026-11-03',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Koreksi administratif.',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-04',
        ]))
        ->assertOk()
        ->assertViewHas('summary', fn (array $summary): bool => $summary['present_days'] === 1
            && $summary['complete_days'] === 0
            && $summary['needs_review_days'] === 0)
        ->assertViewHas('dateGroups', fn ($groups): bool => $groups->total() === 1
            && $groups->first()['date'] === '2026-11-03'
            && $groups->first()['events']->isEmpty());
});

test('attendance history keeps a cross-midnight clock-out in its clock-in anchor date group', function () {
    $this->travelTo(Carbon::parse('2026-11-05 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-03 23:30:00', 'Asia/Makassar')->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-03',
    ]);

    AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-04 01:00:00', 'Asia/Makassar')->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-04',
    ]);

    $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-11-03',
            'to' => '2026-11-03',
        ]))
        ->assertOk()
        ->assertViewHas('dateGroups', function ($groups): bool {
            $group = $groups->first();

            return $groups->total() === 1
                && $group['date'] === '2026-11-03'
                && $group['events']->count() === 2
                && $group['events']->last()->type === AttendanceType::ClockOut
                && $group['events']->last()->effectiveRecordedAtLocal()->toDateString() === '2026-11-04';
        })
        ->assertViewHas('summary', fn (array $summary): bool => $summary['present_days'] === 1
            && $summary['complete_days'] === 1
            && $summary['needs_review_days'] === 0);
});

test('attendance history renders date groups and event detail dialog using the canonical daily status data', function () {
    $this->travelTo(Carbon::parse('2026-11-04 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);
    $record = AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-03 08:00:00', 'Asia/Makassar')->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-03',
        'location_status' => 'captured',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'accuracy_m' => 12,
        'address_snapshot' => null,
        'selfie_path' => 'selfies/'.$employee->employee->id.'/2026/11/attendance.jpg',
    ]);

    $response = $this->actingAs($employee)
        ->get(route('riwayat-absensi.index', [
            'from' => '2026-11-01',
            'to' => '2026-11-04',
        ]))
        ->assertOk()
        ->assertSee(__('Riwayat per tanggal'))
        ->assertSee(__('Hari hadir'))
        ->assertSee(__('Lihat detail'))
        ->assertSee('attendance-event-detail-title', false)
        ->assertSee('openEvent($el.dataset.eventId, $el)', false)
        ->assertSee('data-event-id=', false)
        ->assertViewHas('dateGroups', fn ($groups): bool => $groups->total() === 1
            && $groups->first()['date'] === '2026-11-03'
            && $groups->first()['events']->count() === 1);

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $exportLinks = $xpath->query('//a[contains(@href, "/riwayat-absensi/ekspor")]');

    // Opsi Hari ini, Minggu ini, Bulan ini, dan rentang sesuai filter halaman.
    expect($exportLinks->length)->toBe(4);

    $exportUrl = collect($exportLinks)
        ->map(fn ($link): string => html_entity_decode($link->getAttribute('href')))
        ->first(fn (string $href): bool => str_contains($href, 'from=2026-11-01') && str_contains($href, 'to=2026-11-04'));
    expect($exportUrl)->not->toBeNull()
        ->and($exportUrl)->toContain('from=2026-11-01')
        ->and($exportUrl)->toContain('to=2026-11-04');
});

test('attendance history does not expose a map link for unverified GPS coordinates', function () {
    $employee = userWithRole(UserRole::Employee);
    AttendanceRecord::create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'location_status' => 'unavailable',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
    ]);
    $record = AttendanceRecord::query()->sole();

    $response = $this->actingAs($employee)->get(route('riwayat-absensi.index', [
        'from' => now('Asia/Makassar')->toDateString(),
        'to' => now('Asia/Makassar')->toDateString(),
    ]))->assertOk();

    $payload = riwayatPayload($response)['events'][(string) $record->id];

    expect($payload['mapUrl'])->toBeNull()
        ->and($response->getContent())->toContain('attendance-event-detail-title');
});

test('attendance calendar month indicators return a Monday-aligned 42-day map matching the weekly strip', function () {
    $this->travelTo(Carbon::parse('2026-11-18 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);
    $admin = userWithRole(UserRole::Admin);

    DailyStatusCorrection::create([
        'employee_id' => $employee->employee->id,
        'attendance_date' => '2026-11-17',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Koreksi administratif.',
        'created_by' => $admin->id,
    ]);

    DailyStatusCorrection::create([
        'employee_id' => $employee->employee->id,
        'attendance_date' => '2026-11-18',
        'status' => DailyAttendanceStatus::NeedsReview,
        'reason' => 'Perlu ditinjau.',
        'created_by' => $admin->id,
    ]);

    $component = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-11-18');

    $instance = $component->instance();
    $indicators = $instance->calendarIndicatorsForMonth('2026-11');
    $weekIndicators = collect($instance->weekCalendarDays)
        ->mapWithKeys(fn (array $day) => [$day['date'] => $day['indicator']])
        ->all();

    expect($indicators)
        ->toHaveCount(42)
        ->and(array_key_first($indicators))->toBe('2026-10-26')
        ->and(array_key_last($indicators))->toBe('2026-12-06')
        ->and($indicators['2026-11-17'])->toBe('present')
        ->and($indicators['2026-11-18'])->toBe('review')
        ->and($indicators['2026-11-19'])->toBeNull();

    foreach ($weekIndicators as $date => $status) {
        expect($indicators[$date])->toBe($status);
    }
});

test('attendance calendar rejects malformed or impossible month values', function () {
    $employee = userWithRole(UserRole::Employee);
    $instance = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->instance();

    foreach (['2026-1', '2026-13', '2026-00', '2026-11-01', 'not-a-month', '2026-11'."\0"] as $month) {
        expect(fn () => $instance->calendarIndicatorsForMonth($month))
            ->toThrow(HttpException::class);
    }
});

test('attendance calendar selection rejects malformed and impossible date-only values', function () {
    $employee = userWithRole(UserRole::Employee);
    $instance = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->instance();

    foreach (['2026-2-03', '2026-02-30', '2026-13-01', 'not-a-date', '2026-11-10'."\0"] as $date) {
        expect(fn () => $instance->selectCalendarDate($date))
            ->toThrow(HttpException::class);
    }
});

test('attendance calendar selection accepts a valid date outside the legacy 42-day grid and updates the week', function () {
    $this->travelTo(Carbon::parse('2027-01-01 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-11-18')
        ->call('selectCalendarDate', '2026-12-31')
        ->assertSet('selectedDate', '2026-12-31')
        ->assertSet('calendarMonth', '2026-12-01')
        ->assertSet('showMonthlyCalendar', false)
        ->assertSee('Kam', false);
});

test('attendance calendar allows selecting valid future dates from both selection actions', function () {
    $this->travelTo(Carbon::parse('2026-11-18 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-11-17')
        ->call('selectCalendarDate', '2026-11-19')
        ->assertSet('selectedDate', '2026-11-19')
        ->assertSet('calendarMonth', '2026-11-01')
        ->assertSet('showMonthlyCalendar', false)
        ->call('selectDate', '2026-11-20')
        ->assertSet('selectedDate', '2026-11-20');
});

test('attendance calendar allows selecting today from a different week (klik Hari ini)', function () {
    $this->travelTo(Carbon::parse('2026-11-18 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-11-10')
        ->call('selectDate', '2026-11-18')
        ->assertSet('selectedDate', '2026-11-18')
        ->assertSet('calendarMonth', '2026-11-01');
});

test('attendance week navigation can move freely into future weeks while rejecting invalid directions', function () {
    $this->travelTo(Carbon::parse('2026-11-18 12:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->set('selectedDate', '2026-11-10')
        ->call('shiftWeek', 1)
        ->assertSet('selectedDate', '2026-11-16')
        ->call('shiftWeek', 1)
        ->assertSet('selectedDate', '2026-11-23')
        ->call('shiftWeek', -1)
        ->assertSet('selectedDate', '2026-11-16');

    $instance = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->instance();

    expect(fn () => $instance->shiftWeek(0))->toThrow(HttpException::class);
});

test('employee attendance keeps the shared calendar with month indicators and Indonesian labels', function () {
    $this->travelTo(Carbon::parse('2026-03-10 09:00:00', 'Asia/Makassar'));
    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->assertSee('data-calendar-week-strip="employee"', false)
        ->assertSee('data-calendar-month-trigger', false)
        ->assertSee('shiftWeek(-1)', false)
        ->assertSee('shiftWeek(1)', false)
        ->assertSee('Maret 2026')
        ->assertSee('attendance-week-day-', false)
        ->assertSee('Tidak ada catatan');
});

test('employee weekly calendar keeps future dates and forward navigation enabled in the Livewire fallback', function () {
    $this->travelTo(Carbon::parse('2026-11-18 12:00:00', 'Asia/Makassar'));
    $employee = userWithRole(UserRole::Employee);

    $html = Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->html();

    expect($html)
        ->toContain('wire:click="selectDate(\'2026-11-19\')"')
        ->not->toContain('data-calendar-week-next disabled');
});

test('employee weekly calendar keeps its existing seven dates between week navigation controls', function () {
    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->assertSee('data-calendar-week-strip="employee"', false)
        ->assertSee('data-calendar-week-previous', false)
        ->assertSee('data-calendar-week-next', false)
        ->assertSee('wire:click="shiftWeek(-1)"', false)
        ->assertSee('wire:click="shiftWeek(1)"', false)
        ->assertSee('wire:click="openMonthlyCalendar"', false)
        ->assertSee('data-calendar-month-trigger', false)
        ->assertSee(__('Hari ini'));
});

test('admin weekly calendar keeps its Alpine navigation contract', function () {
    $this->actingAs(userWithRole(UserRole::Admin))
        ->get(route('admin.rekap-harian'))
        ->assertOk()
        ->assertSee('Tanggal rekap')
        ->assertSee('name="date"', false);

    $this->blade('<x-attendance.calendar :week-days="[]" :selected-date="\'2026-11-03\'" :selected-month-label="\'November 2026\'" :calendar-month-label="\'November 2026\'" :today-date="\'2026-11-03\'" interaction="alpine" />')
        ->assertSee('x-on:click="$dispatch(\'admin-calendar-week\', { direction: -1 })"', false)
        ->assertSee('x-on:click="$dispatch(\'admin-calendar-week\', { direction: 1 })"', false)
        ->assertDontSee('data-calendar-week-strip="employee"', false);
});

test('employee calendar hides future no-record indicators but keeps approved leave and scheduled overtime', function () {
    $this->travelTo(Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar'));

    $employee = userWithRole(UserRole::Employee);
    $leaveType = LeaveType::create([
        'code' => 'cuti',
        'name' => 'Cuti',
        'is_active' => true,
    ]);
    $permissionType = LeaveType::create([
        'code' => 'izin',
        'name' => 'Izin',
        'is_active' => true,
    ]);
    $sickType = LeaveType::create([
        'code' => 'sakit',
        'name' => 'Sakit',
        'is_active' => true,
    ]);

    foreach ([
        [$leaveType, '2026-11-11'],
        [$permissionType, '2026-11-12'],
        [$sickType, '2026-11-13'],
    ] as [$type, $date]) {
        LeaveRequest::create([
            'employee_id' => $employee->employee->id,
            'leave_type_id' => $type->id,
            'start_date' => $date,
            'end_date' => $date,
            'reason' => 'Pengajuan terjadwal.',
            'status' => LeaveRequestStatus::Approved,
        ]);
    }

    OvertimeRequest::create([
        'employee_id' => $employee->employee->id,
        'session_date' => '2026-11-14',
        'clock_in_record_id' => null,
        'reason' => 'Penyelesaian pekerjaan terjadwal.',
        'scheduled_start_at' => Carbon::parse('2026-11-14 18:00:00', 'Asia/Makassar'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    $indicators = app(AttendanceCalendarService::class)
        ->indicatorsForRange($employee->employee, '2026-11-10', '2026-11-15');

    expect($indicators)
        ->toHaveKey('2026-11-10', 'none')
        ->toHaveKey('2026-11-11', 'leave')
        ->toHaveKey('2026-11-12', 'permission')
        ->toHaveKey('2026-11-13', 'sick')
        ->toHaveKey('2026-11-14', 'overtime')
        ->toHaveKey('2026-11-15', null);
});

test('employee month and week date picker is one combined month trigger', function () {
    $employee = userWithRole(UserRole::Employee);

    Livewire::actingAs($employee)
        ->test(AttendancePage::class)
        ->assertSee('data-calendar-month-trigger', false)
        ->assertSee('wire:click="openMonthlyCalendar"', false)
        ->assertDontSee('aria-label="'.__('Buka kalender bulanan').'"', false);
});
