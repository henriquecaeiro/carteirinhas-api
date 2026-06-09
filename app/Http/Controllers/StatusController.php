<?php

namespace App\Http\Controllers;

use App\DTOs\Status\ShowDTO;
use App\DTOs\Status\StoreDTO;
use App\DTOs\Status\UpdateDTO;
use App\Http\Requests\Status\ShowRequest;
use App\Http\Requests\Status\StoreRequest;
use App\Http\Requests\Status\UpdateRequest;
use App\Http\Resources\Status\StatusCollection;
use App\Http\Resources\Status\StatusResource;
use App\Services\StatusService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador “fino” para gerenciar tipos de status.
 *
 * Caso de uso:
 * - Expor endpoints CRUD simples para a entidade Status (ex.: “Concluído”, “Impresso”).
 * - Toda regra de negócio fica no Service; o Controller apenas orquestra Request → DTO → Service → Resource.
 */
class StatusController extends Controller
{
    /**
     * Lista todos os status.
     */
    public function index(StatusService $service): JsonResponse
    {
        $all = $service->index();

        return (new StatusCollection($all))
            ->additional([
                'success' => true,
                'message' => 'Status listados com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Cria um novo status.
     */
    public function store(StoreRequest $request, StatusService $service): JsonResponse
    {
        $validated = $request->validated();

        $dto = StoreDTO::fromArray([
            'tipo' => (string) $validated['tipo'],
        ]);

        $created = $service->store($dto);

        return (new StatusResource($created))
            ->additional([
                'success' => true,
                'message' => 'Status criado com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Exibe um status específico.
     */
    public function show(ShowRequest $request, StatusService $service): JsonResponse
    {
        $validated = $request->validated();
        $dto = ShowDTO::fromId((int) $validated['id']);

        $status = $service->show($dto);

        if ($status === null) {
            return response()->json([
                'success' => false,
                'message' => 'Status não encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        return (new StatusResource($status))
            ->additional([
                'success' => true,
                'message' => 'Status encontrado com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Atualiza um status existente.
     */
    public function update(UpdateRequest $request, StatusService $service): JsonResponse
    {
        $validated = $request->validated();

        $dto = UpdateDTO::fromArray([
            'id' => (int) $validated['id'],
            'tipo' => (string) $validated['tipo'],
        ]);

        $updated = $service->update($dto);

        if ($updated === null) {
            return response()->json([
                'success' => false,
                'message' => 'Status não encontrado.',
            ], Response::HTTP_NOT_FOUND);
        }

        return (new StatusResource($updated))
            ->additional([
                'success' => true,
                'message' => 'Status atualizado com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}
