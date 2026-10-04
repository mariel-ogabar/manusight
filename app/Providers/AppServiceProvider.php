<?php

namespace App\Providers;

use App\Models\Manuscript;
use App\Models\MlPrediction;
use App\Policies\TimelinePolicy;
use Illuminate\Support\Facades\Gate;
use App\Observers\MlPredictionObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;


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
        if (config('app.env') === 'production' || str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        MlPrediction::observe(MlPredictionObserver::class);

        Gate::policy(Manuscript::class, TimelinePolicy::class);
    }
}