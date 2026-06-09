<?php

namespace App\DTOs\Status;

/**
 * DTO para criação de Status.
 *
 * @property-read string $tipo
 */
final class StoreDTO
{
    public function __construct(
        public string $tipo
    ) {}

    /**
     * @param  array{tipo:string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(tipo: (string) $data['tipo']);
    }
}
