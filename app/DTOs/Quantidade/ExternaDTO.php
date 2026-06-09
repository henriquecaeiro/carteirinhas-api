<?php

namespace App\DTOs\Quantidade;

/**
 * DTO para filtros da contagem de cadastros externos.
 *
 * @property-read string|null $start  Data inicial (Y-m-d)
 * @property-read string|null $end    Data final (Y-m-d)
 * @property-read int|null    $ufId
 */
final class ExternaDTO
{
    public function __construct(
        public ?string $start,
        public ?string $end,
        public ?int $ufId,
    ) {}

    /**
     * @param  array{start?:?string,end?:?string,ufId?:?int}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            start: $data['start'] ?? null,
            end: $data['end'] ?? null,
            ufId: isset($data['ufId']) ? (int) $data['ufId'] : null,
        );
    }
}
