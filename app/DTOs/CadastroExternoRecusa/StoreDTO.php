<?php

namespace App\DTOs\CadastroExternoRecusa;

/**
 * DTO para registrar/atualizar recusa de cadastro externo.
 */
final class StoreDTO
{
    public function __construct(
        public int $idCadastro,
        public string $nomeEmail,
        public string $recusaEmail,
        public ?string $observacao,
        public ?array $motivos,
        public array $raw,
        public string $userUuid,
    ) {}

    /**
     * Fabrica a partir do Request.
     */
    public static function fromRequest(
        int $idCadastro,
        string $nomeEmail,
        string $recusaEmail,
        ?string $observacao,
        ?array $motivos,
        array $raw,
        string $userUuid
    ): self {
        return new self(
            idCadastro: $idCadastro,
            nomeEmail: $nomeEmail,
            recusaEmail: $recusaEmail,
            observacao: $observacao,
            motivos: $motivos,
            raw: $raw,
            userUuid: $userUuid,
        );
    }
}
