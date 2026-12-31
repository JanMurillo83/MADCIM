<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\ConsultasReadOnly;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route('filament.admin.auth.login'));
        $middleware->validateCsrfTokens(except: ['iclock/*']);
        $middleware->web(append: [ConsultasReadOnly::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
