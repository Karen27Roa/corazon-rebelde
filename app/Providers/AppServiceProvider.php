<?php

namespace App\Providers;

use App\Models\Especialista;
use App\Models\Servicio;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En producción (Render) todas las direcciones usan HTTPS
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Servicio::created(function ($servicio) {
            foreach (Especialista::all() as $especialista) {
                $especialista->servicios()->syncWithoutDetaching([$servicio->id]);
            }
        });
    }
}