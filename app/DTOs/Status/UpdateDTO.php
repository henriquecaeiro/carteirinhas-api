<?php

namespace App\DTOs\Status;

/**
 * DTO para atualização de Status.
 *
 * @property-read int    $id
 * @property-read string $tipo
 */
final class UpdateDTO
{
    public function __construct(
        public int $id,
        public string $tipo
    ) {}

    /**
     * @param  array{id:int,tipo:string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            tipo: (string) $data['tipo']
        );
    }
}
