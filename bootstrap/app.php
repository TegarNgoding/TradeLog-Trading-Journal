<?php

use App\Http\Middleware\SecurityHeadersMiddleware;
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
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
        ]);
    })
->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e): bool {
            $prev = $e->getPrevious();
            $line = 'SHORT_ERR: '.get_class($e).' | '.$e->getMessage()
                .' @ '.$e->getFile().':'.$e->getLine()
                .($prev ? ' | PREV: '.get_class($prev).': '.$prev->getMessage().' @ '.$prev->getFile().':'.$prev->getLine() : '');

            @file_put_contents('php://stdout', $line.PHP_EOL);
            error_log($line);

            return false;
        });
    })->create();