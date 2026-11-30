<?php

namespace App\Providers;

use App\View\Composers\AppSidebarComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewComposerServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Anonymous component namespaces are generated from the component path, so the
        // namespace hash is installation-specific. Match the resolved sidebar view.
        View::composer('*::app.sidebar', AppSidebarComposer::class);
    }
}
