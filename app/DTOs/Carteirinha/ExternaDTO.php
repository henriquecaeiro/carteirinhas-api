<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\ExternaRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para a requisicao de consulta externa por CPF.
 *
 * Este DTO encapsula o CPF da carteirinha e um UUID de usuario opcional para
 * fins de auditoria, garantindo que os dados estejam tipados e normalizados
 * antes de serem utilizados pela camada de servico.
 *
 * @property-read string $cpfDigits CPF da carteirinha (somente digitos).
 * @property-read ?string $userUuid UUID do usuario logado para contexto opcional.
 */
final class ExternaDTO
{
    /**
     * Construtor do ExternaDTO.
     *
     * @param  string  $cpfDigits  CPF da carteirinha (somente digitos).
     * @param  ?string  $userUuid  UUID do usuario logado para contexto opcional.
     */
    public function __construct(
        public string $cpfDigits,
        public ?string $userUuid,
    ) {}

    /**
     * Constroi o DTO a partir de um FormRequest validado.
     *
     * @param  ExternaRequest  $r  O FormRequest validado contendo os dados da requisicao.
     * @return self Uma nova instancia de ExternaDTO.
     */
    public static function fromRequest(ExternaRequest $r): self
    {
        return new self(
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            userUuid: $r->input('user_uuid')
        );
    }
}
