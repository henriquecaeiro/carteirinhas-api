<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (DomainException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $status = $exception->getCode();
            $status = is_int($status) && $status >= 400 && $status <= 599
                ? $status
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $status);
        });
    }

    /**
     * Mantém o mesmo envelope de erro usado pelos demais endpoints da API.
     */
    protected function invalidJson($request, ValidationException $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Os dados informados são inválidos.',
            'errors' => $exception->errors(),
        ], $exception->status);
    }
}
