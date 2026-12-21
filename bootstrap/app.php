<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Shared\Middleware\EnsurePermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('app/Features/AccessControl/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Departments/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Employees/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Attendance/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Compensation/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Payroll/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Analytics/routes.php'));
            Route::middleware('web')->group(base_path('app/Features/Approvals/routes.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->withSchedule(function (): void {
        Schedule::command('approvals:escalate-overdue')->hourly()->withoutOverlapping();
    })
    ->create();
