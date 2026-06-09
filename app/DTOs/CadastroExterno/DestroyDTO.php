<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\DestroyRequest;

/**
 * Data Transfer Object (DTO) para a exclusão de um cadastro externo.
 *
 * Este DTO encapsula o ID do cadastro externo a ser excluído, garantindo que
 * a informação esteja tipada antes de ser processada pela camada de serviço.
 *
 * @property-read int $id ID do cadastro externo a ser excluído.
 */
final class DestroyDTO
{
    /**
     * Construtor do DestroyDTO.
     *
     * @param  int  $id  ID do cadastro externo a ser excluído.
     */
    public function __construct(
        public int $id,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * @param  DestroyRequest  $r  O FormRequest validado contendo o ID da requisição.
     * @return self Uma nova instância de DestroyDTO.
     */
    public static function fromRequest(DestroyRequest $r): self
    {
        return new self(id: (int) $r->validated('id'));
    }
}
