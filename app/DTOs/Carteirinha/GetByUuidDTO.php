<?php

namespace App\DTOs\Carteirinha;

use App\Http\Requests\Carteirinha\GetByUuidRequest;

/**
 * Data Transfer Object (DTO) para a requisição de obtenção de carteirinha por UUID.
 *
 * Este DTO encapsula o token de autenticação, o UUID da carteirinha e um UUID de
 * usuário opcional para fins de auditoria, garantindo que os dados estejam tipados
 * e normalizados antes de serem utilizados pela camada de serviço.
 *
 * @property-read string $token Token de autenticação (Bearer).
 * @property-read string $uuid UUID da pessoa na API externa.
 * @property-read ?string $userUuid UUID do usuário logado para contexto opcional.
 */
final class GetByUuidDTO
{
    /**
     * Construtor do GetByUuidDTO.
     *
     * @param  string  $token  Token de autenticação (Bearer).
     * @param  string  $uuid  UUID da pessoa na API externa.
     * @param  ?string  $userUuid  UUID do usuário logado para contexto opcional.
     */
    public function __construct(
        public string $token,     // Bearer
        public string $uuid,      // UUID da pessoa na API externa
        public ?string $userUuid, // contexto opcional
    ) {}

    /**
     * Constrói o DTO a partir de um FormRequest e do parâmetro de rota.
     *
     * @param  GetByUuidRequest  $r  O FormRequest validado contendo os dados da requisição.
     * @param  string  $uuid  O UUID da carteirinha obtido do parâmetro de rota.
     * @return self Uma nova instância de GetByUuidDTO.
     */
    public static function fromRequest(GetByUuidRequest $r, string $uuid): self
    {
        return new self(
            token: (string) $r->bearerToken(),
            uuid: (string) $uuid,
            userUuid: $r->input('user_uuid')
        );
    }
}
