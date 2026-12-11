<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The project ships Bootstrap 5, so pagination links must be Bootstrap 5 too.
        Paginator::useBootstrapFive();
    }
}
