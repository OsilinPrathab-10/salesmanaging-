<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \App\Models\Lead::observe(\App\Observers\LeadObserver::class);

        // Share app settings with all views
        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $view->with('settings', \App\Models\AppSetting::getSettings());
        });
    }
}
