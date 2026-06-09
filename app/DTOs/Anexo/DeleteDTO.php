<?php

namespace App\DTOs\Anexo;

/**
 * DTO para exclusão lógica de um anexo.
 *
 * @property-read int         $id        Identificador do anexo.
 * @property-read string|null $userUuid  Usuário responsável (auditoria).
 */
final class DeleteDTO
{
    public function __construct(
        public int $id,
        public ?string $userUuid = null,
    ) {}

    /**
     * Fábrica a partir dos dados já validados (Request).
     *
     * @param  int  $id  Identificador do anexo.
     * @param  string|null  $userUuid  Usuário responsável (auditoria).
     */
    public static function fromValidated(int $id, ?string $userUuid = null): self
    {
        return new self($id, $userUuid);
    }
}
