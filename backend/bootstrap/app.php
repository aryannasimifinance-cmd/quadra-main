<?php

use App\Http\Middleware\Role;
use App\Support\Fail;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // پشت پراکسی داکپلوی (Traefik) — تا https و IP واقعی کاربر درست تشخیص داده شود
        $middleware->trustProxies(at: '*');
        // درخواست API بدون ورود همیشه 401 (صفحه‌ی login جدا نداریم که به آن هدایت شود)
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('api/*') ? null : '/app');
        $middleware->alias(['role' => Role::class]);
        $middleware->appendToGroup('api', \App\Http\Middleware\Compress::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // خطاهای قابل انتظار با کد خطا (همان پیام‌های اپ)
        $exceptions->render(function (Fail $f, Request $r) {
            return response()->json(['error' => $f->err] + $f->extra);
        });
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
    })->create();
