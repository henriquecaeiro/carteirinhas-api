<?php

namespace App\DTOs\CadastroExternoRecusa;

/**
 * DTO para consulta de recusa por id de cadastro.
 *
 * @property-read int $idCadastro
 */
final class ShowDTO
{
    public function __construct(
        public int $idCadastro
    ) {}

    /**
     * Fábrica a partir do id validado.
     */
    public static function fromId(int $id): self
    {
        return new self(idCadastro: $id);
    }
}
