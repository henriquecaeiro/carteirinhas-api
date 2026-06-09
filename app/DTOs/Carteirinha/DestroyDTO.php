<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\DestroyRequest;

/**
 * Data Transfer Object (DTO) para a exclusão (soft delete) de uma carteirinha.
 *
 * Este DTO encapsula o ID da carteirinha a ser excluída e um UUID de usuário
 * opcional para fins de auditoria, garantindo que os dados estejam tipados
 * antes de serem utilizados pela camada de serviço.
 *
 * @property-read int $id ID da carteirinha.
 * @property-read ?string $userUuid UUID do usuário logado para auditoria (opcional).
 */
final class DestroyDTO
{
    public function __construct(
        public int $id,
        public ?string $userUuid,
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest validado.
     */
    public static function fromRequest(DestroyRequest $r): self
    {
        $id = $r->route('id') ?? $r->input('id');

        return new self(
            id: (int) $id,
            userUuid: $r->input('user_uuid')
        );
    }
}
