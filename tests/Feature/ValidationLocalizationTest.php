<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

test('common validation rules render Indonesian messages with friendly attribute names', function () {
    $validator = Validator::make(
        [
            'name' => '',
            'email' => 'bukan-email',
            'password' => 'pendek',
            'password_confirmation' => 'berbeda',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-05',
        ],
        [
            'name' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ],
    );

    expect($validator->fails())->toBeTrue();

    $errors = $validator->errors();

    expect($errors->first('name'))->toBe('Nama wajib diisi.')
        ->and($errors->first('email'))->toBe('Alamat email harus berupa alamat email yang valid.')
        ->and($errors->get('password'))->toContain(
            'Konfirmasi kata sandi tidak cocok.',
            'Kata sandi minimal terdiri dari 8 karakter.',
            'Kata sandi harus mengandung minimal satu angka.',
        )
        ->and($errors->first('end_date'))->toBe('Tanggal selesai harus berupa tanggal setelah atau sama dengan tanggal mulai.');
});

test('security password update returns Indonesian current_password error', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123'),
    ]);

    $this->actingAs($user->fresh());

    Livewire::test('pages::settings.security')
        ->set('current_password', 'salah-sekali')
        ->set('password', 'Baru12345')
        ->set('password_confirmation', 'Baru12345')
        ->call('updatePassword')
        ->assertHasErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
});

test('validation messages remain Indonesian even if locale falls back to en', function () {
    app()->setLocale('en');

    $validator = Validator::make(
        ['email' => ''],
        ['email' => ['required', 'email']],
    );

    expect($validator->errors()->first('email'))->toBe('Alamat email wajib diisi.');
});
