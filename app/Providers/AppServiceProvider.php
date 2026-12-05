<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Services\Employee\EmployeeLeaveRequestListingService;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Session\Middleware\AuthenticateSession;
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
    }
}
