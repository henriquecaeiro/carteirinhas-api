<?php

namespace App\DTOs\CadastroExterno;

use App\Http\Requests\CadastroExterno\ShowByIdRequest;

/**
 * Data Transfer Object (DTO) para a exibição de um cadastro externo por ID.
 *
 * Este DTO encapsula o ID do cadastro externo a ser exibido, garantindo que
 * a informação esteja tipada antes de ser processada pela camada de serviço.
 *
 * @property-read int $id ID do cadastro externo a ser exibido.
 */
final class ShowByIdDTO
{
    /**
     * Construtor do ShowByIdDTO.
     *
     * @param  int  $id  ID do cadastro externo a ser exibido.
     */
    public function __construct(
        public int $id,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * @param  ShowByIdRequest  $r  O FormRequest validado contendo o ID da requisição.
     * @return self Uma nova instância de ShowByIdDTO.
     */
    public static function fromRequest(ShowByIdRequest $r): self
    {
        return new self(
            id: (int) $r->validated('id'),
        );
    }
}
