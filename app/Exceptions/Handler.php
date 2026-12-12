<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (HttpException $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();

            // One body for every 404, so a hidden draft cannot be told apart from a missing article
            // and class names never reach the client. Refusals are no crashes: they show no trace, even in debug mode.
            $message = $status === Response::HTTP_NOT_FOUND ? 'Not found.' : $e->getMessage();

            return new JsonResponse(['message' => $message ?: Response::$statusTexts[$status]], $status, $e->getHeaders());
        });
    }

    /**
     * API clients get JSON errors even if they forget the Accept header.
     */
    protected function shouldReturnJson($request, Throwable $e): bool
    {
        return $request->is('api/*') || parent::shouldReturnJson($request, $e);
    }
}
