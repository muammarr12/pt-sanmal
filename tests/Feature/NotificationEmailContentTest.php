<?php

use App\Enums\AppTimezone;
use App\Models\User;
use App\Notifications\AccountSecurityNotification;
use App\Notifications\EmployeeAccountActivationNotification;
use App\Notifications\PasswordResetApprovedNotification;
use App\Support\Mail\MailDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\AnonymousNotifiable;

test('verify email notification renders completely in Indonesian without English boilerplate', function () {
    $user = User::factory()->unverified()->make([
        'id' => 42,
        'name' => 'Budi Santoso',
        'email' => 'budi@sanmal.test',
    ]);

    $mail = (new VerifyEmail)->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Verifikasi alamat email akun SanMal Calibration')
        ->and($html)->toContain('Halo Budi Santoso,')
        ->and($html)->toContain('SanMal Calibration Laboratory')
        ->and($html)->toContain('budi@sanmal.test')
        ->and($html)->toContain('Verifikasi Email')
        ->and($html)->toContain('Hormat kami,')
        ->and($html)->toContain('Jika Anda mengalami kesulitan mengeklik tombol')
        ->and($html)->toContain('Hak cipta dilindungi.')
        ->and($html)->not->toContain('Verify Email Address')
        ->and($html)->not->toContain('Regards,')
        ->and($html)->not->toContain('All rights reserved.');
});

test('employee activation email uses kata sandi terminology and localized reporting timezone', function () {
    $user = User::factory()->make([
        'name' => 'Siti Rahma',
        'email' => 'siti@sanmal.test',
    ]);

    $expiresAt = CarbonImmutable::parse('2026-12-07 13:56:00', 'UTC');
    $formatted = MailDateTime::format($expiresAt, AppTimezone::Wita->value);

    $mail = (new EmployeeAccountActivationNotification('https://sanmal.test/aktivasi/token-123', $formatted))
        ->toMail($user);
    $html = (string) $mail->render();

    expect($formatted)->toBe('7 Desember 2026 pukul 21.56 WITA')
        ->and($mail->subject)->toBe('Aktivasi akun SanMal Calibration')
        ->and($html)->toContain('Halo Siti Rahma,')
        ->and($html)->toContain('siti@sanmal.test')
        ->and($html)->toContain('kata sandi')
        ->and($html)->toContain('7 Desember 2026 pukul 21.56 WITA')
        ->and($html)->toContain('Hormat kami,')
        ->and($html)->not->toContain('password')
        ->and($html)->not->toContain('Regards,');
});

test('password reset approved email uses kata sandi terminology and mentions single use link', function () {
    $user = User::factory()->make([
        'name' => 'Andi Pratama',
        'email' => 'andi@sanmal.test',
    ]);

    $formatted = MailDateTime::format(CarbonImmutable::parse('2026-12-07 02:30:00', 'UTC'), AppTimezone::Wib->value);

    $mail = (new PasswordResetApprovedNotification('https://sanmal.test/reset/token-456', $formatted))
        ->toMail($user);
    $html = (string) $mail->render();

    expect($formatted)->toBe('7 Desember 2026 pukul 09.30 WIB')
        ->and($mail->subject)->toBe('Permintaan reset kata sandi SanMal Calibration disetujui')
        ->and($html)->toContain('Halo Andi Pratama,')
        ->and($html)->toContain('Buat Kata Sandi Baru')
        ->and($html)->toContain('hanya dapat digunakan satu kali')
        ->and($html)->toContain('7 Desember 2026 pukul 09.30 WIB')
        ->and($html)->not->toContain('password');
});

test('account security email personalizes on-demand recipient, includes timestamp, and avoids duplicate warning', function () {
    $occurredAt = MailDateTime::format(CarbonImmutable::parse('2026-12-06 14:15:00', 'UTC'), AppTimezone::Wita->value);
    $notifiable = (new AnonymousNotifiable)->route('mail', 'lama@sanmal.test');

    $mail = (new AccountSecurityNotification(
        subject: 'Email akun SanMal Calibration diubah',
        message: 'Alamat email login akun SanMal Calibration Anda baru saja diubah menjadi baru@sanmal.test.',
        recipientName: 'Rina Kusuma',
        occurredAt: $occurredAt,
    ))->toMail($notifiable);

    $html = (string) $mail->render();

    expect($html)->toContain('Halo Rina Kusuma,')
        ->and($html)->toContain('baru@sanmal.test')
        ->and($html)->toContain('Waktu kejadian: 6 Desember 2026 pukul 22.15 WITA.')
        ->and(substr_count($html, 'segera hubungi administrator'))->toBe(1)
        ->and($html)->not->toContain('Halo Pengguna SanMal Calibration,');
});

test('account security email supports custom closing line for superadmin recovery', function () {
    $notifiable = (new AnonymousNotifiable)->route('mail', 'old-root@sanmal.test');

    $mail = (new AccountSecurityNotification(
        subject: 'Akun Superadmin SanMal Calibration dipulihkan',
        message: 'Akses akun Superadmin SanMal Calibration baru saja dipulihkan dan alamat email login telah diubah menjadi new-root@sanmal.test.',
        recipientName: 'Superadmin Utama',
        closingLine: 'Jika Anda tidak meminta pemulihan ini, segera hubungi administrator sistem.',
        occurredAt: '6 Desember 2026 pukul 22.15 WITA',
    ))->toMail($notifiable);

    $html = (string) $mail->render();

    expect($html)->toContain('Halo Superadmin Utama,')
        ->and($html)->toContain('segera hubungi administrator sistem.')
        ->and($html)->not->toContain('administrator SanMal Calibration.');
});
