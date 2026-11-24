<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\NotifyDueFollowUps;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Deaktivierte Benutzer sofort abmelden
        $middleware->web(append: [EnsureUserIsActive::class, NotifyDueFollowUps::class]);
        // HTTPS (nur live) und Sicherheits-Header – ganz vorne, damit auch Fehlerseiten sie bekommen
        $middleware->prepend(SecurityHeaders::class);

        // Nicht angemeldet -> Login-Seite; angemeldet auf Login-Seite -> Startseite
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('start'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
