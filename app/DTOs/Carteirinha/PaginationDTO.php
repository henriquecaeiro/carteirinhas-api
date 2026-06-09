<?php

namespace App\DTOs\Carteirinha;

use Illuminate\Http\Request;

/**
 * Data Transfer Object (DTO) para encapsular parâmetros de paginação.
 *
 * Este DTO representa os parâmetros de paginação (número da página e itens por página)
 * para serem utilizados em consultas, garantindo que os valores estejam tipados
 * e padronizados antes de serem processados pela camada de serviço.
 *
 * @property-read int $page Número da página atual.
 * @property-read int $perPage Quantidade de itens por página.
 */
final class PaginationDTO
{
    /**
     * Construtor do PaginationDTO.
     *
     * @param  int  $page  Número da página atual.
     * @param  int  $perPage  Quantidade de itens por página.
     */
    public function __construct(
        public int $page,
        public int $perPage
    ) {}

    /**
     * Constrói o DTO a partir de um objeto Request (query string).
     *
     * @param  Request  $r  O objeto Request contendo os parâmetros da query string.
     * @return self Uma nova instância de PaginationDTO.
     */
    public static function fromRequest(Request $r): self
    {
        // Aceita diferentes convenções de nome e aplica limites seguros.
        $perPageRaw = $r->query('perpage', $r->query('perPage', $r->query('per_page', 15)));
        $perPage = max(1, min(100, (int) $perPageRaw));
        $page = max(1, (int) $r->query('page', 1));

        return new self($page, $perPage);
    }
}
