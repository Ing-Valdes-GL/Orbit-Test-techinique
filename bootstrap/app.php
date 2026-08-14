<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API pure sans route web "login" : le middleware "auth" essaie par défaut de
        // construire route('login') pour rediriger un invité, ce qui échoue puisqu'aucune
        // route de ce nom n'existe ici.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Même raison côté handler d'exceptions : sans header Accept explicite, Laravel ne
        // considère pas qu'une requête "veut" du JSON et retombe sur une redirection. On
        // force donc le rendu JSON sur toutes les routes /api/*.
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*'));
    })->create();
