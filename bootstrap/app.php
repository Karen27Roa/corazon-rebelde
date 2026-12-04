<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Confiar en el proxy de Render para que Laravel detecte HTTPS
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // 🔎 TEMPORAL: muestra el motivo real de los errores 500,
        // SOLO a la administradora. Las clientas siguen viendo la página de error normal.
        $exceptions->render(function (\Throwable $e, Request $request) {

            // Errores normales (validación, no autorizado, 404, etc.) se manejan como siempre
            if (
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ||
                $e instanceof \Illuminate\Validation\ValidationException ||
                $e instanceof \Illuminate\Auth\AuthenticationException ||
                $e instanceof \Illuminate\Auth\Access\AuthorizationException ||
                $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException ||
                $e instanceof \Illuminate\Session\TokenMismatchException
            ) {
                return null;
            }

            try {
                $user = $request->user();
            } catch (\Throwable $ignorar) {
                return null;
            }

            if (! $user || $user->role !== 'admin') {
                return null;
            }

            // Primeras líneas del recorrido del error que están dentro de tu proyecto
            $pasos = collect($e->getTrace())
                ->filter(fn ($f) => isset($f['file']) && ! str_contains($f['file'], DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR))
                ->take(5)
                ->map(fn ($f) => e(str_replace(base_path(), '', $f['file'])).':'.($f['line'] ?? '?'))
                ->implode('<br>');

            $html = '<div style="font-family:Georgia,serif;max-width:900px;margin:40px auto;padding:28px;'
                .'background:#fdecea;color:#7b241c;border-radius:16px;line-height:1.6">'
                .'<h2 style="margin-bottom:12px">⚠️ Detalle del error (solo lo ves tú como administradora)</h2>'
                .'<p><strong>Tipo:</strong> '.e(get_class($e)).'</p>'
                .'<p><strong>Mensaje:</strong> '.e($e->getMessage()).'</p>'
                .'<p><strong>Archivo:</strong> '.e(str_replace(base_path(), '', $e->getFile())).':'.$e->getLine().'</p>'
                .($pasos ? '<p style="margin-top:12px"><strong>Recorrido:</strong><br>'.$pasos.'</p>' : '')
                .'</div>';

            return response($html, 500);
        });

    })->create();