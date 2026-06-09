<?php

namespace App\Providers;

use App\IdempotencyService;
use App\Models\Hold;
use App\SlotsCache;
use App\SlotService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SlotService::class,
            fn() => new SlotService(new SlotsCache(), new IdempotencyService())
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
