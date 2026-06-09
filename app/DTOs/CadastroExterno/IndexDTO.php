<?php

namespace App\DTOs\CadastroExterno;

use App\Enums\CardStatus;
use App\Http\Requests\CadastroExterno\IndexRequest;

/**
 * Data Transfer Object (DTO) para a listagem de cadastros externos.
 *
 * Este DTO encapsula os parâmetros de paginação e filtragem para a consulta
 * de cadastros externos, garantindo que os valores estejam normalizados
 * e tipados antes de serem utilizados pela camada de serviço.
 *
 * @property-read int $page Número da página atual.
 * @property-read int $perPage Quantidade de itens por página.
 * @property-read string $status Status pelo qual os cadastros serão filtrados.
 * @property-read bool $onlyNotExcluded Indica se apenas cadastros não excluídos devem ser retornados.
 */
final class IndexDTO
{
    /**
     * Construtor do IndexDTO.
     *
     * @param  int  $page  Número da página atual.
     * @param  int  $perPage  Quantidade de itens por página.
     * @param  string  $status  Status pelo qual os cadastros serão filtrados.
     * @param  bool  $onlyNotExcluded  Indica se apenas cadastros não excluídos devem ser retornados.
     */
    public function __construct(
        public int $page,
        public int $perPage,
        public string $status,
        public bool $onlyNotExcluded,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest, aplicando valores padrão para paginação e status.
     *
     * @param  IndexRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de IndexDTO.
     */
    public static function fromRequest(IndexRequest $r): self
    {
        return new self(
            page: max(1, (int) $r->input('page', 1)),
            perPage: max(1, min(100, (int) $r->input('perpage', 15))),
            status: (string) $r->input('status', CardStatus::EXTERNAL_REQUEST->value),
            onlyNotExcluded: true,
        );
    }
}
