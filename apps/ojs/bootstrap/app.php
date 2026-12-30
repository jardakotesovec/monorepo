<?php

use Illuminate\Foundation\Application;
use Pkp\Core\Http\Kernel;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v2',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(Kernel::middleware(...))
    ->withExceptions(Kernel::exceptions(...))
    ->create();
