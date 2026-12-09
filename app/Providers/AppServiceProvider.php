<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Services\Employee\EmployeeLeaveRequestListingService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(EmployeeLeaveRequestListingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Daftar reverse proxy yang dipercaya hanya berasal dari config, bukan
        // wildcard, dan dibaca setelah config selesai dimuat.
        TrustProxies::at(config('sanmal.trusted_proxies'));

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
            EnsurePasswordIsChanged::class,
            EnsureUserHasRole::class,
            AuthenticateSession::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        CarbonImmutable::setLocale((string) config('app.locale', 'id'));
        Carbon::setLocale((string) config('app.locale', 'id'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        if (app()->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): Password => Password::min(8)
            ->letters()
            ->numbers(),
        );

        // Seragamkan semua pagination di seluruh aplikasi menggunakan custom tailwind view
        // yang compact secara default, dengan range summary dan styling SanMal design system.
        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::tailwind');

        $this->configureNotificationEmails();
    }

    protected function configureNotificationEmails(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $recipientName = $notifiable->name ?? 'Pengguna SanMal Calibration';
            $email = $notifiable->email ?? null;
            $expireMinutes = (int) config('auth.verification.expire', 60);

            $intro = $email !== null
                ? 'Silakan klik tombol di bawah ini untuk memverifikasi alamat email akun SanMal Calibration Anda ('.$email.').'
                : 'Silakan klik tombol di bawah ini untuk memverifikasi alamat email akun SanMal Calibration Anda.';

            return (new MailMessage)
                ->subject('Verifikasi alamat email akun SanMal Calibration')
                ->greeting('Halo '.$recipientName.',')
                ->line($intro)
                ->action('Verifikasi Email', $url)
                ->line('Tautan verifikasi ini berlaku selama '.$expireMinutes.' menit.')
                ->line('Jika Anda tidak merasa mengubah atau mendaftarkan alamat email ini, segera hubungi administrator SanMal Calibration.');
        });
    }
}
