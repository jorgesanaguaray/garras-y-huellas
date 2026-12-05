<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use App\Models\StoreSetting;

class AppServiceProvider extends ServiceProvider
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        View::composer(['layouts.store', 'emails.store-message'], function ($view): void {
            $view->with('store', StoreSetting::query()->first() ?? new StoreSetting(['name' => 'Garras y Huellas', 'currency' => 'USD']));
        });
    }
}
