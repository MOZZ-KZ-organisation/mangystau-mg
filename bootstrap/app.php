<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['section' => \App\Http\Middleware\CheckAppSection::class]);
        // Действует и на маршруты Voyager: они тоже в группе web
        $middleware->web(append: [\App\Http\Middleware\RejectBlockedUser::class, \App\Http\Middleware\AdminSecondFactor::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Кабинет сотрудника: понятный текст вместо английских страниц 419 и 429
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('cabinet', 'cabinet/*') && in_array($e->getStatusCode(), [419, 429], true)) {
                return redirect()->route('cabinet.login')->withErrors([$e->getStatusCode() === 419 ? 'expired' : 'throttle' => 'x']);
            }
        });
    })->create();
