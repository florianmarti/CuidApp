<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Console\Commands\CompleteExpiredContracts;
use App\Console\Commands\EnviarRecordatoriosPago;
use App\Console\Commands\GenerarCargos;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'EnsureEmailIsConfirmed' => \App\Http\Middleware\EnsureEmailIsConfirmed::class,
            'admin' => \App\Http\Middleware\EnsureIsAdmin::class,
            'not.inactive' => \App\Http\Middleware\EnsureNotInactive::class, // Añadido
            'stripe.firma' => \App\Http\Middleware\VerificarFirmaStripe::class,
        ]);

        // Stripe no puede mandar el token CSRF de nuestros formularios; su
        // protección es la firma, que revisa el middleware stripe.firma.
        $middleware->validateCsrfTokens(except: ['stripe/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withCommands([
        CompleteExpiredContracts::class,
        GenerarCargos::class,
        EnviarRecordatoriosPago::class,
    ])
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        $schedule->command('contracts:complete-expired')->daily();
        $schedule->command('cobros:generar-cargos')->dailyAt('06:00')->timezone('America/Mexico_City');
        $schedule->command('cobros:recordatorios')->dailyAt('09:00')->timezone('America/Mexico_City');
    })
    ->create();
