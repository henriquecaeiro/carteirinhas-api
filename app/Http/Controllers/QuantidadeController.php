<?php

namespace App\Http\Controllers;

use App\DTOs\Quantidade\CargosDTO;
use App\DTOs\Quantidade\CarteiraDTO;
use App\DTOs\Quantidade\ExternaDTO;
use App\DTOs\Quantidade\StatusDTO;
use App\Http\Requests\Quantidade\CargosRequest;
use App\Http\Requests\Quantidade\CarteiraRequest;
use App\Http\Requests\Quantidade\ExternaRequest;
use App\Http\Requests\Quantidade\StatusRequest;
use App\Http\Resources\Quantidade\CargoCountCollection;
use App\Http\Resources\Quantidade\PendingCountResource;
use App\Http\Resources\Quantidade\StatusCountCollection;
use App\Services\QuantidadeService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador “fino” para métricas quantitativas (cargos, status, pendências).
 *
 * Caso de uso:
 * - Orquestra validação (Request) → DTO → Service → Resource.
 * - Nenhuma regra de negócio aqui.
 */
class QuantidadeController extends Controller
{
    /**
     * Quantidade de carteirinhas por cargo (opcionalmente filtrado por UF e Status atual).
     */
    public function cargos(CargosRequest $request, QuantidadeService $service): JsonResponse
    {
        $v = $request->validated();

        $dto = CargosDTO::fromArray([
            'start' => $v['start'] ?? null,
            'end' => $v['end'] ?? null,
            'ufId' => $v['uf'] ?? null,
            'statusTipo' => $v['status'] ?? null,
        ]);

        $rows = $service->cargos($dto);

        return (new CargoCountCollection($rows))
            ->additional([
                'success' => true,
                'message' => 'Quantidades por cargo calculadas com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Quantidade de carteirinhas por “status atual” (considera o status mais recente).
     * Filtros opcionais: período (start/end), UF e/ou um status específico.
     */
    public function status(StatusRequest $request, QuantidadeService $service): JsonResponse
    {
        $v = $request->validated();

        $dto = StatusDTO::fromArray([
            'start' => $v['start'] ?? null, // Y-m-d
            'end' => $v['end'] ?? null, // Y-m-d
            'ufId' => $v['uf'] ?? null,
            'statusTipo' => $v['status'] ?? null,
        ]);

        $rows = $service->status($dto);

        return (new StatusCountCollection($rows))
            ->additional([
                'success' => true,
                'message' => 'Quantidades por status calculadas com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Total de cadastros externos (não excluídos).
     */
    public function externa(ExternaRequest $request, QuantidadeService $service): JsonResponse
    {
        $v = $request->validated();

        $dto = ExternaDTO::fromArray([
            'start' => $v['start'] ?? null,
            'end' => $v['end'] ?? null,
            'ufId' => $v['uf'] ?? null,
        ]);

        $total = $service->externa($dto);

        return (new PendingCountResource(['total' => $total]))
            ->additional([
                'success' => true,
                'message' => 'Total de cadastros externos calculado com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Total de carteirinhas, filtrado por período, UF e status atual.
     */
    public function carteira(CarteiraRequest $request, QuantidadeService $service): JsonResponse
    {
        $v = $request->validated();

        $dto = CarteiraDTO::fromArray([
            'start' => $v['start'] ?? null,
            'end' => $v['end'] ?? null,
            'ufId' => $v['uf'] ?? null,
            'statusTipo' => $v['status'] ?? null,
        ]);

        $total = $service->carteira($dto);

        return (new PendingCountResource(['total' => $total]))
            ->additional([
                'success' => true,
                'message' => 'Total de carteirinhas calculado com sucesso.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}
