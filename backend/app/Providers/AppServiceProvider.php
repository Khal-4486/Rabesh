<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Avoid "specified key was too long" on older MySQL for utf8mb4 indexes.
        Schema::defaultStringLength(191);
    }
}
