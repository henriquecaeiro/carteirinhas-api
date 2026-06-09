<?php

namespace App\Http\Controllers;

use App\DTOs\CadastroExternoRecusa\ShowDTO;
use App\DTOs\CadastroExternoRecusa\StoreDTO;
use App\Http\Requests\CadastroExternoRecusa\ShowRequest;
use App\Http\Requests\CadastroExternoRecusa\StoreRequest;
use App\Http\Resources\CadastroExternoRecusa\StoreResource;
use App\Services\CadastroExternoRecusaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CadastroExternoRecusaController extends Controller
{
    /**
     * Armazena uma nova recusa de cadastro externo (ou atualiza, se ja existir).
     */
    public function store(StoreRequest $request, CadastroExternoRecusaService $service): JsonResponse
    {
        $validated = $request->validated();

        $dto = StoreDTO::fromRequest(
            idCadastro: (int) $validated['id_cadastro'],
            nomeEmail: (string) $validated['nome_email'],
            recusaEmail: (string) $validated['recusa_email'],
            observacao: $validated['observacao'] ?? null,
            motivos: $validated['motivos'] ?? null,
            raw: $request->all(),
            userUuid: (string) $validated['id_usuario_logado'],
        );

        try {
            $payload = $service->storeRecusa($dto);

            return (new StoreResource($payload))
                ->additional([
                    'success' => true,
                    'message' => 'Solicitacao atualizada com sucesso',
                ])
                ->response()
                ->setStatusCode(Response::HTTP_OK);

        } catch (DomainException $e) {
            $status = ($e->getCode() >= 400 && $e->getCode() <= 599)
                ? $e->getCode()
                : Response::HTTP_UNPROCESSABLE_ENTITY;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);

        } catch (Throwable $th) {
            return $this->internalServerError($th);
        }
    }

    /**
     * Exibe os detalhes da recusa de um cadastro externo.
     */
    public function show(ShowRequest $request, CadastroExternoRecusaService $service): JsonResponse
    {
        try {
            $validated = $request->validated();
            $dto = ShowDTO::fromId((int) $validated['id']);

            $recusa = $service->getByCadastroId($dto);

            if (! $recusa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Recusa não encontrada.',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'success' => true,
                'data' => $recusa,
            ], Response::HTTP_OK);
        } catch (Throwable $th) {
            return $this->internalServerError($th);
        }
    }
}
