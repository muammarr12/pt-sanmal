<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk();
});

test('unverified users can access the application because verification is independent from activation', function () {
    $user = User::factory()->unverified()->create();
    Employee::query()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});

test('Fortify verification notification endpoint is limited to three attempts per user per hour', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user);

    foreach (range(1, 3) as $attempt) {
        $this->post(route('verification.send'))->assertRedirect();
    }

    $this->post(route('verification.send'))->assertTooManyRequests();

    expect(Notification::sent($user, VerifyEmail::class))->toHaveCount(3);
});

test('verification resend handles mail transport failures gracefully without server error', function () {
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

    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)
        ->from(route('verification.notice'))
        ->post(route('verification.send'));

    $response->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors(['email' => 'Tautan verifikasi gagal dikirim. Silakan coba kembali nanti.']);

    $this->actingAs($user)
        ->withCookie(config('session.cookie'), session()->getId())
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('Tautan verifikasi gagal dikirim')
        ->assertSee('Tautan verifikasi gagal dikirim. Silakan coba kembali nanti.');
});
