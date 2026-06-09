<?php

namespace App\DTOs\Quantidade;

/**
 * DTO para filtros de contagem por status (último status).
 *
 * @property-read string|null $start  Data inicial (Y-m-d)
 * @property-read string|null $end    Data final (Y-m-d)
 * @property-read int|null    $ufId
 * @property-read string|null $statusTipo
 */
final class StatusDTO
{
    public function __construct(
        public ?string $start,
        public ?string $end,
        public ?int $ufId,
        public ?string $statusTipo,
    ) {}

    /**
     * @param  array{start?:?string,end?:?string,ufId?:?int,statusTipo?:?string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            start: $data['start'] ?? null,
            end: $data['end'] ?? null,
            ufId: isset($data['ufId']) ? (int) $data['ufId'] : null,
            statusTipo: $data['statusTipo'] ?? null,
        );
    }
}
