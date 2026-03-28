<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
// use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind/Singleton... nếu cần
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ví dụ cho MySQL cũ:
        // Schema::defaultStringLength(191);
    }
}
