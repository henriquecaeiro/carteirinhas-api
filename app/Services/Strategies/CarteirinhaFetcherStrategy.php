<?php

namespace App\Services\Strategies;

use App\DTOs\Carteirinha\FilterDTO;
use App\DTOs\Carteirinha\PaginationDTO;

/**
 * Define o contrato para as estratégias de busca de carteirinhas.
 * Cada estratégia (API, Local, Mista, Sem Filtros) deve implementar este contrato
 * para garantir uma interface de execução consistente para o `CarteirinhaService`.
 */
interface CarteirinhaFetcherStrategy
{
    /**
     * Executa a lógica de busca de acordo com a estratégia implementada e retorna um resultado paginado.
     *
     * @param  FilterDTO  $filters  DTO contendo os filtros de pesquisa (externos e/ou internos).
     * @param  PaginationDTO  $pg  DTO contendo os dados de paginação (página e itens por página).
     * @param  string  $token  Token Bearer para autenticação em chamadas à API externa.
     * @param  string|null  $userUuid  UUID do usuário logado, para fins de auditoria (opcional).
     * @return PaginatedResult Um objeto contendo os itens da página e metadados de paginação.
     */
    public function fetch(FilterDTO $filters, PaginationDTO $pg, string $token, ?string $userUuid): PaginatedResult;
}
