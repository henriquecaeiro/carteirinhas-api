<?php

namespace App\Services\Strategies;

use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\PaginationDTO;
use App\Repositories\ApiRepository;
use App\Repositories\CarteirinhasRepository;
use App\Repositories\StatusUsuarioRepository;

/**
 * Estrategia para buscar carteirinhas usando apenas filtros locais.
 */
final class LocalStrategy implements CarteirinhaFetcherStrategy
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
        [$cpfs, $total] = $this->carteirinhas->cpfsByLastStatusFiltered(
            $filters->myParams,
            $pg->page,
            $pg->perPage
        );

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

        $lastPage = (int) ceil(max(1, $total) / max(1, $pg->perPage));

        return new PaginatedResult($items, $pg->page, $lastPage, $total, $pg->perPage);
    }
}
