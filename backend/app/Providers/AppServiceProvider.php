<?php

namespace App\Providers;

use App\Models\Usuario;
use App\Policies\ProfesionalPolicy;
use App\Repositories\EloquentTurnoRepository;
use App\Repositories\TurnoRepositoryInterface;
use Illuminate\Support\Facades\Gate;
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
        // ServicioPolicy y ComboPolicy se descubren por convención de nombre;
        // la de profesionales se asocia a Usuario de forma explícita.
        Gate::policy(Usuario::class, ProfesionalPolicy::class);
    }
}
