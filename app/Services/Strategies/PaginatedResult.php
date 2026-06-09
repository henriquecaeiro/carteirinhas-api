<?php

namespace App\Services\Strategies;

/**
 * Representa um contêiner para resultados de busca paginados.
 * Esta classe encapsula a lista de itens de uma página específica, juntamente com
 * os metadados de paginação necessários, como página atual, última página e total de itens.
 * Garante uma estrutura de retorno consistente para todas as estratégias de busca.
 */
final class PaginatedResult
{
    /**
     * @param  array<int, array<string,mixed>>  $items  A lista de itens da página atual, já normalizados pela estratégia.
     * @param  int  $currentPage  O número da página atual.
     * @param  int  $lastPage  O número da última página.
     * @param  int  $total  O número total de itens em todas as páginas.
     * @param  int  $perPage  O número de itens por página.
     */
    public function __construct(
        public array $items,
        public int $currentPage,
        public int $lastPage,
        public int $total,
        public int $perPage,
    ) {}

    /**
     * Retorna a lista de itens da página.
     * Este método é um atalho para acessar a propriedade `items`, melhorando a legibilidade do código.
     *
     * @return array<int, array<string,mixed>>
     */
    public function items(): array
    {
        return $this->items;
    }
}
