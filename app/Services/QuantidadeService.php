<?php

namespace App\Services;

use App\DTOs\Quantidade\CargosDTO;
use App\DTOs\Quantidade\CarteiraDTO;
use App\DTOs\Quantidade\ExternaDTO;
use App\DTOs\Quantidade\StatusDTO;
use App\Enums\CardStatus;
use App\Repositories\QuantidadeRepository;
use Illuminate\Support\Collection;

/**
 * Regras de negócio para métricas quantitativas.
 */
final class QuantidadeService
{
    /**
     * Status considerados quando o filtro recebido é "Todo".
     */
    private const TODO_STATUS_LIST = [
        CardStatus::PRINTED->value,
        CardStatus::COMPLETED->value,
    ];

    public function __construct(
        private QuantidadeRepository $repo
    ) {}

    /**
     * Contagem por cargo, com filtros opcionais.
     *
     * @return Collection<int, object> cada item { cargo_id:int, total:int }
     */
    public function cargos(CargosDTO $dto): \Illuminate\Support\Collection
    {
        $statusTipo = $this->normalizeStatusFilter($dto->statusTipo);

        return $this->repo->countsByCargo(
            start: $dto->start,
            end: $dto->end,
            ufId: $dto->ufId,
            statusTipo: $statusTipo
        );
    }

    /**
     * Contagem por último status, com filtros opcionais.
     *
     * @return Collection<int, object> cada item { valor:string, total:int }
     */
    public function status(StatusDTO $dto): Collection
    {
        $statusTipo = $this->normalizeStatusFilter($dto->statusTipo);

        return $this->repo->countsByLatestStatus($dto->start, $dto->end, $dto->ufId, $statusTipo);
    }

    /**
     * Total de cadastros externos (não excluídos).
     */
    public function externa(ExternaDTO $dto): int
    {
        return $this->repo->countExternal(
            start: $dto->start,
            end: $dto->end,
            ufId: $dto->ufId
        );
    }

    /**
     * Total de carteirinhas, filtrado por período, UF e status atual.
     */
    public function carteira(CarteiraDTO $dto): int
    {
        return $this->repo->countCarteira(
            start: $dto->start,
            end: $dto->end,
            ufId: $dto->ufId,
            statusTipo: $dto->statusTipo,
        );
    }

    /**
     * Converte o filtro de status recebido, tratando "Todo" como conjunto
     * de status finalizados.
     */
    private function normalizeStatusFilter(?string $statusTipo): string|array|null
    {
        if ($statusTipo === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($statusTipo));
        if ($normalized === '') {
            return null;
        }

        if ($normalized === 'todo') {
            return self::TODO_STATUS_LIST;
        }

        return $statusTipo;
    }
}
