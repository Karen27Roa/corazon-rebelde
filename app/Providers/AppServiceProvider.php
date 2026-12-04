<?php

namespace App\Providers;

use App\Models\Especialista;
use App\Models\Servicio;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        // Envío de correos con Brevo por internet (Render bloquea SMTP en el plan gratis)
        Mail::extend('brevo', function () {
            return (new BrevoTransportFactory)->create(
                new Dsn('brevo+api', 'default', config('services.brevo.key'))
            );
        });

        Servicio::created(function ($servicio) {
            foreach (Especialista::all() as $especialista) {
                $especialista->servicios()->syncWithoutDetaching([$servicio->id]);
            }
        });
    }
}