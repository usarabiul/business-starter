<?php

use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\PermissionMiddleware;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'authCheck' => AuthMiddleware::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);

        $middleware->web(append: [
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {

        //API error same format: {success:false, message, errors}
        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return response()->json(['success'=>false, 'message'=>$e->getMessage(), 'errors'=>$e->errors()], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json(['success'=>false, 'message'=>'Unauthenticated. Please login.'], 401);
            }

            if ($e instanceof HttpExceptionInterface) {
                $status =$e->getStatusCode();
                $message =$e->getMessage() ?: ($status==404 ? 'Not found.' : ($status==429 ? 'Too many requests. Please try again later.' : 'Request failed.'));
                return response()->json(['success'=>false, 'message'=>$message], $status, $e->getHeaders());
            }

            return response()->json(['success'=>false, 'message'=>config('app.debug') ? $e->getMessage() : 'Server error. Please try again later.'], 500);
        });

    })->create();
