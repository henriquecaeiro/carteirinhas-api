<?php

namespace App\DTOs\Status;

/**
 * DTO para exibição de Status por ID.
 *
 * @property-read int $id
 */
final class ShowDTO
{
    public function __construct(
        public int $id
    ) {}

    public static function fromId(int $id): self
    {
        return new self(id: $id);
    }
}
