<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;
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
        if (config('filesystems.disks.public.driver') === 's3') {
            Storage::disk('public')->buildTemporaryUrlsUsing(fn ($path, $expiration, $options) =>
                URL::temporarySignedRoute('media.show', $expiration, ['path' => $path]));
        }
        View::composer(['layouts.store', 'emails.store-message'], function ($view): void {
            $view->with('store', StoreSetting::query()->first() ?? new StoreSetting(['name' => 'Garras y Huellas', 'currency' => 'USD']));
        });
    }
}
