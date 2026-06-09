<?php

namespace App\Services\Strategies;

use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\PaginationDTO;
use App\Repositories\ApiRepository;
use App\Repositories\CarteirinhasRepository;
use App\Repositories\StatusUsuarioRepository;

/**
 * Estrategia padrao quando nenhum filtro e fornecido.
 */
final class NoFiltersStrategy implements CarteirinhaFetcherStrategy
{
    public function __construct(
        private ApiRepository $external,
        private CarteirinhasRepository $carteirinhas,
        private StatusUsuarioRepository $statusUsuario,
    ) {}

    /**
     * {@inheritdoc}
     */
    public function fetch(FilterDTO $filters, PaginationDTO $pg, string $token, ?string $userUuid): PaginatedResult
    {
        [$cpfs, $lastPage, $total, $perPage] = $this->carteirinhas->paginateActiveCpfsByUpdatedAt(
            $pg->page,
            $pg->perPage
        );

        if (empty($cpfs)) {
            return new PaginatedResult([], $pg->page, $lastPage, $total, $perPage);
        }

        $lastByCpf = $this->statusUsuario->lastStatusMapByCpf($cpfs);
        $idByCpf = $this->carteirinhas->idsByCpfs($cpfs);

        $apiMap = $this->external->poolByCpf($cpfs, $token);

        $items = [];
        foreach ($cpfs as $cpf) {
            $payload = $apiMap[$cpf] ?? null;
            if (! $payload) {
                continue;
            }

            $status = $lastByCpf[$cpf] ?? null;
            $payload['status'] = [
                'status' => $status['status_tipo'] ?? 'Não Preenchido',
                'data_alteracao' => $status['updated_at_fmt'] ?? null,
            ];
            $payload['id'] = $idByCpf[$cpf] ?? null;

            $items[] = $payload;
        }

        return new PaginatedResult($items, $pg->page, $lastPage, $total, $perPage);
    }
}
