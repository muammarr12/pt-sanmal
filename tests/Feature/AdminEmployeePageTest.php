<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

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
        'position' => 'technician',
        'employee_number' => $number,
        'phone' => $phone,
    ]);
}

it('renders employee cards for narrower screens and a table for wide screens', function () {
    $employee = employeePageRecord('Pegawai Tampilan Hybrid', 'EMP-HYBRID');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index'))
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
        ->assertSee(route('admin.employees.edit', $employee), false)
        ->assertSee('Cari akun')
        ->assertSee('Status akun');
});

it('shows phone numbers in mobile cards and the desktop table, with an explicit empty value', function () {
    employeePageRecord('Pegawai Dengan Telepon', 'EMP-TELPON', true, '0812345678901234567890');
    employeePageRecord('Pegawai Tanpa Telepon', 'EMP-TANPA-TELPON');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index'))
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
        ->get(route('admin.employees.index', ['q' => '081299887766']))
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
        'position' => 'staff_administration',
    ]);

    $superadmin = User::factory()->create();
    $superadmin->forceFill([
        'role' => UserRole::Superadmin,
        'is_active' => true,
    ])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.employees.index'))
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
        ->get(route('admin.employees.index', ['q' => 'EMP-AKTIF', 'status' => 'active']))
        ->assertOk()
        ->assertSee('Pegawai Aktif Filter')
        ->assertDontSee('Pegawai Nonaktif Filter');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index', ['status' => 'inactive']))
        ->assertOk()
        ->assertSee('Pegawai Nonaktif Filter')
        ->assertDontSee('Pegawai Aktif Filter');
});

it('shows an empty state when no employees match the filters', function () {
    employeePageRecord('Pegawai Ada', 'EMP-ADA');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index', ['q' => 'tidak-ditemukan']))
        ->assertOk()
        ->assertSee('Belum ada akun yang sesuai dengan filter.');
});

it('shows the add employee button only to superadmin', function () {
    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index'))
        ->assertOk()
        ->assertDontSee('Tambah akun')
        ->assertDontSee(route('admin.employees.create'), false);

    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.employees.index'))
        ->assertOk()
        ->assertSee('Tambah akun')
        ->assertSee(route('admin.employees.create'), false);
});

it('uses the same pending status badge on mobile cards and the desktop table', function () {
    $employee = employeePageRecord('Pegawai Menunggu', 'EMP-PENDING');
    $employee->user->forceFill(['must_change_password' => true])->save();

    $content = $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index'))
        ->assertOk()
        ->assertSee('Menunggu aktivasi')
        ->getContent();

    expect(substr_count($content, 'sanmal-badge-warning'))->toBeGreaterThanOrEqual(2);
});

it('shows the result summary and a reset link only while filters are applied', function () {
    employeePageRecord('Pegawai Ringkasan', 'EMP-RINGKAS');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index'))
        ->assertOk()
        ->assertSee('dari 1 akun')
        ->assertDontSee('Atur ulang');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.index', ['q' => 'EMP-RINGKAS']))
        ->assertOk()
        ->assertSee('Atur ulang');
});

it('shows the long pending status label on the employee management page', function () {
    $employee = employeePageRecord('Pegawai Detail Menunggu', 'EMP-DETAIL');
    $employee->user->forceFill(['must_change_password' => true])->save();

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.edit', $employee))
        ->assertOk()
        ->assertSee('Menunggu aktivasi / ganti password')
        ->assertDontSee('Akun nonaktif tidak dapat menggunakan aplikasi')
        ->assertDontSee('Status aktivasi akun dan verifikasi email merupakan dua hal terpisah');
});

it('renders the employee data section heading across the two-column create form grid', function () {
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    $this->actingAs($superadmin)
        ->get(route('admin.employees.create'))
        ->assertOk()
        ->assertSee('Data kepegawaian')
        ->assertSee('Jenis akun')
        ->assertSee('Staf Administrasi')
        ->assertSee('Supervisor')
        ->assertSee('Teknisi')
        ->assertSee('Koordinator Proyek')
        ->assertSee('EMP-01')
        ->assertSee('readonly', false)
        ->assertSee('sm:grid-cols-2', false)
        ->assertSee('sm:col-span-2', false)
        ->assertSee('type="tel"', false);
});


it('requires an explicit confirmation before saving employee account changes', function () {
    $employee = employeePageRecord('Pegawai Konfirmasi', 'EMP-KONFIRMASI');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.edit', $employee))
        ->assertOk()
        ->assertSee('x-on:submit.prevent="saveConfirmOpen = true"', false)
        ->assertSee('id="save-employee-changes-dialog"', false)
        ->assertSee('Simpan perubahan?')
        ->assertSee('Periksa kembali')
        ->assertSee('Simpan perubahan');
});

it('renders edit employee data in a single workspace with a semantic phone input', function () {
    $employee = employeePageRecord('Pegawai Edit', 'EMP-EDIT', true, '081234567890');

    $this->actingAs(employeePageAdmin())
        ->get(route('admin.employees.edit', $employee))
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
