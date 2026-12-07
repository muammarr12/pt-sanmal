<?php

use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeAccountActivation;
use App\Models\EmployeeAccountCredential;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Notifications\EmployeeAccountActivationNotification;
use App\Services\Employee\EmployeeNumberGenerator;
use App\Support\DisplayDateTime;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

function accountManagementAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $admin;
}

function accountManagementSuperadmin(): User
{
    $superadmin = User::factory()->create();
    $superadmin->forceFill(['role' => UserRole::Superadmin, 'is_active' => true])->save();

    return $superadmin;
}

function pendingAccountEmployee(): Employee
{
    $user = User::factory()->create([
        'email_verified_at' => null,
        'must_change_password' => true,
    ]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => true])->save();

    return Employee::query()->create(['user_id' => $user->id, 'position' => 'technician', 'employment_status' => 'permanent']);
}

test('superadmin creates employee account and profile atomically with encrypted temporary credential', function () {
    Notification::fake();

    $this->actingAs(accountManagementSuperadmin())
        ->post(route('admin.pegawai.store'), [
            'name' => 'Pegawai Baru',
            'email' => 'pegawai.baru@example.com',
            'role' => 'employee',
            'position' => 'technician',
            'employee_number' => 'EMP-TAMPERED',
            'phone' => '081234567890',
            'joined_at' => '2026-11-05',
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'pegawai.baru@example.com')->firstOrFail();
    $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();

    $temporaryPassword = Crypt::decryptString($user->accountCredential->temporary_password_encrypted);

    expect($temporaryPassword)->toMatch('/\A(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{8}\z/')
        ->and($user->role)->toBe(UserRole::Employee)
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->email_verified_at)->toBeNull()
        ->and($employee->employee_number)->toBe('EMP-01')
        ->and($user->accountCredential)->not->toBeNull()
        ->and(Crypt::decryptString($user->accountCredential->temporary_password_encrypted))->not->toBeEmpty();

    Notification::assertSentTo($user, EmployeeAccountActivationNotification::class);
});

test('superadmin can create an admin account with an admin-only position', function () {
    Notification::fake();

    $this->actingAs(accountManagementSuperadmin())
        ->post(route('admin.pegawai.store'), [
            'name' => 'Staf Administrasi Baru',
            'email' => 'admin.baru@example.test',
            'role' => 'admin',
            'position' => 'staff_administration',
            'joined_at' => '2026-10-01',
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'admin.baru@example.test')->firstOrFail();
    $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($employee->position)->toBe('staff_administration')
        ->and($employee->employee_number)->toBe('EMP-01')
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, EmployeeAccountActivationNotification::class);
});

test('superadmin creates an employee account and audit log records employment_status, joined_at, and phone', function () {
    Notification::fake();

    $this->actingAs(accountManagementSuperadmin())
        ->post(route('admin.pegawai.store'), [
            'name' => 'Pegawai Baru Audit',
            'email' => 'pegawai.baru.audit@example.test',
            'role' => 'employee',
            'position' => 'technician',
            'phone' => '081234567890',
            'joined_at' => '2026-11-01',
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'pegawai.baru.audit@example.test')->firstOrFail();
    $employee = Employee::query()->where('user_id', $user->id)->firstOrFail();

    $audit = AuditLog::query()
        ->where('auditable_type', $user->getMorphClass())
        ->where('auditable_id', $user->id)
        ->where('action', 'employee.created')
        ->latest('id')
        ->firstOrFail();

    expect($audit->new_values['employment_status'])->toBe('permanent')
        ->and($audit->new_values['joined_at'])->toBe('2026-11-01')
        ->and($audit->new_values['phone'])->toBe('081234567890')
        ->and($audit->new_values['name'])->toBe('Pegawai Baru Audit')
        ->and($audit->new_values['email'])->toBe('pegawai.baru.audit@example.test');
});

test('superadmin updates an employee account and audit log records employment_status, joined_at, and phone', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs(accountManagementSuperadmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => $employee->user->role->value,
            'position' => $employee->position,
            'phone' => '081234567891',
            'joined_at' => '2026-10-15',
            'is_active' => true,
            'employment_status' => 'contract',
        ])
        ->assertRedirect();

    $audit = AuditLog::query()
        ->where('auditable_type', $employee->user->getMorphClass())
        ->where('auditable_id', $employee->user_id)
        ->latest('id')
        ->firstOrFail();

    expect($audit->old_values['employment_status'])->toBe('permanent')
        ->and($audit->old_values['joined_at'])->toBe($employee->joined_at?->toDateString())
        ->and($audit->old_values['phone'])->toBe($employee->phone)
        ->and($audit->new_values['employment_status'])->toBe('contract')
        ->and($audit->new_values['joined_at'])->toBe('2026-10-15')
        ->and($audit->new_values['phone'])->toBe('081234567891');
});

test('superadmin cannot assign an employee position to an admin account', function () {
    $this->actingAs(accountManagementSuperadmin())
        ->from(route('admin.pegawai.create'))
        ->post(route('admin.pegawai.store'), [
            'name' => 'Admin Tidak Valid',
            'email' => 'invalid.admin@example.test',
            'role' => 'admin',
            'position' => 'technician',
            'employment_status' => 'permanent',
        ])
        ->assertSessionHasErrors('position');

    expect(User::query()->where('email', 'invalid.admin@example.test')->exists())->toBeFalse();
});

test('admin can copy the same temporary password repeatedly while employee cannot access protected endpoints', function () {
    $employee = pendingAccountEmployee();
    $temporaryPassword = 'temporary-password-value';
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString($temporaryPassword),
        'temporary_password_expires_at' => now()->addHours(24),
    ]);

    $admin = accountManagementAdmin();

    $first = $this->actingAs($admin)
        ->postJson(route('admin.pegawai.temporary-password', $employee))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('password', $temporaryPassword);

    $second = $this->actingAs($admin)
        ->postJson(route('admin.pegawai.temporary-password', $employee))
        ->assertOk()
        ->assertJsonPath('password', $temporaryPassword);

    expect($first->json('password'))->toBe($second->json('password'));

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertRedirect(route('account.password.first-change'));
});

test('temporary-password reveal rejects expired credentials with 410', function () {
    $employee = pendingAccountEmployee();
    $temporaryPassword = 'temporary-password-value';
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString($temporaryPassword),
        // Tidak ada temporary_password_expires_at => expired.
    ]);

    $admin = accountManagementAdmin();

    $this->actingAs($admin)
        ->postJson(route('admin.pegawai.temporary-password', $employee))
        ->assertStatus(410);

    expect(AuditLog::query()->where('action', 'account.temporary_password.revealed')->count())->toBe(0);
});

test('temporary-password reveal returns password when credential is still valid', function () {
    $employee = pendingAccountEmployee();
    $temporaryPassword = 'temporary-password-value';
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString($temporaryPassword),
        'temporary_password_expires_at' => now()->addHours(24),
    ]);

    $admin = accountManagementAdmin();

    $this->actingAs($admin)
        ->postJson(route('admin.pegawai.temporary-password', $employee))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('password', $temporaryPassword);

    expect(AuditLog::query()->where('action', 'account.temporary_password.revealed')->count())->toBe(1);
});

test('first password change removes temporary credential without verifying email', function () {
    $employee = pendingAccountEmployee();
    $oldRememberToken = $employee->user->remember_token;
    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
    ]);

    $this->actingAs($employee->user)
        ->post(route('account.password.first-change.store'), [
            'password' => 'personalpassword1',
            'password_confirmation' => 'personalpassword1',
        ])
        ->assertRedirect(route('dashboard'));

    $user = $employee->user->fresh();

    expect($user->must_change_password)->toBeFalse()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->accountCredential)->toBeNull()
        ->and(Hash::check('personalpassword1', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe($oldRememberToken);

    $this->get(route('dashboard'))->assertOk();
});

test('first password change requires at least eight characters and a number without requiring uppercase', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs($employee->user)
        ->from(route('account.password.first-change'))
        ->post(route('account.password.first-change.store'), [
            'password' => 'lowercaseonly',
            'password_confirmation' => 'lowercaseonly',
        ])
        ->assertSessionHasErrors('password');

    $this->actingAs($employee->user)
        ->from(route('account.password.first-change'))
        ->post(route('account.password.first-change.store'), [
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
        ])
        ->assertSessionHasErrors('password');

    $this->assertTrue($employee->user->fresh()->must_change_password);
});

test('activation link sets a password without verifying email and cannot be reused', function () {
    $employee = pendingAccountEmployee();
    $oldRememberToken = $employee->user->remember_token;
    $token = str_repeat('a', 64);

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(24),
    ]);

    $payload = [
        'password' => 'activatedpassword1',
        'password_confirmation' => 'activatedpassword1',
    ];

    $this->post(route('employee-activation.store', ['token' => $token]), $payload)
        ->assertRedirect(route('login'));

    $user = $employee->user->fresh();

    expect($user->must_change_password)->toBeFalse()
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->accountCredential)->toBeNull()
        ->and($user->accountActivation->consumed_at)->not->toBeNull()
        ->and(Hash::check('activatedpassword1', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe($oldRememberToken);

    $this->post(route('employee-activation.store', ['token' => $token]), $payload)
        ->assertStatus(422);
});

test('email change clears previous email verification and notifies the old address', function () {
    Notification::fake();

    $employee = pendingAccountEmployee();
    $employee->user->forceFill([
        'must_change_password' => false,
        'email_verified_at' => now(),
    ])->save();

    $this->actingAs(accountManagementAdmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => 'updated.employee@example.com',
            'employee_number' => $employee->employee_number,
            'phone' => $employee->phone,
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($employee->user->fresh()->email)->toBe('updated.employee@example.com')
        ->and($employee->user->fresh()->email_verified_at)->toBeNull();

    Notification::assertSentTo($employee->user->fresh(), VerifyEmail::class);
    Notification::assertSentOnDemand(
        AccountSecurityNotification::class,
        fn (AccountSecurityNotification $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === $employee->user->email
            && $notification->subject === 'Email akun SanMal Calibration diubah',
    );
});

test('superadmin can change an employee account role and role-specific position', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs(accountManagementSuperadmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => 'admin',
            'position' => 'supervisor',
            'phone' => $employee->phone,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($employee->user->fresh()->role)->toBe(UserRole::Admin)
        ->and($employee->fresh()->position)->toBe('supervisor');

    $audit = AuditLog::query()
        ->where('auditable_type', $employee->user->getMorphClass())
        ->where('auditable_id', $employee->user_id)
        ->latest('id')
        ->firstOrFail();

    expect($audit->old_values['role'])->toBe('employee')
        ->and($audit->new_values['role'])->toBe('admin');
});

test('superadmin can change an admin account back to employee with an employee position', function () {
    $employee = pendingAccountEmployee();
    $employee->user->forceFill(['role' => UserRole::Admin])->save();
    $employee->update(['position' => 'supervisor']);

    $this->actingAs(accountManagementSuperadmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => 'employee',
            'position' => 'project_coordinator',
            'phone' => $employee->phone,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($employee->user->fresh()->role)->toBe(UserRole::Employee)
        ->and($employee->fresh()->position)->toBe('project_coordinator');
});

test('superadmin cannot save a position that belongs to a different role', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs(accountManagementSuperadmin())
        ->from(route('admin.pegawai.edit', $employee))
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => 'admin',
            'position' => 'technician',
            'phone' => $employee->phone,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertSessionHasErrors('position');

    expect($employee->user->fresh()->role)->toBe(UserRole::Employee)
        ->and($employee->fresh()->position)->toBe('technician');
});

test('admin cannot change account role even when role is submitted directly', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs(accountManagementAdmin())
        ->from(route('admin.pegawai.edit', $employee))
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => 'admin',
            'position' => 'technician',
            'phone' => $employee->phone,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertSessionHasErrors('role');

    expect($employee->user->fresh()->role)->toBe(UserRole::Employee);
});

test('superadmin cannot change their own role through employee management', function () {
    $superadmin = accountManagementSuperadmin();
    $employee = Employee::query()->create([
        'user_id' => $superadmin->id,
        'position' => 'technician',
        'employee_number' => 'EMP-SELF-ROLE',
        'employment_status' => 'permanent',
    ]);

    $this->actingAs($superadmin)
        ->from(route('admin.pegawai.edit', $employee))
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => 'employee',
            'position' => 'technician',
            'phone' => null,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertSessionHasErrors('role');

    expect($superadmin->fresh()->role)->toBe(UserRole::Superadmin);
});

test('superadmin cannot promote an account to the reserved superadmin role through employee management', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs(accountManagementSuperadmin())
        ->from(route('admin.pegawai.edit', $employee))
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'role' => 'superadmin',
            'position' => 'technician',
            'phone' => $employee->phone,
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertSessionHasErrors('role');

    expect($employee->user->fresh()->role)->toBe(UserRole::Employee);
});

test('admin can rotate a temporary password and invalidate the previous activation link', function () {
    Notification::fake();

    $employee = pendingAccountEmployee();
    $oldPassword = 'old-temporary-password';
    $oldToken = str_repeat('b', 64);

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString($oldPassword),
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', $oldToken),
        'expires_at' => now()->addHours(24),
    ]);

    $this->actingAs(accountManagementAdmin())
        ->post(route('admin.pegawai.rotate-temporary-password', $employee))
        ->assertRedirect();

    $user = $employee->user->fresh();
    $newPassword = Crypt::decryptString($user->accountCredential->temporary_password_encrypted);

    expect($newPassword)->toMatch('/\A(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{8}\z/')
        ->and($newPassword)->not->toBe($oldPassword)
        ->and(Hash::check($newPassword, $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->accountActivation->token_hash)->not->toBe(hash('sha256', $oldToken))
        ->and($user->accountActivation->consumed_at)->toBeNull();

    Notification::assertSentTo($user, EmployeeAccountActivationNotification::class);
});

test('deactivation revokes activation and password reset tokens without deleting employee data', function () {
    $employee = pendingAccountEmployee();
    $activation = EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', str_repeat('c', 64)),
        'expires_at' => now()->addHours(24),
    ]);
    $resetRequest = PasswordResetRequest::create([
        'user_id' => $employee->user_id,
        'status' => 'pending',
    ]);

    $this->actingAs(accountManagementAdmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employee_number' => $employee->employee_number,
            'phone' => $employee->phone,
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'is_active' => false,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($employee->fresh())->not->toBeNull()
        ->and($employee->user->fresh()->is_active)->toBeFalse()
        ->and($activation->fresh()->consumed_at)->not->toBeNull()
        ->and($resetRequest->fresh()->status)->toBe(PasswordResetRequestStatus::Expired)
        ->and($resetRequest->fresh()->token_hash)->toBeNull();
});

test('changing the email of a pending employee issues a new activation link to the new address', function () {
    Notification::fake();

    $employee = pendingAccountEmployee();
    $oldToken = str_repeat('d', 64);

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', $oldToken),
        'expires_at' => now()->addHours(24),
    ]);

    $this->actingAs(accountManagementAdmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => 'new.address@example.com',
            'employee_number' => $employee->employee_number,
            'phone' => $employee->phone,
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $user = $employee->user->fresh();

    expect($user->email)->toBe('new.address@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->accountActivation->token_hash)->not->toBe(hash('sha256', $oldToken))
        ->and($user->accountActivation->consumed_at)->toBeNull();

    Notification::assertSentTo($user, EmployeeAccountActivationNotification::class);
});

test('pending employee cannot bypass the first password change through account settings', function () {
    $employee = pendingAccountEmployee();

    $this->actingAs($employee->user)
        ->get(route('security.edit'))
        ->assertRedirect(route('account.password.first-change'));
});

test('admin employee detail shows temporary-password card with expired state when no expiry is set', function () {
    $employee = pendingAccountEmployee();

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', str_repeat('e', 64)),
        'expires_at' => now()->addHours(24),
    ]);

    $this->actingAs(accountManagementAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Status akun')
        ->assertSee('Belum terverifikasi')
        ->assertSee('Kredensial awal pegawai')
        ->assertSee('Kata sandi sementara')
        ->assertSee('Kedaluwarsa')
        ->assertSee('Buat kata sandi baru')
        ->assertDontSee('Salin password')
        ->assertSee('password-sementara')
        ->assertDontSee('temporary-password-value');
});

test('admin employee detail shows copy button when temporary password is still valid', function () {
    $employee = pendingAccountEmployee();

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
        'temporary_password_expires_at' => now()->addHours(24),
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', str_repeat('e', 64)),
        'expires_at' => now()->addHours(24),
    ]);

    $this->actingAs(accountManagementAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Kredensial awal pegawai')
        ->assertSee('Kata sandi sementara')
        ->assertSee('Berlaku')
        ->assertSee('Salin kata sandi')
        ->assertDontSee('Buat kata sandi baru')
        ->assertSee('password-sementara')
        ->assertDontSee('temporary-password-value');
});

test('admin employee detail shows expiry date when temporary password is valid', function () {
    $employee = pendingAccountEmployee();
    $expiresAt = now()->addHours(24);

    EmployeeAccountCredential::create([
        'user_id' => $employee->user_id,
        'temporary_password_encrypted' => Crypt::encryptString('temporary-password-value'),
        'temporary_password_expires_at' => $expiresAt,
    ]);
    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', str_repeat('e', 64)),
        'expires_at' => now()->addHours(24),
    ]);

    $this->actingAs(accountManagementAdmin())
        ->get(route('admin.pegawai.edit', $employee))
        ->assertOk()
        ->assertSee('Berlaku sampai')
        ->assertSee(DisplayDateTime::dateTime($expiresAt))
        ->assertDontSee('temporary-password-value');
});

test('admin employee index labels pending accounts consistently on desktop and mobile', function () {
    pendingAccountEmployee();

    $this->actingAs(accountManagementAdmin())
        ->get(route('admin.pegawai.index'))
        ->assertOk()
        ->assertSee('Menunggu aktivasi');
});

test('activation and first password change views render independently from email verification', function () {
    $employee = pendingAccountEmployee();
    $token = str_repeat('f', 64);

    EmployeeAccountActivation::create([
        'user_id' => $employee->user_id,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(24),
    ]);

    $this->get(route('employee-activation.show', ['token' => $token]))
        ->assertOk()
        ->assertSee('Verifikasi email dilakukan setelah masuk');

    $this->actingAs($employee->user)
        ->get(route('account.password.first-change'))
        ->assertOk()
        ->assertSee('Verifikasi email dapat dilakukan setelah masuk');
});

test('employee number generation continues from EMP-99 to EMP-100', function () {
    Notification::fake();

    foreach (range(1, 98) as $number) {
        $user = User::factory()->create();
        $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

        Employee::query()->create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'employment_status' => 'permanent',
        ]);
    }

    $superadmin = accountManagementSuperadmin();

    $this->actingAs($superadmin)
        ->post(route('admin.pegawai.store'), [
            'name' => 'Pegawai Sembilan Puluh Sembilan',
            'email' => 'employee.99@example.test',
            'role' => 'employee',
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $employee99 = Employee::query()
        ->whereHas('user', fn ($query) => $query->where('email', 'employee.99@example.test'))
        ->firstOrFail();

    expect($employee99->employee_number)->toBe('EMP-99');

    $this->actingAs($superadmin)
        ->post(route('admin.pegawai.store'), [
            'name' => 'Pegawai Seratus',
            'email' => 'employee.100@example.test',
            'role' => 'employee',
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    $employee100 = Employee::query()
        ->whereHas('user', fn ($query) => $query->where('email', 'employee.100@example.test'))
        ->firstOrFail();

    expect($employee100->employee_number)->toBe('EMP-100');
});

test('employee number allocation rolls back with the employee creation transaction', function () {
    $generator = app(EmployeeNumberGenerator::class);

    expect(fn () => DB::transaction(function () use ($generator): void {
        expect($generator->next())->toBe('EMP-01');

        throw new RuntimeException('Rollback employee creation.');
    }))->toThrow(RuntimeException::class);

    expect($generator->preview())->toBe('EMP-01');
});

test('employee number cannot be changed through the employee update request', function () {
    $employee = pendingAccountEmployee();
    $employee->update(['employee_number' => 'EMP-07']);

    $this->actingAs(accountManagementAdmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'employee_number' => 'EMP-88',
            'phone' => $employee->phone,
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ])
        ->assertRedirect();

    expect($employee->fresh()->employee_number)->toBe('EMP-07');
});

test('admin email update reports failure when verification mail transport fails on active account', function () {
    Mail::extend('failing', fn (): AbstractTransport => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new RuntimeException('SMTP connection failed.');
        }

        public function __toString(): string
        {
            return 'failing';
        }
    });

    config([
        'mail.default' => 'failing',
        'mail.mailers.failing' => ['transport' => 'failing'],
    ]);
    Mail::purge('failing');

    $employee = pendingAccountEmployee();
    $employee->user->forceFill([
        'must_change_password' => false,
        'email_verified_at' => now(),
    ])->save();

    $response = $this->actingAs(accountManagementAdmin())
        ->put(route('admin.pegawai.update', $employee), [
            'name' => $employee->user->name,
            'email' => 'failed.verify@example.com',
            'employee_number' => $employee->employee_number,
            'phone' => $employee->phone,
            'position' => 'technician',
            'joined_at' => '2026-10-01',
            'is_active' => true,
            'employment_status' => 'permanent',
        ]);

    $response->assertRedirect(route('admin.pegawai.edit', $employee))
        ->assertSessionHasErrors('email');

    expect($employee->user->fresh()->email)->toBe('failed.verify@example.com')
        ->and($employee->user->fresh()->email_verified_at)->toBeNull();
});
