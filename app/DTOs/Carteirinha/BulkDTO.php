<?php

namespace App\DTOs\Carteirinha;

use App\Enums\CardStatus;
use App\Http\Requests\Carteirinha\BulkRequest;

/**
 * Data Transfer Object (DTO) para a requisição de listagem em massa de carteirinhas.
 *
 * Este DTO encapsula os parâmetros de paginação e filtro de status para a consulta
 * de carteirinhas em lote, garantindo que os valores estejam normalizados e tipados
 * antes de serem utilizados pela camada de serviço.
 *
 * @property-read string $token Token de autenticação.
 * @property-read string $status Status pelo qual as carteirinhas serão filtradas (ex: "Concluído", "todos").
 * @property-read int $page Número da página atual.
 * @property-read int $perPage Quantidade de itens por página.
 */
final class BulkDTO
{
    /**
     * Construtor do BulkDTO.
     *
     * @param  string  $token  Token de autenticação.
     * @param  string  $status  Status pelo qual as carteirinhas serão filtradas.
     * @param  int  $page  Número da página atual.
     * @param  int  $perPage  Quantidade de itens por página.
     */
    public function __construct(
        public string $token,
        public string $status,  // "Concluído" | "todos" | outro tipo válido
        public int $page,
        public int $perPage,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado, aplicando valores padrão para paginação e status.
     *
     * @param  BulkRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de BulkDTO.
     */
    public static function fromRequest(BulkRequest $r): self
    {
        return new self(
            token: (string) $r->bearerToken(),
            status: (string) ($r->input('status', CardStatus::COMPLETED->value) ?? CardStatus::COMPLETED->value),
            page: max(1, (int) $r->query('page', 1)),
            perPage: max(1, (int) $r->query('perpage', 15)),
        );
    }
}
