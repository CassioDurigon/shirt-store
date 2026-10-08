<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin' => AdminOnly::class]);
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo('/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['cpf', 'phone', 'street', 'number', 'complement', 'email', 'recipient', 'city', 'cep']);
    })->create();
