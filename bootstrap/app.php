<?php

ini_set('memory_limit', '512M');

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Webkul\Installer\Http\Middleware\CanInstall;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(\App\Http\Middleware\InitializeTenancy::class);
        $middleware->web(append: [\App\Http\Middleware\WorkspaceRoutes::class]);
        $middleware->api(append: [\App\Http\Middleware\WorkspaceRoutes::class]);

        $middleware->trustProxies(at: '*');

        $middleware->append(CanInstall::class);

        $middleware->encryptCookies(except: [
            'dark_mode',
            'sidebar_collapsed',
        ]);

        $middleware->validateCsrfTokens(except: [
            'admin/login',
            'login',
            'admin/logout',
            'logout',
            'admin/mail/inbound-parse',
            'web-forms/forms/*',
            'admin/web-forms/forms/*',
            'webhook/whatsapp',
            'webhook/whatsapp/*',
            'webhook/voip',
            'webhook/voip/*',
            'api/*',
        ]);

        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $handle419 = function ($request) {
            if ($request->is('super-admin', 'super-admin/*')) {
                return redirect()->route('super_admin.login')
                    ->withErrors(['email' => 'Your session has expired. Please sign in again.']);
            }

            if (auth()->guard('user')->check()) {
                return redirect()->route('admin.dashboard.index');
            }

            return redirect()->route('admin.session.create')
                ->with('warning', 'Your session has expired. Please sign in again.');
        };

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($handle419) {
            if ($e->getStatusCode() === 419) {
                return $handle419($request);
            }
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handle419) {
            return $handle419($request);
        });
    })->create();
