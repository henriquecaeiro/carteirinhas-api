<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Classe base para todos os controladores da aplicação.
 *
 * Esta classe estende o `BaseController` do Laravel e inclui os traits
 * `AuthorizesRequests` e `ValidatesRequests`, fornecendo funcionalidades
 * de autorização e validação para os controladores que a estendem.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Registra a falha internamente sem expor detalhes de infraestrutura na API.
     */
    protected function internalServerError(
        Throwable $exception,
        string $message = 'Erro interno do servidor.'
    ): JsonResponse {
        report($exception);

        return response()->json([
            'success' => false,
            'message' => $message,
        ], Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
