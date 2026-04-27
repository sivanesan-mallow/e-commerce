<?php

use App\Constants\ErrorCode;
use App\Exceptions\ModuleNotFoundException;
use App\Exceptions\BusinessException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Http\Responses\APIResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {

        $isApi = fn(Request $r) => $r->is('api/*') || $r->expectsJson();
    
        $exceptions->render(function (ValidationException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error('Validation failed', 422, $e->errors(), 'VALIDATION_ERROR');
        });
    
        $exceptions->render(function (ModelNotFoundException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error(class_basename($e->getModel()).' not found', 404, errorCode: 'RESOURCE_NOT_FOUND');
        });
    
        $exceptions->render(function (NotFoundHttpException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error('Endpoint does not exist', 404, errorCode: 'ENDPOINT_NOT_FOUND');
        });
    
        $exceptions->render(function (AuthenticationException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error('Unauthenticated. Please log in.', 401, errorCode: 'UNAUTHENTICATED');
        });
    
        $exceptions->render(function (AccessDeniedHttpException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error('You do not have permission', 403, errorCode: 'FORBIDDEN');
        });
    
        $exceptions->render(function (QueryException $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                logger()->error('DB error', ['message' => $e->getMessage()]);
                return $e->getCode() === '23000'
                    ? api_error('Record already exists', 409, errorCode: 'DUPLICATE_ENTRY')
                    : api_error('A database error occurred', 500, errorCode: 'DB_ERROR');
            }
        });
    
        // $exceptions->render(function (BusinessException $e, Request $r) use ($isApi) {
        //     if ($isApi($r))
        //         return api_error($e->getMessage(), $e->getStatusCode(), errorCode: $e->getErrorCode());
        // });
    
        $exceptions->render(function (HttpException $e, Request $r) use ($isApi) {
            if ($isApi($r))
                return api_error($e->getMessage() ?: 'HTTP error', $e->getStatusCode());
        });
    
        $exceptions->render(function (Throwable $e, Request $r) use ($isApi) {
            if ($isApi($r)) {
                logger()->error('Unexpected error', [
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                    'trace'   => $e->getTraceAsString(),
                ]);
    
                return api_error(
                    app()->isProduction()
                        ? 'An unexpected error occurred. Our team has been notified.'
                        : $e->getMessage(),
                    500,
                    errorCode: 'INTERNAL_SERVER_ERROR'
                );
            }
        });
    })->create();