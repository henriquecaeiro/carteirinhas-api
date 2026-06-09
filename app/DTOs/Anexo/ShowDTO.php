<?php

namespace App\DTOs\Anexo;

/**
 * DTO imutável para transporte do identificador do anexo.
 *
 * @property-read int $id Identificador do anexo.
 */
final class ShowDTO
{
    public function __construct(
        public int $id
    ) {}

    /**
     * Fábrica a partir do parâmetro de rota.
     *
     * @param  int  $id  Identificador do anexo vindo da rota.
     */
    public static function fromRoute(int $id): self
    {
        return new self(id: $id);
    }
}
