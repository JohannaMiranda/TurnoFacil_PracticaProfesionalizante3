<?php

namespace App\Providers;

use App\Repositories\EloquentTurnoRepository;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TurnoRepositoryInterface::class, EloquentTurnoRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
