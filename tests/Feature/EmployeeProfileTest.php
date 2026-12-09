<?php

use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('guests are redirected from the employee profile page', function () {
    $this->get(route('employee-profile.edit'))
        ->assertRedirect(route('login'));
});

test('employees can update their phone number without changing official data', function () {
    $user = User::factory()->create(['name' => 'Official Name']);
    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'SM-001',
        'phone' => '08111111111',
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('phone', '08222222222')
        ->call('saveContactDetails')
        ->assertHasNoErrors();

    expect($employee->refresh()->phone)->toBe('08222222222')
        ->and($user->fresh()->name)->toBe('Official Name')
        ->and($employee->employee_number)->toBe('SM-001');
});

test('employees can save a formatted phone number', function () {
    $user = User::factory()->create();
    $employee = Employee::query()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('phone', '+62 812-3456-7890')
        ->call('saveContactDetails')
        ->assertHasNoErrors();

    expect($employee->refresh()->phone)->toBe('+62 812-3456-7890');
});

test('profile rejects a phone number with letters', function () {
    $user = User::factory()->create();
    $employee = Employee::query()->create(['user_id' => $user->id, 'phone' => '08111111111']);

    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('phone', 'abc')
        ->call('saveContactDetails')
        ->assertHasErrors(['phone']);

    expect($employee->refresh()->phone)->toBe('08111111111');
});

test('profile photo removal asks for confirmation in a modal', function () {
    Storage::fake('local');

    $path = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'local');
    $user = User::factory()->create(['profile_photo_path' => $path]);

    $this->actingAs($user)
        ->get('/profil')
        ->assertOk()
        ->assertSee('remove-profile-photo-dialog', false)
        ->assertSee('Hapus foto profil?')
        ->assertDontSee('wire:confirm', false);
});

test('employees can upload and replace their profile photo', function () {
    Storage::fake('local');
    Storage::fake('public');

    $user = User::factory()->create();
    Employee::query()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('photo', UploadedFile::fake()->image('profile.jpg', 200, 200))
        ->call('saveProfilePhoto')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->profile_photo_path)->not->toBeNull();
    Storage::disk('local')->assertExists($user->profile_photo_path);
    Storage::disk('public')->assertMissing($user->profile_photo_path);

    $oldPath = $user->profile_photo_path;
    $oldUrl = $user->profilePhotoUrl();

    Livewire::test('pages::employee.profil')
        ->set('photo', UploadedFile::fake()->image('new-profile.png', 200, 200))
        ->call('saveProfilePhoto')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->profile_photo_path)->not->toBe($oldPath)
        ->and($user->profilePhotoUrl())->not->toBe($oldUrl);
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($user->profile_photo_path);
    Storage::disk('public')->assertMissing($user->profile_photo_path);
});

test('profile photo upload rejects non-image files', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('photo', UploadedFile::fake()->create('script.php', 20, 'application/x-php'))
        ->call('saveProfilePhoto')
        ->assertHasErrors(['photo']);
});

test('photo save and cancel actions appear only after selecting a photo', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->assertDontSee('Simpan foto')
        ->assertDontSee('Batal')
        ->set('photo', UploadedFile::fake()->image('new-photo.jpg'))
        ->assertSee('Simpan foto')
        ->assertSee('Batal')
        ->assertSee('new-photo.jpg');
});

test('employees can cancel a selected profile photo before saving', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('photo', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
        ->call('saveProfilePhoto')
        ->assertHasErrors(['photo'])
        ->call('cancelPhotoSelection')
        ->assertSet('photo', null)
        ->assertHasNoErrors();

    expect($user->fresh()->profile_photo_path)->toBeNull();
});

test('profile page hides the contact form when the user has no employee record', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/profil')
        ->assertOk()
        ->assertSee('Akun ini belum terhubung dengan data kepegawaian.')
        ->assertDontSee('Nomor telepon')
        ->assertDontSee('Simpan perubahan');
});

test('employee profile can remove its current profile photo', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $path = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'local');
    $user->forceFill(['profile_photo_path' => $path])->save();

    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->call('removeProfilePhoto')
        ->assertHasNoErrors();

    expect($user->fresh()->profile_photo_path)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

test('profile photo upload rejects images over two megabytes', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::employee.profil')
        ->set('photo', UploadedFile::fake()->image('large-profile.jpg')->size(3000))
        ->call('saveProfilePhoto')
        ->assertHasErrors(['photo']);
});

test('profile photo URL serves the stored image without requiring a public storage symlink', function () {
    Storage::fake('local');

    $path = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'local');
    $user = User::factory()->create(['profile_photo_path' => $path]);

    $this->actingAs($user)
        ->get($user->profilePhotoUrl())
        ->assertOk()
        ->assertHeader('content-type', 'image/jpeg');

    expect($user->profilePhotoUrl())->toBe(route('profile-photo.show', [
        'user' => $user->id,
        'v' => substr(md5($path), 0, 8),
    ]));
});

test('profile photo route serves only owners and managers and returns 404 for missing files', function () {
    Storage::fake('local');

    $path = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'local');
    $owner = User::factory()->create(['profile_photo_path' => $path]);

    $manager = User::factory()->create();
    $manager->forceFill(['role' => UserRole::Admin])->save();

    $otherEmployee = User::factory()->create();
    $otherEmployee->forceFill(['role' => UserRole::Employee])->save();

    $this->actingAs($owner)->get($owner->profilePhotoUrl())->assertOk();

    $this->actingAs($manager)->get($owner->profilePhotoUrl())->assertOk();

    $this->actingAs($otherEmployee)->get($owner->profilePhotoUrl())->assertForbidden();

    $missing = User::factory()->create(['profile_photo_path' => 'profile-photos/missing.jpg']);
    $this->actingAs($missing)->get($missing->profilePhotoUrl())->assertNotFound();
});

test('employee profile renders the saved photo as a modal preview trigger in a focused page layout', function () {
    Storage::fake('local');

    $path = UploadedFile::fake()->image('profile.jpg')->store('profile-photos', 'local');
    $user = User::factory()->create(['profile_photo_path' => $path]);

    $this->actingAs($user)
        ->get('/profil')
        ->assertOk()
        ->assertSee('max-w-3xl', false)
        ->assertSee('Perbesar foto profil')
        ->assertSee('Pilih file')
        ->assertSee('type="file"', false)
        ->assertSee('class="sr-only"', false)
        ->assertSee('x-on:click="$refs.photoInput.click()"', false)
        ->assertSee($user->profilePhotoUrl(), false)
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-labelledby="profile-photo-heading"', false)
        ->assertSee('aria-labelledby="personal-information-heading"', false);
});

test('profil menampilkan label status kepegawaian bukan nilai enum mentah', function () {
    $user = User::factory()->create();
    Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'SM-001',
        'position' => 'calibration_technician',
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $this->actingAs($user)
        ->get('/profil')
        ->assertSee('Teknisi')
        ->assertSee('Tetap (PKWTT)')
        ->assertDontSee('permanent');
});
