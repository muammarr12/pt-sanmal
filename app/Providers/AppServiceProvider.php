<?php

namespace App\Providers;

use App\Services\Employee\EmployeeLeaveRequestListingService;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
