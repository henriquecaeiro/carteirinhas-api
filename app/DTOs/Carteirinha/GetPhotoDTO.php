<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\PhotoRequest;
use App\Support\Cpf;

/**
 * Data Transfer Object (DTO) para a requisição de obtenção de foto de carteirinha.
 *
 * Este DTO encapsula o CPF da carteirinha e um UUID de usuário opcional para
 * fins de auditoria, garantindo que os dados estejam tipados e normalizados
 * antes de serem utilizados pela camada de serviço.
 *
 * @property-read string $cpfDigits CPF da carteirinha (somente dígitos).
 * @property-read ?string $userUuid UUID do usuário logado para contexto opcional.
 */
final class GetPhotoDTO
{
    /**
     * Construtor do GetPhotoDTO.
     *
     * @param  string  $cpfDigits  CPF da carteirinha (somente dígitos).
     * @param  ?string  $userUuid  UUID do usuário logado para contexto opcional.
     */
    public function __construct(
        public string $cpfDigits,  // CPF somente dígitos
        public ?string $userUuid,  // contexto opcional
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     *
     * @param  PhotoRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @return self Uma nova instância de GetPhotoDTO.
     */
    public static function fromRequest(PhotoRequest $r): self
    {
        return new self(
            cpfDigits: Cpf::unmask((string) $r->input('cpf')) ?? '',
            userUuid: $r->input('user_uuid')
        );
    }
}
