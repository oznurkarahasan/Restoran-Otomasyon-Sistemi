<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias'lar (kısa adlar)
        $middleware->alias([
            'admin'               => \App\Http\Middleware\EnsureAdmin::class,
            'waiter'              => \App\Http\Middleware\EnsureWaiter::class,
            'cashier'             => \App\Http\Middleware\EnsureCashier::class,
            'prevent.back.history'=> \App\Http\Middleware\PreventBackHistory::class,
            'session.timeout'     => \App\Http\Middleware\HandleSessionTimeout::class,
            'session.activity'    => \App\Http\Middleware\SessionActivityTracker::class, // SADECE ALIAS
            'multi.auth'          => \App\Http\Middleware\MultiSessionAuth::class,
            'device.ctx'          => \App\Http\Middleware\DeviceContext::class,
            'guest'               => \App\Http\Middleware\RedirectIfAuthenticated::class, // ⬅️ EKLENDİ
        ]);

        // Emin olmak için: SessionActivityTracker'ı web grubundan çıkar
        $middleware->removeFromGroup('web', \App\Http\Middleware\SessionActivityTracker::class);

        // Global (web grubu) middleware'ler
        $middleware->web(append: [
            // DİKKAT: SessionActivityTracker burada ARTIK YOK
            \App\Http\Middleware\HandleSessionTimeout::class,
            \App\Http\Middleware\DeviceContext::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
