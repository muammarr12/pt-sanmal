<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmployeeAccountCredential;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;

function employeePageAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
    ])->save();

    return $user;
}

function employeePageRecord(string $name, string $number, bool $active = true, ?string $phone = null): Employee
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => $active,
    ])->save();

    return Employee::query()->create([
        'user_id' => $user->id,
        'position' => 'calibration_technician',
        'employee_number' => $number,
        'phone' => $phone,
    ]);
}

it('renders employee cards for narrower screens and a table for wide screens', function () {
    $employee = employeePageRecord('Pegawai Tampilan Hybrid', 'EMP-HYBRID');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('lg:grid-cols-2 xl:hidden', false)
        ->assertSee('bg-sanmal-surface-card', false)
        ->assertSee('overflow-x-auto overscroll-x-contain', false)
        ->assertSee('role="region"', false)
        ->assertSee('Tabel manajemen akun', false)
        ->assertSee('scope="col"', false)
        ->assertSee('<dt', false)
        ->assertSee('<dd', false)
        ->assertSee('Pegawai Tampilan Hybrid')
        ->assertSee('EMP-HYBRID')
        ->assertSee('Edit akun')
        ->assertSee(route('admin.pegawai.edit', $employee), false)
        ->assertSee('Cari akun')
        ->assertSee('Status akun');
});

it('shows phone numbers in mobile cards and the desktop table, with an explicit empty value', function () {
    employeePageRecord('Pegawai Dengan Telepon', 'EMP-TELPON', true, '0812345678901234567890');
    employeePageRecord('Pegawai Tanpa Telepon', 'EMP-TANPA-TELPON');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Nomor telepon')
        ->assertSee('Telepon')
        ->assertSee('0812345678901234567890')
        ->assertSee('Pegawai Tanpa Telepon')
        ->assertSee('—');
});

it('does not include phone numbers in employee search', function () {
    employeePageRecord('Pegawai Kontak Rahasia', 'EMP-KONTAK', true, '081299887766');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['q' => '081299887766']))
        ->assertOk()
        ->assertSee('Belum ada akun yang sesuai dengan filter.')
        ->assertDontSee('Pegawai Kontak Rahasia');
});

it('shows role and position as separate values for Employee and Admin accounts', function () {
    employeePageRecord('Pegawai Dengan Jabatan', 'EMP-POSISI');

    $admin = User::factory()->create(['name' => 'Staf Administrasi']);
    $admin->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
    ])->save();

    Employee::query()->create([
        'user_id' => $admin->id,
        'employee_number' => 'EMP-ADMIN',
        'position' => 'admin_cs',
    ]);

    $superadmin = User::factory()->create();
    $superadmin->forceFill([
        'role' => UserRole::Superadmin,
        'is_active' => true,
    ])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Pegawai')
        ->assertSee('Teknisi')
        ->assertSee('Admin')
        ->assertSee('Staf Administrasi');
});

it('keeps employee search and account status filters working', function () {
    employeePageRecord('Pegawai Aktif Filter', 'EMP-AKTIF', true);
    employeePageRecord('Pegawai Nonaktif Filter', 'EMP-NONAKTIF', false);

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['q' => 'EMP-AKTIF', 'status' => 'active']))
        ->assertOk()
        ->assertSee('Pegawai Aktif Filter')
        ->assertDontSee('Pegawai Nonaktif Filter');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee('Pegawai Nonaktif Filter')
        ->assertDontSee('Pegawai Aktif Filter');
});

it('sorts employee accounts by the selected sortable columns across the result set', function () {
    employeePageRecord('Zulu Account', 'EMP-020');
    employeePageRecord('Alpha Account', 'EMP-010');

    $adminUser = User::factory()->create(['name' => 'Admin Account']);
    $adminUser->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    Employee::query()->create([
        'user_id' => $adminUser->id,
        'employee_number' => 'EMP-030',
        'position' => 'admin_cs',
    ]);

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.index', ['sort' => 'account', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['Admin Account', 'Alpha Account', 'Zulu Account']);

    $this->get(route('admin.pegawai.index', ['sort' => 'account', 'direction' => 'desc']))
        ->assertOk()
        ->assertSeeInOrder(['Zulu Account', 'Alpha Account', 'Admin Account']);

    $this->get(route('admin.pegawai.index', ['sort' => 'number', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['EMP-010', 'EMP-020', 'EMP-030']);

    $this->get(route('admin.pegawai.index', ['sort' => 'role', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['Admin Account', 'Alpha Account', 'Zulu Account']);

    $this->get(route('admin.pegawai.index', ['sort' => 'position', 'direction' => 'asc']))
        ->assertOk()
        ->assertSeeInOrder(['EMP-030', 'EMP-010', 'EMP-020']);
});

it('preserves employee filters while sorting and safely falls back for invalid sort parameters', function () {
    employeePageRecord('Pegawai Filter Z', 'EMP-FILTER-Z');
    employeePageRecord('Pegawai Filter A', 'EMP-FILTER-A');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', [
            'q' => 'EMP-FILTER',
            'status' => 'active',
            'sort' => 'not-a-column',
            'direction' => 'sideways',
        ]))
        ->assertOk()
        ->assertSee('Pegawai Filter A')
        ->assertSee('Pegawai Filter Z')
        ->assertSee('name="q"', false)
        ->assertSee('name="status"', false)
        ->assertSee('aria-sort="ascending"', false)
        ->assertSee('q=EMP-FILTER', false)
        ->assertSee('status=active', false)
        ->assertSee('sort=number', false)
        ->assertSee('direction=desc', false);
});

it('shows an empty state when no employees match the filters', function () {
    employeePageRecord('Pegawai Ada', 'EMP-ADA');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['q' => 'tidak-ditemukan']))
        ->assertOk()
        ->assertSee('Belum ada akun yang sesuai dengan filter.');
});

it('shows the add employee button only to superadmin', function () {
    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertDontSee('Tambah akun')
        ->assertDontSee(route('admin.pegawai.create'), false);

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Tambah akun')
        ->assertSee(route('admin.pegawai.create'), false);
});

it('uses the same pending status badge on mobile cards and the desktop table', function () {
    $employee = employeePageRecord('Pegawai Menunggu', 'EMP-PENDING');
    $employee->user->forceFill(['must_change_password' => true])->save();

    $content = $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Menunggu aktivasi')
        ->getContent();

    expect(substr_count($content, 'sanmal-badge-warning'))->toBeGreaterThanOrEqual(2);
});

it('shows the result summary and a reset link only while filters are applied', function () {
    employeePageRecord('Pegawai Ringkasan', 'EMP-RINGKAS');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('dari 1')
        ->assertDontSee('Atur ulang');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['q' => 'EMP-RINGKAS']))
        ->assertOk()
        ->assertSee('Atur ulang');
});

it('shows the long pending status label on the employee management page', function () {
    $employee = employeePageRecord('Pegawai Detail Menunggu', 'EMP-DETAIL');
    $employee->user->forceFill(['must_change_password' => true])->save();

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Menunggu aktivasi / ganti password')
        ->assertDontSee('Akun nonaktif tidak dapat menggunakan aplikasi')
        ->assertDontSee('Status aktivasi akun dan verifikasi email merupakan dua hal terpisah');
});

it('uses the shared single-date picker for employee joined dates on create and edit', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();
    $employee = employeePageRecord('Pegawai Datepicker', 'EMP-DATEPICKER');
    $employee->forceFill(['joined_at' => '2026-11-10'])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->assertSee('data-date-picker-mode="single"', false)
        ->assertSee('name="joined_at"', false);

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('data-date-picker-mode="single"', false)
        ->assertSee('name="joined_at"', false)
        ->assertSee('value="2026-11-10"', false);
});

it('restores the joined date after a validation redirect to employee creation', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->withSession([
        '_old_input' => ['joined_at' => '2026-11-10'],
    ])
        ->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->assertSee('value="2026-11-10"', false)
        ->assertSee('data-date-picker-mode="single"', false);
});

it('renders the employee data section heading across the two-column create form grid', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->assertSee('Data kepegawaian')
        ->assertSee('Jenis akun')
        ->assertSee('Admin CS')
        ->assertSee('Supervisor')
        ->assertSee('Teknisi')
        ->assertSee('Marketing')
        ->assertSee('QC')
        ->assertSee('PKL/Magang')
        ->assertSee('name="employee_number"', false)
        ->assertSee('sm:grid-cols-2', false)
        ->assertSee('sm:col-span-2', false)
        ->assertSee('type="tel"', false);
});

it('keeps the create form concise and reserves superadmin creation for terminal bootstrap', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->assertSee('Jenis akun')
        ->assertSee('value="employee"', false)
        ->assertSee('value="admin"', false)
        ->assertDontSee('value="superadmin"', false)
        ->assertDontSee('Dibuat otomatis oleh sistem dan tidak dapat diubah.')
        ->assertDontSee('Password sementara dibuat otomatis.');
});

it('renders unique position control ids on the create page', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $content = $this->actingAs($superadmin)
        ->get(route('admin.pegawai.create'))
        ->assertOk()
        ->getContent();

    expect(substr_count($content, 'id="employee-position"'))->toBe(1)
        ->and(substr_count($content, 'id="admin-position"'))->toBe(0)
        ->and(substr_count($content, 'name="position"'))->toBe(1);
});

it('renders unique position control ids on the edit page and uses one password feedback live region', function () {
    $employee = employeePageRecord('Pegawai Aksesibel', 'EMP-AKSESIBEL');
    // Password sementara (dan satu live region feedback-nya) hanya dirender
    // untuk akun aktif yang wajib mengganti password dan punya kredensial.
    $employee->user->forceFill(['must_change_password' => true])->save();
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
    ]);
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $content = $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->getContent();

    expect(substr_count($content, 'id="employee-position"'))->toBe(1)
        ->and(substr_count($content, 'id="admin-position"'))->toBe(0)
        ->and(substr_count($content, 'name="position"'))->toBe(1)
        ->and(substr_count($content, 'x-show="message"'))->toBe(1)
        ->and($content)->not->toContain('x-show="copied"');
});

it('explains access and token consequences when an active account is deactivated', function () {
    $employee = employeePageRecord('Pegawai Deaktivasi', 'EMP-DEAKTIVASI');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('initialIsActive && !accountActive', false)
        ->assertSee('tidak dapat login atau menggunakan aplikasi')
        ->assertSee('Tautan aktivasi dan reset kata sandi yang masih berlaku juga akan dibatalkan.');
});

it('keeps the editable role select bound for Employee and Admin accounts', function () {
    $employee = employeePageRecord('Pegawai Role Default', 'EMP-ROLE-DEFAULT');

    $adminUser = User::factory()->create(['name' => 'Admin Role Default']);
    $adminUser->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
    ])->save();

    $adminEmployee = Employee::query()->create([
        'user_id' => $adminUser->id,
        'employee_number' => 'EMP-ADMIN-ROLE-DEFAULT',
        'position' => 'admin_cs',
    ]);

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $employeeContent = $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->getContent();

    expect($employeeContent)->toContain('x-bind:value="accountRole"');

    $adminContent = $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $adminEmployee))
        ->assertOk()
        ->getContent();

    expect($adminContent)->toContain('x-bind:value="accountRole"');
});

it('shows role editing only to superadmin on employee edit pages', function () {
    $employee = employeePageRecord('Pegawai Role Editable', 'EMP-ROLE-EDIT');

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('name="role"', false)
        ->assertSee('value="employee"', false)
        ->assertSee('value="admin"', false);

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('id="role_display"', false)
        ->assertSee('readonly', false)
        ->assertDontSee('name="role"', false);
});

it('requires an explicit confirmation before saving employee account changes', function () {
    $employee = employeePageRecord('Pegawai Konfirmasi', 'EMP-KONFIRMASI');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('x-on:submit.prevent="saveConfirmOpen = true"', false)
        ->assertSee('id="save-employee-changes-dialog"', false)
        ->assertSee('Simpan perubahan?')
        ->assertSee('Hak akses pengguna akan mengikuti role baru.')
        ->assertSee('Akun akan dinonaktifkan', false)
        ->assertSee('Periksa kembali')
        ->assertSee('Simpan perubahan');
});

it('renders edit employee data in a single workspace with a semantic phone input', function () {
    $employee = employeePageRecord('Pegawai Edit', 'EMP-EDIT', true, '081234567890');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Ringkasan akun')
        ->assertSee('Data akun')
        ->assertSee('Data kepegawaian')
        ->assertSee('Status akses')
        ->assertSee('type="tel"', false)
        ->assertSee('081234567890')
        ->assertSee('id="role_display"', false)
        ->assertSee('readonly', false)
        ->assertSee('x-on:submit.prevent="saveConfirmOpen = true"', false)
        ->assertSee('save-employee-changes-dialog')
        ->assertSee('Simpan perubahan?')
        ->assertDontSee('Nomor pegawai dibuat otomatis dan tidak dapat diubah')
        ->assertDontSee('Informasi login dan identitas akun pegawai')
        ->assertDontSee('Nomor identitas, kontak, jabatan, dan tanggal bergabung');
});

it('renders employee GET filters through the adaptive Admin panel', function () {
    $html = $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index', ['q' => 'EMP-ADAPTIVE', 'status' => 'active']))
        ->assertOk()
        ->assertSee('x-bind:role=', false)
        ->assertSee('x-bind:aria-modal=', false)
        ->assertSee('x-trap.noscroll=', false)
        ->assertSee('name="q"', false)
        ->assertSee('name="status"', false)
        ->assertSee('EMP-ADAPTIVE')
        ->assertSee('2 aktif')
        ->assertDontSee('employee-filter-dialog', false)
        ->getContent();

    expect(substr_count($html, 'name="q"'))->toBe(1)
        ->and(substr_count($html, 'name="status"'))->toBe(1);
});

it('renders employee show page with account and kepegawaian details', function () {
    $user = User::factory()->create(['name' => 'Pegawai Ditampilkan', 'email' => 'ditampilkan@sanmal.test']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'EMP-SHOW',
        'phone' => '081234567890',
        'position' => 'calibration_technician',
        'joined_at' => '2026-01-15',
    ]);

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.pegawai.show', $employee))
        ->assertOk()
        ->assertSee('Pegawai Ditampilkan')
        ->assertSee('ditampilkan@sanmal.test')
        ->assertSee('EMP-SHOW')
        ->assertSee('081234567890')
        ->assertSee('Teknisi')
        ->assertSee('15 Januari 2026')
        ->assertSee('Kembali ke Daftar Akun')
        ->assertSee('Edit Akun')
        ->assertSee(route('admin.pegawai.edit', $employee), false);
});

it('allows admin to view show page for employee account', function () {
    $user = User::factory()->create(['name' => 'Pegawai Admin Lihat', 'email' => 'adminlihat@sanmal.test']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'EMP-ADMIN-VIEW',
    ]);

    $admin = User::factory()->create(['name' => 'Admin Pengawas']);
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->get(route('admin.pegawai.show', $employee))
        ->assertOk()
        ->assertSee('Pegawai Admin Lihat')
        ->assertSee('EMP-ADMIN-VIEW');
});

it('denies non-admin access to employee show page', function () {
    $user = User::factory()->create(['name' => 'Pegawai Ditolak', 'email' => 'ditolak@sanmal.test']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'EMP-DITOLAK',
    ]);

    $pegawai = User::factory()->create();
    $pegawai->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $this->actingAs($pegawai)
        ->get(route('admin.pegawai.show', $employee))
        ->assertStatus(403);
});

it('links index and edit views to employee show page and renders sanmal directory metrics', function () {
    $employee = employeePageRecord('Pegawai Terhubung', 'EMP-LINK');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Direktori Pegawai')
        ->assertSee('Total akun')
        ->assertSee('Menunggu aktivasi')
        ->assertDontSee('Akun sesuai filter aktif')
        ->assertDontSee('Dapat login & absensi')
        ->assertSee(route('admin.pegawai.show', $employee), false);

    $this->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Detail akun')
        ->assertSee(route('admin.pegawai.show', $employee), false);
});

it('renders working temporary password copy and rotation controls on employee show page', function () {
    $employee = employeePageRecord('Pegawai Pending Show', 'EMP-PENDING-SHOW');
    $employee->user->forceFill(['must_change_password' => true])->save();
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temp-secret-8'),
        'temporary_password_expires_at' => now()->addHours(12),
    ]);

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.pegawai.show', $employee))
        ->assertOk()
        ->assertSee('Tindakan Aktivasi & Kata Sandi')
        ->assertSee('copyTemporaryPassword()', false)
        ->assertSee('temporaryPasswordCopy', false)
        ->assertDontSee('@js(', false)
        ->assertSee('rotateConfirmOpen = true', false)
        ->assertSee('id="rotate-temporary-password-dialog"', false)
        ->assertDontSee('revealTemporaryPassword()', false)
        ->assertDontSee('temp-secret-8');
});
