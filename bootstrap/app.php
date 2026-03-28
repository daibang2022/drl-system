<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Exceptions;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',      // <-- thêm nếu có API
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Alias middleware tuỳ biến của bạn:
        $middleware->alias([
            'ensure.period.open'    => \App\Http\Middleware\EnsurePeriodOpen::class,
            'ensure.dept.activated' => \App\Http\Middleware\EnsureDepartmentActivated::class,
            // (tuỳ chọn) các alias khác:
            // 'level.max'   => \App\Http\Middleware\EnsureLevelAtMost::class,
            // 'same.branch' => \App\Http\Middleware\EnsureSameBranchFromRoute::class,
        ]);

        // (Tuỳ chọn) Nếu muốn auto-chạy theo group:
        // $middleware->appendToGroup('web', \App\Http\Middleware\EnsurePeriodOpen::class);
        // $middleware->appendToGroup('web', \App\Http\Middleware\EnsureDepartmentActivated::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
