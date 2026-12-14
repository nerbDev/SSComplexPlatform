<?php

use App\Http\Middleware\EnsureAdminType;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'       => RoleMiddleware::class,
            // Used by the OB Admin routes: ->middleware(['role:admin', 'admin_type:operation_building'])
            'admin_type' => EnsureAdminType::class,
        ]);

        // not logged in -> login page; already logged in -> their own dashboard
        $middleware->redirectGuestsTo(fn () => route('account.show'));
        $middleware->redirectUsersTo(fn () => route(auth()->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $sendHome = function (Request $request) {
            if ($request->expectsJson()) {
                return null; // keep JSON errors for fetch/AJAX calls
            }

            $user = $request->user();
            $target = $user ? route($user->homeRoute()) : url('/');

            // avoid a redirect loop if the home page itself failed
            if ($request->fullUrl() === $target) {
                return null;
            }

            return redirect($target)->with('toast', 'That page could not be found.');
        };

        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $sendHome($r));
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $r) => $sendHome($r));
        $exceptions->render(fn (MethodNotAllowedHttpException $e, Request $r) => $sendHome($r));
    })
    ->create();